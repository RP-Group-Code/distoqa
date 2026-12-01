<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\PurchasePrice;
use App\Models\Supplier;
use App\Support\DocumentNumberGenerator;
use App\Support\TransactionEditLock;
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
                'cabang_id' => $validated['cabang_id'] ?? null,
                'doc_no' => $this->generateDocNo(),
                'status' => 'draft',
                'created_by' => Auth::id(),
                'due_date' => $validated['due_date'] ?? null,
                'currency' => $validated['currency'] ?? 'IDR',
                'payment_term' => $validated['payment_term'] ?? null,
            ]);

            $total_dpp = 0;
            $total_ppn = 0;
            $grand_total = 0;

            $details = collect($validated['details'])->map(function (array $detail) use (&$total_dpp, &$total_ppn, &$grand_total): array {
                $dpp = (float) $detail['dpp'];
                $ppnPercentage = (float) ($detail['ppn'] ?? 11);
                $discPercentage = (float) ($detail['disc'] ?? 0);
                
                $dppAfterDiscount = max(0, $dpp - ($dpp * $discPercentage / 100));
                $ppnValue = $dppAfterDiscount * ($ppnPercentage / 100);
                $total = $dppAfterDiscount + $ppnValue;

                $total_dpp += $dpp;
                $total_ppn += $ppnValue;
                $grand_total += $total;

                return [
                    'barang_id' => $detail['barang_id'],
                    'qty' => $detail['qty'],
                    'dpp' => $detail['dpp'],
                    'ppn' => $detail['ppn'] ?? 11,
                    'disc' => $detail['disc'] ?? 0,
                ];
            })->all();

            $purchaseOrder->details()->createMany($details);

            $purchaseOrder->update([
                'total_dpp' => $total_dpp,
                'total_ppn' => $total_ppn,
                'grand_total' => $grand_total,
            ]);
        });

        return redirect()
            ->route('purchase-orders.index')
            ->with('success', 'Purchase Order berhasil ditambahkan.');
    }

    public function edit(PurchaseOrder $purchaseOrder): View
    {
        TransactionEditLock::ensureEditable($purchaseOrder->status);

        return view('purchase-orders.edit', array_merge(
            [
                'purchaseOrder' => $purchaseOrder->load('details'),
                'docNo' => $purchaseOrder->doc_no,
            ],
            $this->formOptions([], $purchaseOrder)
        ));
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        DB::transaction(function () use ($request, $purchaseOrder): void {
            $purchaseOrder = PurchaseOrder::query()->lockForUpdate()->findOrFail($purchaseOrder->getKey());
            TransactionEditLock::ensureEditable($purchaseOrder->status);

            $validated = $this->validatePurchaseOrder($request);

            $purchaseOrder->update([
                'supplier_id' => $validated['supplier_id'],
                'cabang_id' => $validated['cabang_id'] ?? null,
                'status' => $validated['status'],
                'due_date' => $validated['due_date'] ?? null,
                'currency' => $validated['currency'] ?? 'IDR',
                'payment_term' => $validated['payment_term'] ?? null,
            ]);

            $purchaseOrder->details()->delete();

            $total_dpp = 0;
            $total_ppn = 0;
            $grand_total = 0;

            $details = collect($validated['details'])->map(function (array $detail) use (&$total_dpp, &$total_ppn, &$grand_total): array {
                $dpp = (float) $detail['dpp'];
                $ppnPercentage = (float) ($detail['ppn'] ?? 11);
                $discPercentage = (float) ($detail['disc'] ?? 0);
                
                $dppAfterDiscount = max(0, $dpp - ($dpp * $discPercentage / 100));
                $ppnValue = $dppAfterDiscount * ($ppnPercentage / 100);
                $total = $dppAfterDiscount + $ppnValue;

                $total_dpp += $dpp;
                $total_ppn += $ppnValue;
                $grand_total += $total;

                return [
                    'barang_id' => $detail['barang_id'],
                    'qty' => $detail['qty'],
                    'dpp' => $detail['dpp'],
                    'ppn' => $detail['ppn'] ?? 11,
                    'disc' => $detail['disc'] ?? 0,
                ];
            })->all();

            $purchaseOrder->details()->createMany($details);

            $purchaseOrder->update([
                'total_dpp' => $total_dpp,
                'total_ppn' => $total_ppn,
                'grand_total' => $grand_total,
            ]);
        });

        return redirect()
            ->route('purchase-orders.index')
            ->with('success', 'Purchase Order berhasil diubah.');
    }

    public function destroy(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        try {
            DB::transaction(function () use ($purchaseOrder): void {
                $purchaseOrder = PurchaseOrder::query()->lockForUpdate()->findOrFail($purchaseOrder->id);
                TransactionEditLock::ensureDeletable($purchaseOrder->status);
                $purchaseOrder->delete();
            });

            return redirect()
                ->route('purchase-orders.index')
                ->with('success', 'Purchase Order berhasil dihapus.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception) {
            throw $exception;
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

        DB::transaction(function () use ($validated): void {
            TransactionEditLock::ensureBulkEditable(PurchaseOrder::query(), $validated['ids']);

            PurchaseOrder::query()
                ->whereIn('id', $validated['ids'])
                ->update(['status' => $validated['status']]);
        });

        return redirect()
            ->route('purchase-orders.index')
            ->with('success', count($validated['ids']).' Purchase Order berhasil diubah status.');
    }

    protected function validatePurchaseOrder(Request $request): array
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'exists:supplier,id'],
            'cabang_id' => ['nullable', 'exists:cabang,id'],
            'status' => ['required', Rule::in(['draft', 'approved', 'pending', 'cancelled', 'post'])],
            'due_date' => ['nullable', 'date'],
            'currency' => ['nullable', 'string', 'max:10'],
            'payment_term' => ['nullable', 'string', 'max:50'],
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

    protected function formOptions(array $selectedQuantities = [], ?PurchaseOrder $purchaseOrder = null): array
    {
        $selectedQuantities = [];
        if ($purchaseOrder) {
            foreach ($purchaseOrder->details as $detail) {
                $selectedQuantities[$detail->barang_id] = $detail->qty;
            }
        }

        $items = Item::query()
            ->with(['satuan1:id,kode,nama', 'satuanDua:id,kode,nama', 'satuanTiga:id,kode,nama', 'satuanEmpat:id,kode,nama'])
            ->orderBy('nama')
            ->get([
                'id',
                'nama',
                'sku',
                'supplier_id',
                'satuan_id',
                'satuan2',
                'satuan3',
                'satuan4',
                'isi1',
                'isi2',
                'isi3',
                'isi4',
            ]);

        $itemBreakdowns = [];

        foreach ($items as $item) {
            $qty = (float) ($selectedQuantities[$item->id] ?? 0);
            $itemBreakdowns[$item->id] = $this->decomposeQtyByLevels($item, $qty);
        }

        return [
            'suppliers' => Supplier::query()->orderBy('nama')->get(['id', 'nama']),
            'cabangs' => \App\Models\Cabang::query()->orderBy('nama')->get(['id', 'nama', 'kode']),
            'items' => $items,
            'itemQtyBreakdowns' => $itemBreakdowns,
            'purchasePrices' => PurchasePrice::query()
                ->orderByDesc('id')
                ->get(['id', 'barang_id', 'kode_harga', 'nominal', 'keterangan']),
        ];
    }

    private function decomposeQtyByLevels(Item $item, float $baseQty): array
    {
        $remaining = max(0, $baseQty);
        $quantities = [
            'qty_level1' => 0,
            'qty_level2' => 0,
            'qty_level3' => 0,
            'qty_level4' => 0,
        ];

        $levels = [
            ['level' => 1, 'factor' => (float) $item->isi1],
            ['level' => 2, 'factor' => (float) $item->isi2],
            ['level' => 3, 'factor' => (float) $item->isi3],
            ['level' => 4, 'factor' => (float) $item->isi4],
        ];

        foreach ($levels as $levelData) {
            $factor = $levelData['factor'];
            if ($factor <= 0) {
                continue;
            }

            if ($factor == 1) {
                $quantities['qty_level' . $levelData['level']] = $remaining;
                $remaining = 0;
                continue;
            }

            $count = floor($remaining / $factor);
            $quantities['qty_level' . $levelData['level']] = $count;
            $remaining -= ($count * $factor);
        }

        return $quantities;
    }

    private function generateDocNo(): string
    {
        return DocumentNumberGenerator::next('purchase_order_head', 'PO', 'B');
    }
}
