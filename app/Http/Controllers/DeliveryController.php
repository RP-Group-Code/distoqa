<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Models\SalesOrder;
use App\Support\DocumentNumberGenerator;
use App\Support\TransactionEditLock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DeliveryController extends Controller
{
    public function index(): View
    {
        $deliveries = Delivery::query()
            ->with(['salesOrder.customer'])
            ->withCount('details')
            ->latest()
            ->get();
        $statusOptions = ['draft', 'pending', 'delivered', 'post'];

        return view('deliveries.index', compact('deliveries', 'statusOptions'));
    }

    public function create(): View
    {
        return view('deliveries.create', array_merge(
            ['docNo' => $this->generateDocNo()],
            $this->formOptions()
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $validated = $this->validateDelivery($request);

            $delivery = Delivery::create([
                'sales_order_head_id' => $validated['sales_order_head_id'],
                'doc_no' => $this->generateDocNo(),
                'status' => 'draft',
            ]);

            $details = collect($validated['details'])->map(function (array $detail): array {
                return [
                    'barang_id' => $detail['barang_id'],
                    'qty' => $detail['qty'],
                ];
            })->all();

            $delivery->details()->createMany($details);
        }, 3);

        return redirect()
            ->route('deliveries.index')
            ->with('success', 'Delivery Order berhasil ditambahkan.');
    }

    public function edit(Delivery $delivery): View
    {
        TransactionEditLock::ensureEditable($delivery->status);

        return view('deliveries.edit', array_merge(
            [
                'delivery' => $delivery->load(['details.item']),
                'docNo' => $delivery->doc_no,
            ],
            $this->formOptions($delivery)
        ));
    }

    public function update(Request $request, Delivery $delivery): RedirectResponse
    {
        DB::transaction(function () use ($request, $delivery): void {
            $delivery = Delivery::query()->lockForUpdate()->findOrFail($delivery->getKey());
            TransactionEditLock::ensureEditable($delivery->status);

            $validated = $this->validateDelivery($request, $delivery);

            $delivery->update([
                'sales_order_head_id' => $validated['sales_order_head_id'],
                'status' => $validated['status'],
            ]);

            $delivery->details()->delete();

            $details = collect($validated['details'])->map(function (array $detail): array {
                return [
                    'barang_id' => $detail['barang_id'],
                    'qty' => $detail['qty'],
                ];
            })->all();

            $delivery->details()->createMany($details);

        }, 3);

        return redirect()
            ->route('deliveries.index')
            ->with('success', 'Delivery Order berhasil diubah.');
    }

    public function destroy(Delivery $delivery): RedirectResponse
    {
        try {
            DB::transaction(function () use ($delivery): void {
                $delivery = Delivery::query()->lockForUpdate()->findOrFail($delivery->id);
                TransactionEditLock::ensureDeletable($delivery->status);
                $delivery->delete();
            });

            return redirect()
                ->route('deliveries.index')
                ->with('success', 'Delivery Order berhasil dihapus.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('deliveries.index')
                ->with('error', 'Delivery Order tidak bisa dihapus karena masih dipakai data lain.');
        }
    }

    public function bulkUpdateStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:delivery_head,id'],
            'status' => ['required', Rule::in(['draft', 'pending', 'delivered', 'post'])],
        ]);

        DB::transaction(function () use ($validated): void {
            TransactionEditLock::ensureBulkEditable(Delivery::query(), $validated['ids']);

            Delivery::query()
                ->whereIn('id', $validated['ids'])
                ->update(['status' => $validated['status']]);

        });

        return redirect()
            ->route('deliveries.index')
            ->with('success', count($validated['ids']).' Delivery Order berhasil diubah status.');
    }

    protected function validateDelivery(Request $request, ?Delivery $delivery = null): array
    {
        $validated = $request->validate([
            'sales_order_head_id' => ['required', 'integer'],
            'status' => ['required', Rule::in(['draft', 'pending', 'delivered', 'post'])],
            'details' => ['required', 'array', 'min:1'],
            'details.*.barang_id' => ['required', 'exists:barang,id'],
            'details.*.qty' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
        ]);

        // Serialize assignment on the SO even when no DO exists yet.
        $order = $this->eligibleOrders($delivery)->lockForUpdate()->find($validated['sales_order_head_id']);
        if (! $order) {
            throw ValidationException::withMessages(['sales_order_head_id' => 'Pilih Sales Order yang sudah disetujui dan tersedia di cabang ini.']);
        }

        $validated['details'] = $this->normalizeDetailsFromSalesOrder(
            (int) $validated['sales_order_head_id'],
            $validated['details'],
            $delivery
        );

        if (empty($validated['details'])) {
            throw ValidationException::withMessages([
                'sales_order_head_id' => ['Sales Order tidak memiliki detail barang untuk Delivery Order.'],
            ]);
        }

        return $validated;
    }

    private function eligibleOrders(?Delivery $delivery): Builder
    {
        return SalesOrder::query()->where(function ($query) use ($delivery) {
            $query->whereIn('status', ['approved', 'post']);
            if ($delivery) {
                $query->orWhere('id', $delivery->sales_order_head_id);
            }
        });
    }

    private function otherDeliveries(?Delivery $delivery): Builder
    {
        return Delivery::query()->when($delivery, fn ($query) => $query->whereKeyNot($delivery->id));
    }

    protected function formOptions(?Delivery $delivery = null): array
    {
        $salesOrders = $this->eligibleOrders($delivery)
            ->with([
                'customer:id,nama',
                'details' => fn ($query) => $query->with('item:id,nama,sku')->orderBy('id'),
            ])
            ->orderByDesc('id')
            ->get(['id', 'customer_id', 'doc_no', 'status']);

        $salesOrders = $salesOrders->filter(function ($order) use ($delivery) {
            $allocated = $this->allocatedQuantities($order->id, $delivery);
            foreach ($order->details->groupBy('barang_id') as $itemId => $lines) {
                $remaining = max(0, round($lines->sum('qty') - (float) $allocated->get($itemId, 0), 2));
                foreach ($lines as $line) {
                    $qty = min((float) $line->qty, $remaining);
                    $line->qty = $qty;
                    $remaining = round($remaining - $qty, 2);
                }
            }

            return $order->details->sum('qty') > 0;
        });

        return [
            'salesOrders' => $salesOrders,
        ];
    }

    private function generateDocNo(): string
    {
        return DocumentNumberGenerator::next('delivery_head', 'DO', 'J');
    }

    private function allocatedQuantities(int $orderId, ?Delivery $delivery)
    {
        // Posted DOs have completed their loading plan: only actual active loads
        // consume the SO quota. Any quantity not loaded can go on a subsequent DO.
        $loaded = \App\Support\BranchData::table('load_barang_head')
            ->join('load_barang_detail as loaded_detail', 'loaded_detail.load_barang_head_id', '=', 'load_barang_head.id')
            ->selectRaw("COALESCE(loaded_detail.delivery_head_id, load_barang_head.delivery_head_id) as delivery_id, loaded_detail.barang_id,
                SUM(CASE WHEN load_barang_head.deleted_at IS NULL AND load_barang_head.status IN ('loaded', 'post') THEN loaded_detail.qty ELSE 0 END) as loaded_qty")
            ->groupByRaw('COALESCE(loaded_detail.delivery_head_id, load_barang_head.delivery_head_id), loaded_detail.barang_id');

        return $this->otherDeliveries($delivery)->where('sales_order_head_id', $orderId)
            ->join('delivery_detail', 'delivery_detail.delivery_head_id', '=', 'delivery_head.id')
            ->leftJoinSub($loaded, 'actual_load', fn ($join) => $join->on('actual_load.delivery_id', '=', 'delivery_head.id')
                ->on('actual_load.barang_id', '=', 'delivery_detail.barang_id'))
            ->selectRaw("delivery_detail.barang_id, SUM(CASE WHEN delivery_head.status = 'post' AND actual_load.delivery_id IS NOT NULL THEN actual_load.loaded_qty ELSE delivery_detail.qty END) as allocated_qty")
            ->groupBy('delivery_detail.barang_id')->pluck('allocated_qty', 'barang_id');
    }

    /**
     * @param array<int, array{barang_id:mixed, qty:mixed}> $details
     * @return array<int, array{barang_id:int, qty:float}>
     */
    private function normalizeDetailsFromSalesOrder(int $salesOrderId, array $details, ?Delivery $delivery = null): array
    {
        $soDetails = DB::table('sales_order_detail')
            ->where('sales_order_head_id', $salesOrderId)
            ->select('barang_id', DB::raw('SUM(qty) as qty_so'))
            ->groupBy('barang_id')
            ->get();

        $allocated = $this->allocatedQuantities($salesOrderId, $delivery);
        $limits = $soDetails->pluck('qty_so', 'barang_id')->map(fn ($qty, $id) => max(0, round($qty - (float) $allocated->get($id, 0), 2)));
        $quantities = [];
        foreach ($details as $index => $detail) {
            $id = $detail['barang_id'];
            if (!$limits->has($id) || isset($quantities[$id])) {
                throw ValidationException::withMessages(["details.$index.barang_id" => 'Periksa barang DO. Setiap barang harus berasal dari SO dan hanya tampil sekali.']);
            }
            $qty = (float) $detail['qty'];
            if ($qty > (float) $limits[$id]) {
                throw ValidationException::withMessages(["details.$index.qty" => 'Jumlah kirim melebihi sisa SO setelah memperhitungkan seluruh DO lain, termasuk Draft.']);
            }
            $quantities[$id] = $qty;
        }
        if (array_sum($quantities) <= 0) {
            throw ValidationException::withMessages(['details' => 'Isi jumlah kirim minimal satu barang.']);
        }
        return $soDetails->map(fn ($row) => [
            'barang_id' => $row->barang_id,
            'qty' => $quantities[$row->barang_id] ?? 0,
        ])->all();
    }
}
