<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Models\DeliveryReceipt;
use App\Models\SalesOrder;
use App\Models\WarehouseLoad;
use App\Support\BranchData;
use App\Support\SalesOrderFulfillment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DeliveryReceiptController extends Controller
{
    public function show(SalesOrder $salesOrder): View
    {
        $ready = SalesOrderFulfillment::available();
        $salesOrder->load(['customer', 'details.item.satuan1']);
        $progress = SalesOrderFulfillment::progress($salesOrder, SalesOrderFulfillment::received([$salesOrder->id]));
        $loads = $this->loadedLines($salesOrder)->get()->groupBy(fn ($line) => $line->load_id.'-'.$line->delivery_id);
        $receipts = $ready ? DeliveryReceipt::where('sales_order_head_id', $salesOrder->id)->with(['lines', 'createdBy'])->latest('id')->get() : collect();

        return view('sales-orders.fulfillment', compact('salesOrder', 'progress', 'loads', 'receipts', 'ready'));
    }

    public function store(Request $request, SalesOrder $salesOrder): RedirectResponse
    {
        abort_unless(SalesOrderFulfillment::available(), 503, 'Migration penerimaan belum diterapkan.');
        $data = $request->validate([
            'submission_key' => ['required', 'uuid'],
            'load_barang_head_id' => ['required', 'integer'],
            'delivery_head_id' => ['required', 'integer'],
            'received_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'recipient' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.sales_order_detail_id' => ['required', 'integer', 'distinct'],
            'lines.*.qty' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
        ]);
        if (Carbon::parse($data['received_at'], 'Asia/Jakarta')->isFuture()) {
            throw ValidationException::withMessages(['received_at' => 'Waktu penerimaan tidak boleh di masa depan.']);
        }

        DB::transaction(function () use ($request, $salesOrder, $data): void {
            $load = WarehouseLoad::query()->lockForUpdate()->findOrFail($data['load_barang_head_id']);
            $order = SalesOrder::query()->lockForUpdate()->findOrFail($salesOrder->id);
            $existing = DeliveryReceipt::where('submission_key', $data['submission_key'])->first();
            if ($existing) {
                abort_unless($existing->sales_order_head_id === $order->id
                    && $existing->load_barang_head_id === $load->id
                    && $existing->delivery_head_id === (int) $data['delivery_head_id'], 422);

                return; // A retry of the same confirmation must not add received quantities again.
            }
            if (! in_array($order->status, ['approved', 'post'], true) || ! in_array($load->status, ['loaded', 'post'], true)) {
                throw ValidationException::withMessages(['lines' => 'Penerimaan hanya untuk SO disetujui dan muatan yang sudah loaded.']);
            }
            $delivery = Delivery::where('sales_order_head_id', $order->id)->findOrFail($data['delivery_head_id']);
            $loaded = $this->loadedLines($order)->where('load_barang_head.id', $load->id)
                ->where('delivery_head.id', $delivery->id)->get()->groupBy('barang_id')->map(fn ($rows) => $rows->sum('qty'));
            if ($loaded->isEmpty()) {
                throw ValidationException::withMessages(['lines' => 'DO ini tidak memiliki barang pada muatan yang dipilih.']);
            }
            if ($load->tanggal_keberangkatan && substr($data['received_at'], 0, 10) < substr((string) $load->tanggal_keberangkatan, 0, 10)) {
                throw ValidationException::withMessages(['received_at' => 'Penerimaan tidak boleh sebelum tanggal keberangkatan.']);
            }
            $received = SalesOrderFulfillment::received([$order->id]);
            $used = BranchData::table('delivery_receipts')->join('delivery_receipt_lines as lines', 'lines.delivery_receipt_id', '=', 'delivery_receipts.id')
                ->where('load_barang_head_id', $load->id)->where('delivery_head_id', $delivery->id)
                ->selectRaw('lines.barang_id, SUM(lines.qty) as qty')->groupBy('lines.barang_id')->pluck('qty', 'barang_id');
            $source = $order->details()->get()->keyBy('id');
            $requested = [];
            $lines = [];
            foreach ($data['lines'] as $index => $input) {
                $line = $source->get($input['sales_order_detail_id']);
                $qty = (int) round((float) $input['qty'] * 100);
                if (! $line || ($qty > 0 && ! $loaded->has($line->barang_id))) {
                    throw ValidationException::withMessages(["lines.$index.qty" => 'Detail barang tidak berasal dari SO dan muatan ini.']);
                }
                $requested[$line->barang_id] = ($requested[$line->barang_id] ?? 0) + $qty;
                $remaining = (int) round(((float) $line->qty - (float) $received->get($line->id, 0)) * 100);
                $capacity = (int) round(((float) $loaded->get($line->barang_id, 0) - (float) $used->get($line->barang_id, 0)) * 100);
                if ($qty > $remaining || $requested[$line->barang_id] > $capacity) {
                    throw ValidationException::withMessages(["lines.$index.qty" => 'Qty diterima melebihi sisa SO atau sisa barang pada DO/muatan ini.']);
                }
                if ($qty > 0) {
                    $lines[] = ['sales_order_detail_id' => $line->id, 'barang_id' => $line->barang_id, 'qty' => $qty / 100];
                }
            }
            if ($lines === []) {
                throw ValidationException::withMessages(['lines' => 'Isi minimal satu qty diterima lebih dari nol.']);
            }
            $receipt = DeliveryReceipt::create([
                'cabang_id' => BranchData::id(), 'sales_order_head_id' => $order->id,
                'delivery_head_id' => $delivery->id, 'load_barang_head_id' => $load->id,
                'created_by' => $request->user()->id, 'doc_no' => 'POD-'.Str::ulid(),
                'submission_key' => $data['submission_key'], 'received_at' => Carbon::parse($data['received_at'], 'Asia/Jakarta')->setTimezone(config('app.timezone')),
                'recipient' => $data['recipient'], 'notes' => $data['notes'] ?? null,
            ]);
            $receipt->lines()->createMany($lines);
        }, 3);

        return redirect()->route('sales-orders.fulfillment', $salesOrder)->with('success', 'Konfirmasi penerimaan tersimpan. Status pemenuhan SO sudah dihitung ulang.');
    }

    private function loadedLines(SalesOrder $order)
    {
        return BranchData::table('load_barang_head')
            ->join('load_barang_detail as detail', 'detail.load_barang_head_id', '=', 'load_barang_head.id')
            ->join('delivery_head', 'delivery_head.id', '=', DB::raw('COALESCE(detail.delivery_head_id, load_barang_head.delivery_head_id)'))
            ->where('delivery_head.sales_order_head_id', $order->id)->whereNull('delivery_head.deleted_at')
            ->where('delivery_head.cabang_id', BranchData::id())->whereNull('load_barang_head.deleted_at')
            ->whereIn('load_barang_head.status', ['loaded', 'post'])
            ->select('load_barang_head.id as load_id', 'load_barang_head.doc_no as load_no', 'delivery_head.id as delivery_id',
                'delivery_head.doc_no as delivery_no', 'detail.barang_id', 'detail.qty');
    }
}
