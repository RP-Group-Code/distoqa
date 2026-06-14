<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\PurchasePrice;
use App\Models\Supplier;
use App\Support\DocumentNumberGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function index(): View
    {
        $detailTotals = DB::table('purchase_order_detail')
            ->selectRaw("
                purchase_order_head_id,
                COUNT(*) as detail_rows,
                COALESCE(SUM(dpp), 0) as total_dpp,
                COALESCE(SUM(dpp * disc / 100), 0) as total_disc,
                COALESCE(SUM((dpp - (dpp * disc / 100)) * ppn / 100), 0) as total_ppn,
                COALESCE(SUM(total), 0) as grand_total
            ")
            ->groupBy('purchase_order_head_id');

        $purchaseOrders = PurchaseOrder::query()
            ->with(['supplier'])
            ->leftJoinSub($detailTotals, 'detail_totals', function ($join) {
                $join->on('detail_totals.purchase_order_head_id', '=', 'purchase_order_head.id');
            })
            ->select('purchase_order_head.*')
            ->selectRaw('COALESCE(detail_totals.detail_rows, 0) as details_count')
            ->selectRaw('COALESCE(detail_totals.total_dpp, 0) as total_dpp')
            ->selectRaw('COALESCE(detail_totals.total_disc, 0) as total_disc')
            ->selectRaw('COALESCE(detail_totals.total_ppn, 0) as total_ppn')
            ->selectRaw('COALESCE(detail_totals.grand_total, 0) as grand_total')
            ->latest()
            ->get();
        $statusOptions = ['draft', 'approved', 'pending', 'cancelled', 'post'];

        return view('purchase-orders.index', compact('purchaseOrders', 'statusOptions'));
    }

    public function create(): View
    {
        return view('purchase-orders.create', array_merge(
            ['docNo' => $this->generateDocNo()],
            $this->formOptions()
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePurchaseOrder($request);

        DB::transaction(function () use ($validated): void {
            $purchaseOrder = PurchaseOrder::create([
                'supplier_id' => $validated['supplier_id'],
                'doc_no' => $this->generateDocNo(),
                'status' => 'draft',
                'created_by' => Auth::id(),
            ]);

            $details = collect($validated['details'])->map(function (array $detail): array {
                return [
                    'barang_id' => $detail['barang_id'],
                    'qty' => $detail['qty'],
                    'dpp' => $detail['dpp'],
                    'ppn' => $detail['ppn'] ?? 11,
                    'disc' => $detail['disc'] ?? 0,
                ];
            })->all();

            $purchaseOrder->details()->createMany($details);
        });

        return redirect()
            ->route('purchase-orders.index')
            ->with('success', 'Purchase Order berhasil ditambahkan.');
    }

    public function edit(PurchaseOrder $purchaseOrder): View
    {
        return view('purchase-orders.edit', array_merge(
            [
                'purchaseOrder' => $purchaseOrder->load('details'),
                'docNo' => $purchaseOrder->doc_no,
            ],
            $this->formOptions()
        ));
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $validated = $this->validatePurchaseOrder($request);

        DB::transaction(function () use ($purchaseOrder, $validated): void {
            $purchaseOrder->update([
                'supplier_id' => $validated['supplier_id'],
                'status' => $validated['status'],
            ]);

            $purchaseOrder->details()->delete();

            $details = collect($validated['details'])->map(function (array $detail): array {
                return [
                    'barang_id' => $detail['barang_id'],
                    'qty' => $detail['qty'],
                    'dpp' => $detail['dpp'],
                    'ppn' => $detail['ppn'] ?? 11,
                    'disc' => $detail['disc'] ?? 0,
                ];
            })->all();

            $purchaseOrder->details()->createMany($details);
        });

        return redirect()
            ->route('purchase-orders.index')
            ->with('success', 'Purchase Order berhasil diubah.');
    }

    public function destroy(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        try {
            $purchaseOrder->delete();

            return redirect()
                ->route('purchase-orders.index')
                ->with('success', 'Purchase Order berhasil dihapus.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('purchase-orders.index')
                ->with('error', 'Purchase Order tidak bisa dihapus karena masih dipakai data lain.');
        }
    }

    public function bulkUpdateStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:purchase_order_head,id'],
            'status' => ['required', Rule::in(['draft', 'approved', 'pending', 'cancelled', 'post'])],
        ]);

        PurchaseOrder::query()
            ->whereIn('id', $validated['ids'])
            ->update(['status' => $validated['status']]);

        return redirect()
            ->route('purchase-orders.index')
            ->with('success', count($validated['ids']).' Purchase Order berhasil diubah status.');
    }

    protected function validatePurchaseOrder(Request $request): array
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'exists:supplier,id'],
            'status' => ['required', Rule::in(['draft', 'approved', 'pending', 'cancelled', 'post'])],
            'details' => ['required', 'array', 'min:1'],
            'details.*.barang_id' => ['required', 'exists:barang,id'],
            'details.*.qty' => ['required', 'numeric', 'gt:0'],
            'details.*.dpp' => ['required', 'numeric', 'min:0'],
            'details.*.ppn' => ['nullable', 'numeric', 'min:0'],
            'details.*.disc' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $invalidItems = Item::query()
            ->whereIn('id', collect($validated['details'])->pluck('barang_id')->all())
            ->where(function ($query) use ($validated) {
                $query->whereNull('supplier_id')
                    ->orWhere('supplier_id', '!=', $validated['supplier_id']);
            })
            ->pluck('nama')
            ->all();

        if (! empty($invalidItems)) {
            throw ValidationException::withMessages([
                'details' => ['Semua barang pada Purchase Order harus berasal dari supplier yang dipilih.'],
            ]);
        }

        return $validated;
    }

    protected function formOptions(): array
    {
        return [
            'suppliers' => Supplier::query()->orderBy('nama')->get(['id', 'nama']),
            'items' => Item::query()->orderBy('nama')->get(['id', 'nama', 'sku', 'supplier_id']),
            'purchasePrices' => PurchasePrice::query()
                ->orderByDesc('id')
                ->get(['id', 'barang_id', 'kode_harga', 'nominal', 'keterangan']),
        ];
    }

    private function generateDocNo(): string
    {
        return DocumentNumberGenerator::next('purchase_order_head', 'PO', 'B');
    }
}
