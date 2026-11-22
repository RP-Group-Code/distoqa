<?php

namespace App\Http\Controllers;

use App\Support\BranchData;
use App\Support\DocumentNumberGenerator;
use App\Support\StockMutationSync;
use App\Support\TransactionEditLock;
use App\Models\Car;
use App\Models\Warehouse;
use App\Models\WarehouseLoad;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WarehouseLoadController extends Controller
{
    public function index(): View
    {
        $warehouseLoads = WarehouseLoad::query()
            ->leftJoin('delivery_head', 'delivery_head.id', '=', 'load_barang_head.delivery_head_id')
            ->leftJoin('sales_order_head', 'sales_order_head.id', '=', 'delivery_head.sales_order_head_id')
            ->leftJoin('gudang', 'gudang.id', '=', 'load_barang_head.gudang_id')
            ->leftJoin('mobil', 'mobil.id', '=', 'load_barang_head.mobil_id')
            ->leftJoin('users', 'users.id', '=', 'load_barang_head.created_by')
            ->select(
                'load_barang_head.*',
                'delivery_head.doc_no as delivery_doc_no',
                'sales_order_head.doc_no as sales_order_doc_no',
                'gudang.nama as gudang_nama',
                'mobil.plat_nomor as mobil_plat_nomor',
                'users.name as created_by_name'
            )
            ->orderByDesc('load_barang_head.id')
            ->get();
        $statusOptions = ['draft', 'pending', 'loaded', 'cancelled', 'post'];

        return view('warehouse-loads.index', compact('warehouseLoads', 'statusOptions'));
    }

    public function create(): View
    {
        return view('warehouse-loads.create', array_merge(
            ['docNo' => $this->generateDocNo()],
            $this->formOptions()
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'delivery_head_id' => [
                'required',
                Rule::exists('delivery_head', 'id')
                    ->where(fn ($query) => $query->where('status', 'delivered')->whereNull('deleted_at')),
            ],
            'gudang_id' => ['required', 'exists:gudang,id'],
            'mobil_id' => ['nullable', 'exists:mobil,id'],
            'status' => ['required', Rule::in(['draft', 'pending', 'loaded', 'cancelled', 'post'])],
            'details' => ['required', 'array', 'min:1'],
            'details.*.barang_id' => ['required', 'exists:barang,id'],
            'details.*.qty' => ['required', 'numeric', 'min:0'],
        ]);

        $this->ensureLoadingWarehouse((int) $validated['gudang_id']);

        $delivery = BranchData::table('delivery_head')
            ->where('id', $validated['delivery_head_id'])
            ->where('status', 'delivered')
            ->whereNull('deleted_at')
            ->first(['id', 'sales_order_head_id']);

        if (!$delivery) {
            return back()
                ->withErrors(['delivery_head_id' => 'DO tidak ditemukan.'])
                ->withInput();
        }

        $normalizedDetails = $this->normalizeDetailsFromDelivery(
            (int) $validated['delivery_head_id'],
            $validated['details']
        );

        if (empty($normalizedDetails)) {
            throw ValidationException::withMessages([
                'delivery_head_id' => ['Delivery Order tidak memiliki detail barang untuk Load Barang.'],
            ]);
        }

        DB::transaction(function () use ($validated, $delivery, $normalizedDetails): void {
            $payload = collect($validated)->except('details')->all();
            if (Schema::hasColumn('load_barang_head', 'sales_order_head_id')) {
                $payload['sales_order_head_id'] = $delivery->sales_order_head_id;
            }
            $payload['doc_no'] = $this->generateDocNo();
            $payload['status'] = 'draft';
            $payload['created_by'] = Auth::id();
            $payload['driver_user_id'] = $this->assignedDriver($payload['mobil_id'] ?? null);

            $warehouseLoad = WarehouseLoad::create($payload);
            $warehouseLoad->details()->createMany($normalizedDetails);
            StockMutationSync::syncWarehouseLoad($warehouseLoad->fresh('details'));
        });

        return redirect()->route('warehouse-loads.index')->with('success', 'Load Barang Gudang berhasil ditambahkan.');
    }

    public function edit(WarehouseLoad $load_barang_gudang): View
    {
        TransactionEditLock::ensureEditable($load_barang_gudang->status);

        return view('warehouse-loads.edit', array_merge([
            'warehouseLoad' => $load_barang_gudang->load('details'),
        ], $this->formOptions()));
    }

    public function update(Request $request, WarehouseLoad $load_barang_gudang): RedirectResponse
    {
        TransactionEditLock::ensureEditable($load_barang_gudang->status);

        $validated = $request->validate([
            'delivery_head_id' => [
                'required',
                Rule::exists('delivery_head', 'id')
                    ->where(fn ($query) => $query->where('status', 'delivered')->whereNull('deleted_at')),
            ],
            'gudang_id' => ['required', 'exists:gudang,id'],
            'mobil_id' => ['nullable', 'exists:mobil,id'],
            'doc_no' => ['required', 'string', 'max:100', Rule::unique('load_barang_head', 'doc_no')->ignore($load_barang_gudang->id)],
            'status' => ['required', Rule::in(['draft', 'pending', 'loaded', 'cancelled', 'post'])],
            'details' => ['required', 'array', 'min:1'],
            'details.*.barang_id' => ['required', 'exists:barang,id'],
            'details.*.qty' => ['required', 'numeric', 'min:0'],
        ]);

        $this->ensureLoadingWarehouse((int) $validated['gudang_id']);

        $delivery = BranchData::table('delivery_head')
            ->where('id', $validated['delivery_head_id'])
            ->where('status', 'delivered')
            ->whereNull('deleted_at')
            ->first(['id', 'sales_order_head_id']);

        if (!$delivery) {
            return back()
                ->withErrors(['delivery_head_id' => 'DO tidak ditemukan.'])
                ->withInput();
        }

        $normalizedDetails = $this->normalizeDetailsFromDelivery(
            (int) $validated['delivery_head_id'],
            $validated['details']
        );

        if (empty($normalizedDetails)) {
            throw ValidationException::withMessages([
                'delivery_head_id' => ['Delivery Order tidak memiliki detail barang untuk Load Barang.'],
            ]);
        }

        DB::transaction(function () use ($validated, $delivery, $load_barang_gudang, $normalizedDetails): void {
            $load_barang_gudang = WarehouseLoad::query()->lockForUpdate()->findOrFail($load_barang_gudang->getKey());
            TransactionEditLock::ensureEditable($load_barang_gudang->status);

            $payload = collect($validated)->except('details')->all();
            if (array_key_exists('mobil_id', $payload)
                && ((int) $payload['mobil_id'] !== (int) $load_barang_gudang->mobil_id || $load_barang_gudang->driver_user_id === null)) {
                $payload['driver_user_id'] = $this->assignedDriver($payload['mobil_id']);
            }
            if (Schema::hasColumn('load_barang_head', 'sales_order_head_id')) {
                $payload['sales_order_head_id'] = $delivery->sales_order_head_id;
            }

            $load_barang_gudang->update($payload);
            $load_barang_gudang->details()->delete();
            $load_barang_gudang->details()->createMany($normalizedDetails);

            if ($validated['status'] === 'loaded') {
                $this->markDeliveriesAsPosted([$validated['delivery_head_id']]);
            }

            StockMutationSync::syncWarehouseLoad($load_barang_gudang->fresh('details'));
        });

        return redirect()->route('warehouse-loads.index')->with('success', 'Load Barang Gudang berhasil diubah.');
    }

    public function destroy(WarehouseLoad $load_barang_gudang): RedirectResponse
    {
        try {
            DB::transaction(function () use ($load_barang_gudang): void {
                StockMutationSync::clearTransaction('warehouse_load', (int) $load_barang_gudang->id);
                $load_barang_gudang->delete();
            });

            return redirect()->route('warehouse-loads.index')->with('success', 'Load Barang Gudang berhasil dihapus.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('warehouse-loads.index')->with('error', 'Load Barang Gudang tidak bisa dihapus karena masih dipakai data lain.');
        }
    }

    public function bulkUpdateStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:load_barang_head,id'],
            'status' => ['required', Rule::in(['draft', 'pending', 'loaded', 'cancelled', 'post'])],
        ]);

        DB::transaction(function () use ($validated): void {
            TransactionEditLock::ensureBulkEditable(WarehouseLoad::query(), $validated['ids']);

            $deliveryIds = WarehouseLoad::query()
                ->whereIn('id', $validated['ids'])
                ->pluck('delivery_head_id')
                ->filter()
                ->all();

            WarehouseLoad::query()
                ->whereIn('id', $validated['ids'])
                ->update(['status' => $validated['status']]);

            if ($validated['status'] === 'loaded') {
                $this->markDeliveriesAsPosted($deliveryIds);
            }

            WarehouseLoad::query()
                ->whereIn('id', $validated['ids'])
                ->with('details')
                ->get()
                ->each(fn (WarehouseLoad $warehouseLoad) => StockMutationSync::syncWarehouseLoad($warehouseLoad));
        });

        return redirect()
            ->route('warehouse-loads.index')
            ->with('success', count($validated['ids']).' Load Gudang berhasil diubah status.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formOptions(): array
    {
        $deliveries = BranchData::table('delivery_head')
            ->leftJoin('sales_order_head', 'sales_order_head.id', '=', 'delivery_head.sales_order_head_id')
            ->where('delivery_head.status', 'delivered')
            ->whereNull('delivery_head.deleted_at')
            ->select(
                'delivery_head.id',
                'delivery_head.doc_no',
                'delivery_head.status',
                'sales_order_head.doc_no as sales_order_doc_no'
            )
            ->orderByDesc('delivery_head.id')
            ->get();

        $deliveryIds = $deliveries->pluck('id')->all();
        $deliveryItems = collect();

        if (!empty($deliveryIds)) {
            $deliveryItems = DB::table('delivery_detail')
                ->leftJoin('barang', 'barang.id', '=', 'delivery_detail.barang_id')
                ->whereIn('delivery_detail.delivery_head_id', $deliveryIds)
                ->orderBy('delivery_detail.id')
                ->get([
                    'delivery_detail.delivery_head_id',
                    'delivery_detail.barang_id',
                    'delivery_detail.qty',
                    'barang.nama as barang_nama',
                    'barang.sku as barang_sku',
                ]);
        }

        $itemSummaryByDelivery = [];
        foreach ($deliveryItems as $row) {
            $deliveryId = (int) $row->delivery_head_id;
            $itemLabel = trim(($row->barang_nama ?? 'Barang') . (($row->barang_sku ?? '') !== '' ? ' (' . $row->barang_sku . ')' : ''));

            if (!isset($itemSummaryByDelivery[$deliveryId])) {
                $itemSummaryByDelivery[$deliveryId] = [];
            }

            if (!in_array($itemLabel, $itemSummaryByDelivery[$deliveryId], true)) {
                $itemSummaryByDelivery[$deliveryId][] = $itemLabel;
            }
        }

        $deliveryDetailsMap = [];
        foreach ($deliveryItems as $row) {
            $deliveryId = (int) $row->delivery_head_id;
            if (!isset($deliveryDetailsMap[$deliveryId])) {
                $deliveryDetailsMap[$deliveryId] = [];
            }

            $barangId = (int) $row->barang_id;
            $barangLabel = trim(($row->barang_nama ?? 'Barang') . (($row->barang_sku ?? '') !== '' ? ' (' . $row->barang_sku . ')' : ''));

            if (!isset($deliveryDetailsMap[$deliveryId][$barangId])) {
                $deliveryDetailsMap[$deliveryId][$barangId] = [
                    'barang_id' => $barangId,
                    'barang_label' => $barangLabel,
                    'qty_do' => 0,
                ];
            }

            $deliveryDetailsMap[$deliveryId][$barangId]['qty_do'] += (float) $row->qty;
        }

        $deliveries = $deliveries->map(function ($delivery) use ($itemSummaryByDelivery, $deliveryDetailsMap) {
            $items = $itemSummaryByDelivery[(int) $delivery->id] ?? [];
            $delivery->item_summary = empty($items) ? '' : implode(', ', $items);
            $delivery->details_payload = array_values($deliveryDetailsMap[(int) $delivery->id] ?? []);

            return $delivery;
        });

        return [
            'deliveries' => $deliveries,
            'warehouses' => Warehouse::query()
                ->where('kode', 'like', 'GDG-LD%')
                ->orderBy('kode')
                ->get(['id', 'nama']),
            'cars' => BranchData::table('mobil')->orderBy('plat_nomor')->get(['id', 'plat_nomor', 'nama']),
            'statusOptions' => ['draft', 'pending', 'loaded', 'cancelled', 'post'],
        ];
    }

    private function generateDocNo(): string
    {
        return DocumentNumberGenerator::next('load_barang_head', 'LB', 'J');
    }

    /**
     * @param array<int, int|string|null> $deliveryIds
     */
    private function markDeliveriesAsPosted(array $deliveryIds): void
    {
        $ids = collect($deliveryIds)
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (empty($ids)) {
            return;
        }

        BranchData::table('delivery_head')
            ->whereIn('id', $ids)
            ->update(['status' => 'post']);
    }

    private function ensureLoadingWarehouse(int $warehouseId): void
    {
        $warehouseCode = Warehouse::query()->whereKey($warehouseId)->value('kode');

        if (! str_starts_with((string) $warehouseCode, 'GDG-LD')) {
            throw ValidationException::withMessages([
                'gudang_id' => ['Load Gudang hanya boleh menggunakan gudang loading.'],
            ]);
        }
    }

    /**
     * @param array<int, array{barang_id:mixed, qty:mixed}> $details
     * @return array<int, array{barang_id:int, qty:float}>
     */
    private function normalizeDetailsFromDelivery(int $deliveryId, array $details): array
    {
        $deliveryDetails = DB::table('delivery_detail')
            ->where('delivery_head_id', $deliveryId)
            ->select('barang_id', DB::raw('SUM(qty) as qty_do'))
            ->groupBy('barang_id')
            ->get();

        $allowedBarangIds = $deliveryDetails
            ->pluck('barang_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $qtyByBarang = collect($details)
            ->mapWithKeys(function (array $detail): array {
                $barangId = (int) ($detail['barang_id'] ?? 0);
                $qty = (float) ($detail['qty'] ?? 0);

                return [$barangId => $qty];
            })
            ->all();

        $normalized = [];
        foreach ($allowedBarangIds as $barangId) {
            $normalized[] = [
                'barang_id' => $barangId,
                'qty' => (float) ($qtyByBarang[$barangId] ?? 0),
            ];
        }

        return $normalized;
    }

    private function assignedDriver(int|string|null $carId): ?int
    {
        if ($carId === null) {
            return null;
        }

        $car = Car::query()->lockForUpdate()->find($carId);
        if (! $car) {
            throw ValidationException::withMessages(['mobil_id' => 'Mobil tidak tersedia di cabang ini.']);
        }

        $driver = $car->driver;

        return $driver && (int) $driver->cabang_id === BranchData::id() && $driver->hasAppRole('driver')
            ? $driver->id : null;
    }
}
