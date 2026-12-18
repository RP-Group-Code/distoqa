<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Item;
use App\Models\Salesman;
use App\Models\SalesPrice;
use App\Models\SalesOrder;
use App\Models\Stock;
use App\Models\Warehouse;
use App\Support\DocumentNumberGenerator;
use App\Support\MobileWorkspace;
use App\Support\StockMutationSync;
use App\Support\TransactionEditLock;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class SalesOrderController extends Controller
{
    private const UNAVAILABLE_WAREHOUSE = 'Gudang penjualan GDG-M01 belum tersedia untuk cabang ini.';

    public function index(): View
    {
        app(\App\Support\ExpireSalesOrderDrafts::class)->currentBranch();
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
            ->with(['customer', 'details'])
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
        $statusOptions = ['draft', 'approved', 'cancelled'];
        $fulfillment = \App\Support\SalesOrderFulfillment::stockProgress($salesOrders);

        return view('sales-orders.index', compact('salesOrders', 'statusOptions', 'fulfillment'));
    }

    public function create(): View
    {
        app(\App\Support\ExpireSalesOrderDrafts::class)->currentBranch();
        return view('sales-orders.create', array_merge(
            ['docNo' => $this->generateDocNo()],
            $this->formOptions()
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        app(\App\Support\ExpireSalesOrderDrafts::class)->currentBranch();
        $validated = $this->validateSalesOrder($request);

        DB::transaction(function () use ($validated): void {
            $salesOrder = SalesOrder::create([
                'customer_id' => $validated['customer_id'],
                'salesman_id' => $validated['salesman_id'] ?? null,
                'doc_no' => $this->generateDocNo(),
                'status' => 'draft',
                'created_by' => Auth::id(),
            ]);

            $salesOrder->details()->createMany($validated['details']);
            StockMutationSync::syncSalesOrder($salesOrder->fresh('details'));
        });

        return redirect()
            ->to($this->orderListUrl($request))
            ->with('success', 'Sales Order berhasil ditambahkan.');
    }

    public function edit(SalesOrder $salesOrder): View
    {
        if (request()->routeIs('mobile.*')) {
            MobileWorkspace::salesOrders(request()->user())->findOrFail($salesOrder->getKey());
        }

        app(\App\Support\ExpireSalesOrderDrafts::class)->currentBranch();
        $salesOrder = SalesOrder::query()->findOrFail($salesOrder->getKey());

        TransactionEditLock::ensureEditable($salesOrder->status);

        return view('sales-orders.edit', array_merge(
            [
                'salesOrder' => $salesOrder->load('details'),
                'docNo' => $salesOrder->doc_no,
            ],
            $this->formOptions($salesOrder)
        ));
    }

    public function update(Request $request, SalesOrder $salesOrder): RedirectResponse
    {
        app(\App\Support\ExpireSalesOrderDrafts::class)->currentBranch();
        DB::transaction(function () use ($request, $salesOrder): void {
            $orders = $request->routeIs('mobile.*') ? MobileWorkspace::salesOrders($request->user()) : SalesOrder::query();
            $salesOrder = $orders->lockForUpdate()->findOrFail($salesOrder->getKey());
            TransactionEditLock::ensureEditable($salesOrder->status);

            $validated = $this->validateSalesOrder($request, $salesOrder);

            $salesOrder->update([
                'customer_id' => $validated['customer_id'],
                'salesman_id' => $validated['salesman_id'] ?? null,
                'status' => $validated['status'],
            ]);

            $salesOrder->details()->delete();

            $salesOrder->details()->createMany($validated['details']);
            StockMutationSync::syncSalesOrder($salesOrder->fresh('details'));
        });

        return redirect()
            ->to($this->orderListUrl($request))
            ->with('success', 'Sales Order berhasil diubah.');
    }

    public function destroy(Request $request, SalesOrder $salesOrder): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request, $salesOrder): void {
                if ($request->routeIs('mobile.*')) {
                    $salesOrder = MobileWorkspace::salesOrders($request->user())->lockForUpdate()->findOrFail($salesOrder->getKey());
                } else {
                    $salesOrder = SalesOrder::query()->lockForUpdate()->findOrFail($salesOrder->id);
                }

                TransactionEditLock::ensureDeletable($salesOrder->status);
                StockMutationSync::clearTransaction('sales_order', (int) $salesOrder->id);
                $salesOrder->delete();
            });

            return redirect()
                ->to($this->orderListUrl($request))
                ->with('success', 'Sales Order berhasil dihapus.');
        } catch (HttpExceptionInterface|ModelNotFoundException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->to($this->orderListUrl($request))
                ->with('error', 'Sales Order tidak bisa dihapus karena masih dipakai data lain.');
        }
    }

    public function bulkUpdateStatus(Request $request): RedirectResponse
    {
        app(\App\Support\ExpireSalesOrderDrafts::class)->currentBranch();
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:sales_order_head,id'],
            'status' => ['required', 'in:draft,approved,cancelled'],
        ]);

        DB::transaction(function () use ($validated): void {
            TransactionEditLock::ensureBulkEditable(SalesOrder::query(), $validated['ids']);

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
        $mobile = $request->routeIs('mobile.*');
        $detailRules = $mobile ? [
            'details.*.unit_level' => ['required', 'integer', 'between:0,4'],
            'details.*.quantity' => ['required', 'numeric', 'gt:0'],
            'details.*.disc' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'details.*.detail_id' => ['nullable', 'integer', 'distinct'],
        ] : [
            'details.*.qty' => ['nullable', 'numeric', 'gt:0'],
            'details.*.qty_level1' => ['nullable', 'numeric', 'min:0'],
            'details.*.qty_level2' => ['nullable', 'numeric', 'min:0'],
            'details.*.qty_level3' => ['nullable', 'numeric', 'min:0'],
            'details.*.qty_level4' => ['nullable', 'numeric', 'min:0'],
            'details.*.detail_id' => ['nullable', 'integer', 'distinct'],
            'details.*.dpp' => ['required', 'numeric', 'min:0'],
            'details.*.ppn' => ['nullable', 'numeric', 'min:0'],
            'details.*.disc' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];

        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customer,id'],
            'salesman_id' => $mobile ? ['exclude'] : ['nullable', 'integer'],
            'status' => $mobile ? ['exclude'] : ['required', 'in:draft,approved,cancelled'],
            'details' => ['required', 'array', 'min:1'],
            'details.*.barang_id' => ['required', 'exists:barang,id'],
            ...$detailRules,
        ]);

        if ($mobile) {
            $validated['salesman_id'] = $this->linkedSalesmen()->where('salesman.user_id', $request->user()->id)->value('salesman.id');
            if ($validated['salesman_id'] === null) {
                throw ValidationException::withMessages(['salesman_id' => 'Akun Anda belum terhubung ke Master Salesman di cabang ini. Hubungi admin sebelum menyimpan Sales Order.']);
            }
            $validated['status'] = $salesOrder?->status ?? 'draft';
        } elseif (isset($validated['salesman_id']) && ! $this->linkedSalesmen()->whereKey($validated['salesman_id'])->exists()) {
            throw ValidationException::withMessages(['salesman_id' => 'Pilih salesman yang memiliki akun user di cabang ini.']);
        } elseif (empty($validated['salesman_id']) && $salesOrder?->salesman_id && ! $this->linkedSalesmen()->whereKey($salesOrder->salesman_id)->exists()) {
            $validated['salesman_id'] = $salesOrder->salesman_id;
        }

        $quantityField = $mobile ? 'quantity' : 'qty';
        $validated['details'] = $mobile
            ? $this->normalizeMobileDetails($validated['details'], $salesOrder)
            : $this->normalizeDetailQuantities($validated['details']);

        $requestedQty = [];
        foreach ($validated['details'] as $index => $detail) {
            $qty = (float) ($detail['qty'] ?? 0);
            if ($qty <= 0) {
                throw ValidationException::withMessages([
                    "details.$index.$quantityField" => 'Qty barang harus lebih besar dari 0.',
                ]);
            }
            $barangId = (int) $detail['barang_id'];
            $requestedQty[$barangId] = ($requestedQty[$barangId] ?? 0) + $qty;
        }

        $availableStock = $this->availableSalesStock(array_keys($requestedQty), $salesOrder);
        if ($availableStock === null) {
            throw ValidationException::withMessages(['stock' => self::UNAVAILABLE_WAREHOUSE]);
        }

        foreach ($validated['details'] as $index => $detail) {
            $barangId = (int) $detail['barang_id'];
            $requested = round($requestedQty[$barangId], 2);
            $available = round($availableStock[$barangId] ?? 0, 2);

            if ($requested > $available) {
                $itemName = Item::find($barangId)->nama ?? 'Barang';
                $shortage = round($requested - $available, 2);
                $unit = $mobile ? 'satuan dasar' : 'PCS';
                throw ValidationException::withMessages([
                    "details.$index.$quantityField" => "Stok {$itemName} tidak mencukupi. Tersedia {$available} {$unit}, diminta {$requested} {$unit}, kurang {$shortage} {$unit}.",
                ]);
            }
        }

        $validated['details'] = $this->applySalesPriceAmounts(
            (int) $validated['customer_id'],
            $validated['details'],
            $mobile,
            $salesOrder
        );

        return $validated;
    }

    private function orderListUrl(Request $request): string
    {
        return $request->routeIs('mobile.*') ? route('mobile.listing', 'orders') : route('sales-orders.index');
    }

    private function linkedSalesmen(): Builder
    {
        return Salesman::query()->join('users', fn ($join) => $join->on('users.id', '=', 'salesman.user_id')
            ->on('users.cabang_id', '=', 'salesman.cabang_id'));
    }

    protected function formOptions(?SalesOrder $salesOrder = null): array
    {
        $mobile = request()->routeIs('mobile.*');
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

        $detailQtyBreakdowns = [];
        $mobileItemUnits = [];
        $itemStockLabels = [];
        $itemAvailableStocks = [];
        $availableStock = $this->availableSalesStock($items->modelKeys(), $salesOrder);

        if ($salesOrder && ! $mobile) {
            $itemsById = $items->keyBy('id');
            foreach ($salesOrder->details as $detail) {
                $item = $itemsById->get($detail->barang_id);
                if ($item) {
                    $detailQtyBreakdowns[$detail->id] = $this->decomposeQtyByLevels($item, (float) $detail->qty);
                }
            }
        }

        foreach ($items as $item) {
            if ($mobile) {
                $mobileItemUnits[$item->id] = $this->mobileUnits($item);
            }

            $effectiveAvailable = $availableStock[$item->id] ?? 0;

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
                $totalLabel = number_format($effectiveAvailable, 2, ',', '.') . ' ' . strtoupper($item->satuan1?->nama ?? 'satuan terkecil');
                $itemStockLabels[$item->id] = $totalLabel . ' (GDG-M01)'
                    . (empty($labelParts) ? '' : ' — Rincian: ' . implode(' + ', $labelParts));
            }
            
            $itemAvailableStocks[$item->id] = $availableBreakdown;
        }

        return [
            'customers' => Customer::query()
                ->with('groupCustomer:id,kode,nama')
                ->orderBy('nama')
                ->get(['id', 'nama', 'group_customer_id']),
            'salesmen' => $mobile ? collect() : $this->linkedSalesmen()->orderBy('salesman.nama')
                ->get(['salesman.id', 'salesman.nama', 'salesman.kode', 'users.username', 'users.id as account_id']),
            'items' => $items,
            'detailQtyBreakdowns' => $detailQtyBreakdowns,
            'mobileItemUnits' => $mobileItemUnits,
            'mobileDetailRows' => $mobile ? $this->mobileDetailRows($salesOrder, $mobileItemUnits) : [],
            'itemStockLabels' => $itemStockLabels,
            'itemAvailableStocks' => $itemAvailableStocks,
            'availableStock' => $availableStock,
            'unavailableWarehouseMessage' => self::UNAVAILABLE_WAREHOUSE,
            'lockedPriceRows' => $salesOrder?->details->map(fn ($line) => [
                'id' => $line->id, 'barang_id' => $line->barang_id, 'harga' => $line->savedUnitPrice(),
            ])->values() ?? [],
            'salesPrices' => $this->effectiveSalesPrices($salesOrder)->get(['barang_id', 'gorup_customer_id', 'harga']),
        ];
    }

    private function availableSalesStock(array $itemIds, ?SalesOrder $salesOrder): ?array
    {
        $warehouseId = Warehouse::where('kode', 'GDG-M01')->value('id');
        if ($warehouseId === null) {
            return null;
        }

        $available = Stock::where('gudang_id', $warehouseId)->whereIn('barang_id', $itemIds)
            ->pluck('qty_available', 'barang_id')->map(fn ($qty) => (float) $qty)->all();

        if ($salesOrder && $salesOrder->status !== 'cancelled') {
            $loaded = StockMutationSync::loadedQuantitiesBySalesOrder((int) $salesOrder->id);
            foreach ($salesOrder->details as $detail) {
                $itemId = $detail->barang_id;
                $reserved = max(0, (float) $detail->qty - (float) $loaded->get($itemId, 0));
                $available[$itemId] = ($available[$itemId] ?? 0) + $reserved;
            }
        }

        return $available;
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
            $qty = round($this->composeQtyFromLevels($detail, $item), 2);

            return [
                'barang_id' => $barangId,
                'detail_id' => $detail['detail_id'] ?? null,
                'qty' => $qty,
                'dpp' => (float) ($detail['dpp'] ?? 0),
                'ppn' => (float) ($detail['ppn'] ?? 11),
                'disc' => (float) ($detail['disc'] ?? 0),
            ];
        })->all();
    }

    private function mobileUnits(Item $item): array
    {
        $units = [];
        foreach ([1 => $item->satuan1, 2 => $item->satuanDua, 3 => $item->satuanTiga, 4 => $item->satuanEmpat] as $level => $unit) {
            $factor = (float) $item->{"isi$level"};
            if ($level === 1 && $factor === 0.0) {
                $factor = 1;
            }
            if ($unit && $factor > 0) {
                $units[$level] = ['label' => $unit->nama ?: $unit->kode, 'factor' => $factor];
            }
        }

        return $units ?: [0 => ['label' => 'Satuan dasar', 'factor' => 1]];
    }

    private function mobileDetailRows(?SalesOrder $order, array $itemUnits): array
    {
        return $order?->details->map(function ($detail) use ($itemUnits) {
            $units = collect($itemUnits[$detail->barang_id] ?? [0 => ['factor' => 1]]);
            $qty = (float) $detail->qty;
            $level = $units->sortByDesc('factor')->keys()->first(function ($level) use ($units, $qty) {
                $inUnit = $qty / $units[$level]['factor'];

                return abs($inUnit - round($inUnit)) < 0.00000001;
            }) ?? $units->sortBy('factor')->keys()->first();

            return [
                'barang_id' => $detail->barang_id,
                'detail_id' => $detail->id,
                'unit_level' => $level,
                'quantity' => $qty / $units[$level]['factor'],
                'disc' => $detail->disc,
            ];
        })->all() ?? [];
    }

    private function normalizeMobileDetails(array $details, ?SalesOrder $order): array
    {
        $items = Item::query()->with(['satuan1', 'satuanDua', 'satuanTiga', 'satuanEmpat'])
            ->whereKey(array_column($details, 'barang_id'))->get()->keyBy('id');
        $savedDetails = $order?->details->keyBy('id');

        return collect($details)->map(function (array $detail, int $index) use ($items, $savedDetails) {
            $item = $items->get($detail['barang_id']);
            $units = $item ? $this->mobileUnits($item) : [];
            $unit = $units[$detail['unit_level']] ?? null;
            if (! $unit) {
                throw ValidationException::withMessages(["details.$index.unit_level" => 'Pilih satuan yang tersedia untuk barang ini.']);
            }

            $saved = $savedDetails?->get($detail['detail_id'] ?? null);
            if (filled($detail['detail_id'] ?? null) && ! $saved) {
                throw ValidationException::withMessages(["details.$index.detail_id" => 'Detail Sales Order tidak tersedia.']);
            }
            $sameItem = $saved && (int) $saved->barang_id === (int) $item->id;
            $discount = array_key_exists('disc', $detail) ? (float) $detail['disc'] : ($sameItem ? (float) $saved->disc : 0);

            return [
                'barang_id' => $item->id,
                'detail_id' => $detail['detail_id'] ?? null,
                'qty' => round((float) $detail['quantity'] * $unit['factor'], 2),
                'dpp' => 0,
                'ppn' => $sameItem ? (float) $saved->ppn : (float) ($item->ppn ?? 11),
                'disc' => $discount,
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
        arsort($factors, SORT_NUMERIC);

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

    private function effectiveSalesPrices(?SalesOrder $order): Builder
    {
        $date = ($order?->created_at ?? Carbon::today())->toDateString();

        return SalesPrice::query()
            ->where(fn ($query) => $query->whereNull('berlaku_mulai')->orWhere('berlaku_mulai', '<=', $date))
            ->where(fn ($query) => $query->whereNull('berlaku_sampai')->orWhere('berlaku_sampai', '>=', $date))
            ->orderByDesc('berlaku_mulai')->orderByDesc('id');
    }

    private function applySalesPriceAmounts(int $customerId, array $details, bool $mobile, ?SalesOrder $order): array
    {
        $groupId = Customer::query()->whereKey($customerId)->value('group_customer_id');
        $prices = $this->effectiveSalesPrices($order)->where('gorup_customer_id', $groupId)
            ->whereIn('barang_id', array_column($details, 'barang_id'))->get(['barang_id', 'harga'])
            ->unique('barang_id')->keyBy('barang_id');
        $saved = $order && (int) $order->customer_id === $customerId ? $order->details : collect();
        $byId = $saved->keyBy('id');
        $byItem = $saved->keyBy('barang_id');

        foreach ($details as $index => &$detail) {
            $itemId = $detail['barang_id'];
            $line = $byId->get($detail['detail_id'] ?? null);
            if (!$line || (int) $line->barang_id !== (int) $itemId) {
                $line = $byItem->get($itemId);
            }
            unset($detail['detail_id']);

            $unitPrice = $line?->savedUnitPrice() ?? $prices->get($itemId)?->harga;
            if ($unitPrice === null && ($groupId || $mobile)) {
                throw ValidationException::withMessages(["details.$index.dpp" => 'Harga jual barang belum tersedia untuk grup customer pada tanggal Draft SO.']);
            }
            // Older desktop orders without a pricing group use their entered line amount.
            $detail['unit_price'] = $unitPrice ?? round($detail['dpp'] / $detail['qty'], 2);
            if ($line && (float) $line->qty === (float) $detail['qty']) {
                $detail['dpp'] = $line->dpp;
            } elseif ($unitPrice !== null) {
                $detail['dpp'] = round($detail['qty'] * $unitPrice, 2);
            }
        }

        return $details;
    }
}
