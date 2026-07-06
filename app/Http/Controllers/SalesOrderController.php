<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Item;
use App\Models\SalesPrice;
use App\Models\SalesOrder;
use App\Support\DocumentNumberGenerator;
use App\Support\StockMutationSync;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SalesOrderController extends Controller
{
    public function index(): View
    {
        $detailTotals = DB::table('sales_order_detail')
            ->selectRaw("
                sales_order_head_id,
                COUNT(*) as detail_rows,
                COALESCE(SUM(dpp), 0) as total_dpp,
                COALESCE(SUM(dpp * disc / 100), 0) as total_disc,
                COALESCE(SUM((dpp - (dpp * disc / 100)) * ppn / 100), 0) as total_ppn,
                COALESCE(SUM(total), 0) as grand_total
            ")
            ->groupBy('sales_order_head_id');

        $salesOrders = SalesOrder::query()
            ->with(['customer'])
            ->leftJoinSub($detailTotals, 'detail_totals', function ($join) {
                $join->on('detail_totals.sales_order_head_id', '=', 'sales_order_head.id');
            })
            ->select('sales_order_head.*')
            ->selectRaw('COALESCE(detail_totals.detail_rows, 0) as details_count')
            ->selectRaw('COALESCE(detail_totals.total_dpp, 0) as total_dpp')
            ->selectRaw('COALESCE(detail_totals.total_disc, 0) as total_disc')
            ->selectRaw('COALESCE(detail_totals.total_ppn, 0) as total_ppn')
            ->selectRaw('COALESCE(detail_totals.grand_total, 0) as grand_total')
            ->latest()
            ->get();
        $statusOptions = ['draft', 'approved', 'pending', 'cancelled', 'post'];

        return view('sales-orders.index', compact('salesOrders', 'statusOptions'));
    }

    public function create(): View
    {
        return view('sales-orders.create', array_merge(
            ['docNo' => $this->generateDocNo()],
            $this->formOptions([], null)
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateSalesOrder($request);

        DB::transaction(function () use ($validated): void {
            $salesOrder = SalesOrder::create([
                'customer_id' => $validated['customer_id'],
                'salesman_id' => $validated['salesman_id'] ?? null,
                'cabang_id' => $validated['cabang_id'] ?? null,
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

            $salesOrder->details()->createMany($details);
            StockMutationSync::syncSalesOrder($salesOrder->fresh('details'));
        });

        return redirect()
            ->route('sales-orders.index')
            ->with('success', 'Sales Order berhasil ditambahkan.');
    }

    public function edit(SalesOrder $salesOrder): View
    {
        return view('sales-orders.edit', array_merge(
            [
                'salesOrder' => $salesOrder->load('details'),
                'docNo' => $salesOrder->doc_no,
            ],
            $this->formOptions($salesOrder->details->pluck('qty', 'barang_id')->all(), $salesOrder)
        ));
    }

    public function update(Request $request, SalesOrder $salesOrder): RedirectResponse
    {
        $validated = $this->validateSalesOrder($request, $salesOrder);

        DB::transaction(function () use ($salesOrder, $validated): void {
            $salesOrder->update([
                'customer_id' => $validated['customer_id'],
                'salesman_id' => $validated['salesman_id'] ?? null,
                'cabang_id' => $validated['cabang_id'] ?? null,
                'status' => $validated['status'],
            ]);

            $salesOrder->details()->delete();

            $details = collect($validated['details'])->map(function (array $detail): array {
                return [
                    'barang_id' => $detail['barang_id'],
                    'qty' => $detail['qty'],
                    'dpp' => $detail['dpp'],
                    'ppn' => $detail['ppn'] ?? 11,
                    'disc' => $detail['disc'] ?? 0,
                ];
            })->all();

            $salesOrder->details()->createMany($details);
            StockMutationSync::syncSalesOrder($salesOrder->fresh('details'));
        });

        return redirect()
            ->route('sales-orders.index')
            ->with('success', 'Sales Order berhasil diubah.');
    }

    public function destroy(SalesOrder $salesOrder): RedirectResponse
    {
        try {
            DB::transaction(function () use ($salesOrder): void {
                StockMutationSync::clearTransaction('sales_order', (int) $salesOrder->id);
                $salesOrder->delete();
            });

            return redirect()
                ->route('sales-orders.index')
                ->with('success', 'Sales Order berhasil dihapus.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('sales-orders.index')
                ->with('error', 'Sales Order tidak bisa dihapus karena masih dipakai data lain.');
        }
    }

    public function bulkUpdateStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:sales_order_head,id'],
            'status' => ['required', 'in:draft,approved,pending,cancelled,post'],
        ]);

        DB::transaction(function () use ($validated): void {
            SalesOrder::query()
                ->whereIn('id', $validated['ids'])
                ->update(['status' => $validated['status']]);

            SalesOrder::query()
                ->whereIn('id', $validated['ids'])
                ->with('details')
                ->get()
                ->each(fn (SalesOrder $salesOrder) => StockMutationSync::syncSalesOrder($salesOrder));
        });

        return redirect()
            ->route('sales-orders.index')
            ->with('success', count($validated['ids']).' Sales Order berhasil diubah status.');
    }

    protected function validateSalesOrder(Request $request, ?SalesOrder $salesOrder = null): array
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customer,id'],
            'salesman_id' => ['nullable', 'exists:salesman,id'],
            'cabang_id' => ['nullable', 'exists:cabang,id'],
            'status' => ['required', 'string', 'max:50'],
            'details' => ['required', 'array', 'min:1'],
            'details.*.barang_id' => ['required', 'exists:barang,id'],
            'details.*.qty' => ['nullable', 'numeric', 'gt:0'],
            'details.*.qty_level1' => ['nullable', 'numeric', 'min:0'],
            'details.*.qty_level2' => ['nullable', 'numeric', 'min:0'],
            'details.*.qty_level3' => ['nullable', 'numeric', 'min:0'],
            'details.*.qty_level4' => ['nullable', 'numeric', 'min:0'],
            'details.*.dpp' => ['required', 'numeric', 'min:0'],
            'details.*.ppn' => ['nullable', 'numeric', 'min:0'],
            'details.*.disc' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $validated['details'] = $this->normalizeDetailQuantities($validated['details']);

        $requestedQty = [];
        foreach ($validated['details'] as $index => $detail) {
            $qty = (float) ($detail['qty'] ?? 0);
            if ($qty <= 0) {
                throw ValidationException::withMessages([
                    "details.$index.qty" => 'Qty barang harus lebih besar dari 0.',
                ]);
            }
            $barangId = (int) $detail['barang_id'];
            $requestedQty[$barangId] = ($requestedQty[$barangId] ?? 0) + $qty;
        }

        $warehouse = \App\Models\Warehouse::where('kode', 'GDG-M01')->first();
        if ($warehouse) {
            $barangIds = array_keys($requestedQty);
            $stocks = \App\Models\Stock::where('gudang_id', $warehouse->id)
                ->whereIn('barang_id', $barangIds)
                ->pluck('qty_available', 'barang_id');

            $previouslyReserved = [];
            if ($salesOrder && $salesOrder->status !== 'cancelled') {
                $loadedQuantities = \App\Support\StockMutationSync::loadedQuantitiesBySalesOrder((int) $salesOrder->id);
                foreach ($salesOrder->details as $detail) {
                    $barangId = (int) $detail->barang_id;
                    $loaded = (float) $loadedQuantities->get($barangId, 0);
                    $reserveQty = max(0, (float) $detail->qty - $loaded);
                    $previouslyReserved[$barangId] = ($previouslyReserved[$barangId] ?? 0) + $reserveQty;
                }
            }

            foreach ($validated['details'] as $index => $detail) {
                $barangId = (int) $detail['barang_id'];
                $requested = $requestedQty[$barangId];
                
                $available = (float) ($stocks[$barangId] ?? 0);
                $reserved = (float) ($previouslyReserved[$barangId] ?? 0);
                $effectiveAvailable = $available + $reserved;

                if ($requested > $effectiveAvailable) {
                    $itemName = Item::find($barangId)->nama ?? 'Barang';
                    throw ValidationException::withMessages([
                        "details.$index.qty" => "Stok tidak mencukupi untuk {$itemName}. Tersedia: {$effectiveAvailable}, Diminta: {$requested}.",
                    ]);
                }
            }
        }

        $validated['details'] = $this->applySalesPriceAmounts(
            (int) $validated['customer_id'],
            $validated['details']
        );

        return $validated;
    }

    protected function formOptions(array $selectedQuantities = [], ?SalesOrder $salesOrder = null): array
    {
        $items = Item::query()
            ->with(['satuan1:id,kode,nama', 'satuanDua:id,kode,nama', 'satuanTiga:id,kode,nama', 'satuanEmpat:id,kode,nama'])
            ->orderBy('nama')
            ->get([
                'id',
                'nama',
                'sku',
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
        $itemStockLabels = [];
        $itemAvailableStocks = [];

        $warehouse = \App\Models\Warehouse::where('kode', 'GDG-M01')->first();
        $stocks = [];
        if ($warehouse) {
            $stocks = \App\Models\Stock::where('gudang_id', $warehouse->id)
                ->pluck('qty_available', 'barang_id')
                ->all();
        }

        $previouslyReserved = [];
        if ($salesOrder && $salesOrder->status !== 'cancelled') {
            $loadedQuantities = \App\Support\StockMutationSync::loadedQuantitiesBySalesOrder((int) $salesOrder->id);
            foreach ($salesOrder->details as $detail) {
                $barangId = (int) $detail->barang_id;
                $loaded = (float) $loadedQuantities->get($barangId, 0);
                $reserveQty = max(0, (float) $detail->qty - $loaded);
                $previouslyReserved[$barangId] = ($previouslyReserved[$barangId] ?? 0) + $reserveQty;
            }
        }

        foreach ($items as $item) {
            $qty = (float) ($selectedQuantities[$item->id] ?? 0);
            $itemBreakdowns[$item->id] = $this->decomposeQtyByLevels($item, $qty);

            $available = (float) ($stocks[$item->id] ?? 0);
            $reserved = (float) ($previouslyReserved[$item->id] ?? 0);
            $effectiveAvailable = $available + $reserved;

            $availableBreakdown = $this->decomposeQtyByLevels($item, $effectiveAvailable);
            
            $labelParts = [];
            if ($item->satuan1 && $availableBreakdown['qty_level1'] > 0) {
                $labelParts[] = strtoupper($item->satuan1->nama) . ' : ' . $availableBreakdown['qty_level1'];
            }
            if ($item->satuanDua && $availableBreakdown['qty_level2'] > 0) {
                $labelParts[] = strtoupper($item->satuanDua->nama) . ' : ' . $availableBreakdown['qty_level2'];
            }
            if ($item->satuanTiga && $availableBreakdown['qty_level3'] > 0) {
                $labelParts[] = strtoupper($item->satuanTiga->nama) . ' : ' . $availableBreakdown['qty_level3'];
            }
            if ($item->satuanEmpat && $availableBreakdown['qty_level4'] > 0) {
                $labelParts[] = strtoupper($item->satuanEmpat->nama) . ' : ' . $availableBreakdown['qty_level4'];
            }
            
            if ($effectiveAvailable <= 0) {
                $itemStockLabels[$item->id] = 'Stok Kosong';
            } else {
                $itemStockLabels[$item->id] = empty($labelParts) ? $effectiveAvailable : implode(' / ', $labelParts);
            }
            
            $itemAvailableStocks[$item->id] = $availableBreakdown;
        }

        return [
            'customers' => Customer::query()
                ->with('groupCustomer:id,kode,nama')
                ->orderBy('nama')
                ->get(['id', 'nama', 'group_customer_id']),
            'salesmen' => \App\Models\Salesman::query()->orderBy('nama')->get(['id', 'nama', 'kode']),
            'cabangs' => \App\Models\Cabang::query()->orderBy('nama')->get(['id', 'nama', 'kode']),
            'items' => $items,
            'itemQtyBreakdowns' => $itemBreakdowns,
            'itemStockLabels' => $itemStockLabels,
            'itemAvailableStocks' => $itemAvailableStocks,
            'salesPrices' => SalesPrice::query()
                ->orderByDesc('berlaku_mulai')
                ->orderByDesc('id')
                ->get(['id', 'barang_id', 'gorup_customer_id', 'harga', 'berlaku_mulai', 'berlaku_sampai']),
        ];
    }

    private function generateDocNo(): string
    {
        return DocumentNumberGenerator::next('sales_order_head', 'SO', 'J');
    }

    /**
     * @param array<int, array{barang_id:mixed, qty:mixed, qty_level1?:mixed, qty_level2?:mixed, qty_level3?:mixed, qty_level4?:mixed, dpp:mixed, ppn?:mixed, disc?:mixed}> $details
     * @return array<int, array{barang_id:int, qty:float, dpp:float, ppn:float, disc:float}>
     */
    private function normalizeDetailQuantities(array $details): array
    {
        $barangIds = collect($details)
            ->pluck('barang_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $items = Item::query()
            ->whereIn('id', $barangIds->all())
            ->get(['id', 'isi1', 'isi2', 'isi3', 'isi4'])
            ->keyBy('id');

        return collect($details)->map(function (array $detail) use ($items): array {
            $barangId = (int) ($detail['barang_id'] ?? 0);
            $item = $items->get($barangId);
            $qty = $this->composeQtyFromLevels($detail, $item);

            return [
                'barang_id' => $barangId,
                'qty' => $qty,
                'dpp' => (float) ($detail['dpp'] ?? 0),
                'ppn' => (float) ($detail['ppn'] ?? 11),
                'disc' => (float) ($detail['disc'] ?? 0),
            ];
        })->all();
    }

    private function composeQtyFromLevels(array $detail, ?Item $item): float
    {
        $levelValues = [
            (float) ($detail['qty_level1'] ?? 0),
            (float) ($detail['qty_level2'] ?? 0),
            (float) ($detail['qty_level3'] ?? 0),
            (float) ($detail['qty_level4'] ?? 0),
        ];

        $hasLevelInput = collect($levelValues)->contains(fn ($value) => $value > 0);

        if (! $item || ! $hasLevelInput) {
            return (float) ($detail['qty'] ?? 0);
        }

        $factors = [
            (float) ($item->isi1 ?? 0),
            (float) ($item->isi2 ?? 0),
            (float) ($item->isi3 ?? 0),
            (float) ($item->isi4 ?? 0),
        ];

        $qty = 0.0;

        foreach ($levelValues as $index => $value) {
            $factor = $factors[$index] ?: 0;

            if ($value > 0 && $factor > 0) {
                $qty += $value * $factor;
            }
        }

        return $qty;
    }

    /**
     * @return array<string, float>
     */
    private function decomposeQtyByLevels(Item $item, float $qty): array
    {
        $remaining = max(0, $qty);
        $levels = [];
        $factors = [
            'qty_level1' => (float) ($item->isi1 ?? 0),
            'qty_level2' => (float) ($item->isi2 ?? 0),
            'qty_level3' => (float) ($item->isi3 ?? 0),
            'qty_level4' => (float) ($item->isi4 ?? 0),
        ];

        foreach ($factors as $key => $factor) {
            if ($factor <= 0) {
                $levels[$key] = 0.0;
                continue;
            }

            if ($factor === 1.0) {
                $levels[$key] = round($remaining, 2);
                $remaining = 0;
                continue;
            }

            $value = floor($remaining / $factor);
            $levels[$key] = (float) $value;
            $remaining = round($remaining - ($value * $factor), 2);
        }

        return $levels;
    }

    /**
     * @param array<int, array{barang_id:mixed, qty:mixed, dpp:mixed, ppn?:mixed, disc?:mixed}> $details
     * @return array<int, array{barang_id:int, qty:float, dpp:float, ppn:float, disc:float}>
     */
    private function applySalesPriceAmounts(int $customerId, array $details): array
    {
        $groupCustomerId = Customer::query()->whereKey($customerId)->value('group_customer_id');

        if (! $groupCustomerId) {
            return $details;
        }

        $today = Carbon::today()->toDateString();
        $barangIds = collect($details)
            ->pluck('barang_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $prices = SalesPrice::query()
            ->where('gorup_customer_id', $groupCustomerId)
            ->whereIn('barang_id', $barangIds->all())
            ->where(function ($query) use ($today) {
                $query->whereNull('berlaku_mulai')
                    ->orWhere('berlaku_mulai', '<=', $today);
            })
            ->where(function ($query) use ($today) {
                $query->whereNull('berlaku_sampai')
                    ->orWhere('berlaku_sampai', '>=', $today);
            })
            ->orderByDesc('berlaku_mulai')
            ->orderByDesc('id')
            ->get(['barang_id', 'harga'])
            ->unique('barang_id')
            ->keyBy('barang_id');

        return collect($details)->map(function (array $detail) use ($prices): array {
            $barangId = (int) ($detail['barang_id'] ?? 0);
            $price = $prices->get($barangId);

            $normalized = [
                'barang_id' => $barangId,
                'qty' => (float) ($detail['qty'] ?? 0),
                'dpp' => (float) ($detail['dpp'] ?? 0),
                'ppn' => (float) ($detail['ppn'] ?? 11),
                'disc' => (float) ($detail['disc'] ?? 0),
            ];

            if ($price) {
                $normalized['dpp'] = round($normalized['qty'] * (float) $price->harga, 2);
            }

            return $normalized;
        })->all();
    }
}
