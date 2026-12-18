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
        $warehouseLoads = WarehouseLoad::query()->with('deliveries:id,doc_no')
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
        $this->saveLoad($request, new WarehouseLoad);

        return redirect()->route('warehouse-loads.index')->with('success', 'Load Barang Gudang berhasil ditambahkan.');
    }

    public function edit(WarehouseLoad $load_barang_gudang): View
    {
        TransactionEditLock::ensureEditable($load_barang_gudang->status);

        return view('warehouse-loads.edit', array_merge([
            'warehouseLoad' => $load_barang_gudang->load('details'),
            'savedDriverName' => BranchData::table('users')->where('id', $load_barang_gudang->driver_user_id)->value('name'),
        ], $this->formOptions($load_barang_gudang)));
    }

    public function update(Request $request, WarehouseLoad $load_barang_gudang): RedirectResponse
    {
        TransactionEditLock::ensureEditable($load_barang_gudang->status);

        $this->saveLoad($request, $load_barang_gudang);

        return redirect()->route('warehouse-loads.index')->with('success', 'Load Barang Gudang berhasil diubah.');
    }

    private function saveLoad(Request $request, WarehouseLoad $load): void
    {
        // Older forms posted a single DO without repeating its ID on each line.
        if ($request->missing('delivery_ids') && $request->filled('delivery_head_id')) {
            $request->merge(['delivery_ids' => [$request->input('delivery_head_id')]]);
        }
        $data = $request->validate([
            'delivery_ids' => ['required', 'array', 'min:1'],
            'delivery_ids.*' => ['required', 'integer', 'distinct'],
            'gudang_id' => ['required', 'exists:gudang,id'],
            'mobil_id' => ['nullable', 'exists:mobil,id'],
            'tanggal_keberangkatan' => [!$load->exists || $load->tanggal_keberangkatan ? 'required' : 'nullable', 'date_format:Y-m-d'],
            'doc_no' => $load->exists ? ['required', 'string', 'max:100', Rule::unique('load_barang_head')->ignore($load->id)] : ['exclude'],
            'status' => ['required', Rule::in(['draft', 'pending', 'loaded', 'cancelled', 'post'])],
            'details' => ['required', 'array', 'min:1'],
            'details.*.delivery_head_id' => ['sometimes', 'required', 'integer'],
            'details.*.barang_id' => ['required', 'integer'],
            'details.*.qty' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
        ]);
        $this->ensureLoadingWarehouse((int) $data['gudang_id']);

        DB::transaction(function () use ($load, $data) {
            if ($load->exists) {
                $load = WarehouseLoad::query()->lockForUpdate()->findOrFail($load->id);
                \App\Support\SalesOrderFulfillment::ensureLoadUnreceived($load->id);
                TransactionEditLock::ensureEditable($load->status);
            }
            $ids = array_map('intval', $data['delivery_ids']);
            $sources = BranchData::table('delivery_head')->whereIn('id', $ids)->whereNull('deleted_at')
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $current = $load->exists ? $load->sourceDeliveries()->pluck('id')->all() : [];
            foreach ($ids as $id) {
                $source = $sources->get($id);
                if (!$source || ($source->status !== 'delivered' && !in_array($id, $current))) {
                    throw ValidationException::withMessages(['delivery_ids' => 'Pilih DO tersedia dari cabang ini.']);
                }
            }
            $this->ensureAvailable($ids, $load);
            $lines = $this->loadLines($ids, $data['details']);
            $payload = collect($data)->except(['delivery_ids', 'details'])->all();
            // Keep the original reference for integrations that read single-DO loads.
            $payload['delivery_head_id'] = $ids[0];
            if (Schema::hasColumn('load_barang_head', 'sales_order_head_id')) {
                $payload['sales_order_head_id'] = $sources[$ids[0]]->sales_order_head_id;
            }
            if (!$load->exists || (array_key_exists('mobil_id', $payload)
                && ((int) $payload['mobil_id'] !== (int) $load->mobil_id || !$load->driver_user_id))) {
                $payload['driver_user_id'] = $this->assignedDriver($payload['mobil_id'] ?? null);
            }
            if (!$load->exists) {
                $payload['doc_no'] = $this->generateDocNo();
                $payload['status'] = 'draft';
                $payload['created_by'] = Auth::id();
            }
            $load->fill($payload)->save();
            $load->deliveries()->sync($ids);
            $load->details()->delete();
            $load->details()->createMany($lines);
            if ($load->status === 'loaded') {
                $this->markDeliveriesAsPosted($ids);
            }
            StockMutationSync::syncWarehouseLoad($load->fresh('details'));
        }, 3);
    }

    private function ensureAvailable(array $ids, WarehouseLoad $load): void
    {
        $occupied = WarehouseLoad::query()->when($load->exists, fn ($q) => $q->whereKeyNot($load->id))
            ->where('status', '!=', 'cancelled')
            ->where(fn ($q) => $q->whereIn('delivery_head_id', $ids)
                ->orWhereHas('deliveries', fn ($do) => $do->whereIn('delivery_head.id', $ids)))
            ->lockForUpdate()->first();
        if ($occupied) {
            throw ValidationException::withMessages(['delivery_ids' => 'DO sudah digunakan pada Load Barang '.$occupied->doc_no.'.']);
        }
    }

    private function loadLines(array $ids, array $inputs): array
    {
        $limits = DB::table('delivery_detail')->whereIn('delivery_head_id', $ids)
            ->select('delivery_head_id', 'barang_id', DB::raw('SUM(qty) as qty'))
            ->groupBy('delivery_head_id', 'barang_id')->get()->groupBy('delivery_head_id');
        $lines = [];
        $seen = [];
        foreach ($inputs as $row) {
            $id = $row['delivery_head_id'] ?? (count($ids) === 1 ? $ids[0] : null);
            $item = $row['barang_id'];
            $source = $limits->get($id)?->firstWhere('barang_id', $item);
            if (!$source || isset($seen[$id][$item]) || (float) $row['qty'] > (float) $source->qty) {
                throw ValidationException::withMessages(['details' => 'Periksa DO asal, barang, dan jumlah muat. Jumlah tidak boleh melebihi Qty DO.']);
            }
            $seen[$id][$item] = true;
            $lines[] = ['delivery_head_id' => $id, 'barang_id' => $item, 'qty' => $row['qty']];
        }
        if (count($seen) !== count($ids) || count($lines) !== $limits->sum(fn ($items) => $items->count())) {
            throw ValidationException::withMessages(['details' => 'Rincian barang harus lengkap untuk setiap DO yang dipilih.']);
        }
        return $lines;
    }

    public function destroy(WarehouseLoad $load_barang_gudang): RedirectResponse
    {
        try {
            DB::transaction(function () use ($load_barang_gudang): void {
                $load_barang_gudang = WarehouseLoad::query()->lockForUpdate()->findOrFail($load_barang_gudang->id);
                \App\Support\SalesOrderFulfillment::ensureLoadUnreceived($load_barang_gudang->id);
                TransactionEditLock::ensureDeletable($load_barang_gudang->status);
                StockMutationSync::clearTransaction('warehouse_load', (int) $load_barang_gudang->id);
                $load_barang_gudang->delete();
            });

            return redirect()->route('warehouse-loads.index')->with('success', 'Load Barang Gudang berhasil dihapus.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception) {
            throw $exception;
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
            foreach ($validated['ids'] as $id) {
                \App\Support\SalesOrderFulfillment::ensureLoadUnreceived((int) $id);
            }

            $deliveryIds = [];
            foreach (WarehouseLoad::with(['deliveries', 'delivery'])->whereKey($validated['ids'])->get() as $load) {
                $ids = $load->sourceDeliveries()->pluck('id')->all();
                if ($validated['status'] !== 'cancelled') {
                    BranchData::table('delivery_head')->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
                    $this->ensureAvailable($ids, $load);
                    if (array_intersect($ids, $deliveryIds)) {
                        throw ValidationException::withMessages(['ids' => 'DO yang sama terdapat di beberapa muatan.']);
                    }
                }
                $deliveryIds = array_merge($deliveryIds, $ids);
            }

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
    protected function formOptions(?WarehouseLoad $load = null): array
    {
        $current = $load?->sourceDeliveries()->pluck('id')->all() ?? [];
        $occupied = WarehouseLoad::query()->where('status', '!=', 'cancelled')->when($load, fn ($q) => $q->whereKeyNot($load->id));
        $deliveries = BranchData::table('delivery_head')
            ->leftJoin('sales_order_head', 'sales_order_head.id', '=', 'delivery_head.sales_order_head_id')
            ->leftJoin('salesman', fn ($join) => $join->on('salesman.id', '=', 'sales_order_head.salesman_id')
                ->on('salesman.cabang_id', '=', 'delivery_head.cabang_id'))
            ->leftJoin('customer', 'customer.id', '=', 'sales_order_head.customer_id')
            ->where(fn ($q) => $q->where('delivery_head.status', 'delivered')->orWhereIn('delivery_head.id', $current))
            ->whereNotIn('delivery_head.id', (clone $occupied)->whereNotNull('delivery_head_id')->select('delivery_head_id'))
            ->whereNotIn('delivery_head.id', DB::table('load_barang_do')->whereIn('load_barang_head_id', $occupied->select('id'))->select('delivery_head_id'))
            ->whereNull('delivery_head.deleted_at')
            ->select(
                'delivery_head.id',
                'delivery_head.doc_no',
                'delivery_head.status',
                'sales_order_head.doc_no as sales_order_doc_no',
                'salesman.nama as salesman_name',
                'customer.nama as customer_name'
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

        $deliveries = $deliveries->map(function ($delivery) use ($deliveryDetailsMap) {
            $delivery->details_payload = array_values($deliveryDetailsMap[(int) $delivery->id] ?? []);

            return $delivery;
        });

        return [
            'deliveries' => $deliveries,
            'warehouses' => Warehouse::query()
                ->where('kode', 'like', 'GDG-LD%')
                ->orderBy('kode')
                ->get(['id', 'nama']),
            'cars' => BranchData::table('mobil')
                ->leftJoin('users', fn ($join) => $join->on('users.id', '=', 'mobil.driver_user_id')
                    ->on('users.cabang_id', '=', 'mobil.cabang_id')
                    ->whereIn('users.role_id', DB::table('roles')->select('id')->whereRaw('LOWER(name) = ?', ['driver'])))
                ->whereNull('mobil.deleted_at')
                ->orderBy('mobil.plat_nomor')
                ->get(['mobil.id', 'mobil.plat_nomor', 'mobil.nama', 'users.name as driver_name']),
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
