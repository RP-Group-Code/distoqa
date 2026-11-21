<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Warehouse;
use App\Policies\WarehousePolicy;
use App\Support\BranchData;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WarehouseController extends Controller
{
    public function __construct(private readonly WarehousePolicy $access) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Warehouse::class);
        $user = $request->user();
        $viewAll = $this->access->viewAll($user);
        $branchId = $viewAll ? null : $this->access->branchId($user);
        $query = Warehouse::with(['branches', 'primaryBranch'])->orderByDesc('id');
        $warehouses = $viewAll ? $query->get() : ($branchId === null ? collect() : $query->forBranch($branchId)->get());

        return view('warehouses.index', compact('warehouses', 'viewAll', 'branchId'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Warehouse::class);

        return view('warehouses.create', $this->formData($request));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Warehouse::class);
        $assignBranches = $this->access->assignBranches($request->user());
        $validated = $this->validateWarehouse($request, $assignBranches);
        $branchIds = $assignBranches ? ($validated['cabang_ids'] ?? []) : [$this->access->branchId($request->user())];
        if (BranchData::id() !== null) {
            $branchIds = array_unique([BranchData::id(), ...$branchIds]);
        }
        $validated['status'] = 'inactive';
        unset($validated['cabang_ids']);

        DB::transaction(function () use ($validated, $branchIds) {
            $warehouse = new Warehouse($validated);
            $this->saveBranches($warehouse, $branchIds);
        });

        return redirect()->route('warehouses.index')->with('success', 'Gudang berhasil ditambahkan.');
    }

    public function edit(Request $request, Warehouse $warehouse): View
    {
        Gate::authorize('update', $warehouse);

        return view('warehouses.edit', $this->formData($request, $warehouse) + compact('warehouse'));
    }

    public function update(Request $request, Warehouse $warehouse): RedirectResponse
    {
        DB::transaction(function () use ($request, $warehouse) {
            $warehouse = Warehouse::query()->lockForUpdate()->findOrFail($warehouse->id);
            Gate::authorize('update', $warehouse);
            $assignBranches = $this->access->assignBranches($request->user(), $warehouse);
            $validated = $this->validateWarehouse($request, $assignBranches, $warehouse);
            $changeBranches = $assignBranches && ($request->boolean('branch_selection') || array_key_exists('cabang_ids', $validated));
            $branchIds = $validated['cabang_ids'] ?? [];
            unset($validated['cabang_ids']);
            $warehouse->fill($validated);

            if ($changeBranches) {
                if (BranchData::id() !== null) {
                    $branchIds = array_unique([BranchData::id(), ...$branchIds]);
                }
                $this->saveBranches($warehouse, $branchIds);
            } else {
                $warehouse->save();
            }
        });

        return redirect()->route('warehouses.index')->with('success', 'Gudang berhasil diubah.');
    }

    public function destroy(Request $request, Warehouse $warehouse): RedirectResponse
    {
        Gate::authorize('delete', $warehouse);

        try {
            $message = DB::transaction(function () use ($request, $warehouse) {
                $warehouse = Warehouse::query()->lockForUpdate()->findOrFail($warehouse->id);
                Gate::authorize('delete', $warehouse);
                $user = $request->user();
                $branches = $warehouse->assignedBranches();
                if (! $this->access->viewAll($user) && $branches->count() > 1) {
                    $remaining = $branches->where('id', '!=', $this->access->branchId($user))->modelKeys();
                    $this->saveBranches($warehouse, $remaining);

                    return 'Gudang berhasil dilepas dari cabang Anda.';
                }

                $warehouse->delete();

                return 'Gudang berhasil dihapus.';
            });

            return redirect()->route('warehouses.index')->with('success', $message);
        } catch (QueryException $exception) {
            report($exception);

            return redirect()->route('warehouses.index')->with('error', 'Gudang tidak bisa dihapus karena masih dipakai data lain.');
        }
    }

    public function toggleStatus(Warehouse $warehouse): RedirectResponse
    {
        DB::transaction(function () use ($warehouse) {
            $warehouse = Warehouse::query()->lockForUpdate()->findOrFail($warehouse->id);
            Gate::authorize('update', $warehouse);
            $warehouse->update(['status' => $warehouse->status === 'active' ? 'inactive' : 'active']);
        });

        return redirect()->route('warehouses.index')->with('success', 'Status gudang berhasil diubah.');
    }

    private function formData(Request $request, ?Warehouse $warehouse = null): array
    {
        $user = $request->user();
        $viewAll = $this->access->viewAll($user);
        $assignBranches = $this->access->assignBranches($user, $warehouse);
        $multipleBranches = $user->isPowerAdmin();
        $currentBranches = $warehouse?->assignedBranches() ?? collect();
        $sharedWarehouse = $currentBranches->count() > 1;
        $branchIds = $currentBranches->pluck('id')->all();
        $branches = $assignBranches ? Branch::withTrashed()->where(fn ($query) => $query
            ->whereNull('deleted_at')->orWhereIn('id', $branchIds))->orderBy('nama')->get(['id', 'kode', 'nama']) : collect();
        $branchName = $viewAll ? $currentBranches->pluck('nama')->implode(', ')
            : Branch::query()->whereKey($this->access->branchId($user))->value('nama');

        return compact('assignBranches', 'multipleBranches', 'sharedWarehouse', 'branchIds', 'branches', 'branchName');
    }

    private function validateWarehouse(Request $request, bool $assignBranches, ?Warehouse $warehouse = null): array
    {
        $rules = [
            'kode' => ['required', 'string', 'max:100', Rule::unique('gudang', 'kode')->ignore($warehouse?->id)],
            'nama' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];

        if (! $assignBranches) {
            return $request->validate($rules + ['cabang_ids' => ['prohibited'], 'cabang_id' => ['prohibited']]);
        }

        if (! $request->has('cabang_ids') && $request->exists('cabang_id')) {
            $branch = $request->input('cabang_id');
            $request->merge(['cabang_ids' => $branch === null ? [] : [$branch]]);
        }

        $current = $warehouse?->assignedBranches()->modelKeys() ?? [];

        return $request->validate($rules + [
            'cabang_ids' => ['nullable', 'array', ...($request->user()->isPowerAdmin() ? [] : ['max:1'])],
            'cabang_ids.*' => ['bail', 'required', 'integer', 'distinct', function ($attribute, $value, $fail) use ($current) {
                if (! Branch::withTrashed()->whereKey($value)->where(fn ($query) => $query
                    ->whereNull('deleted_at')->orWhereIn('id', $current))->exists()) {
                    $fail('Cabang yang dipilih tidak tersedia.');
                }
            }],
        ]);
    }

    private function saveBranches(Warehouse $warehouse, array $branchIds): void
    {
        $branchIds = array_values(array_map('intval', $branchIds));
        $primary = (int) $warehouse->cabang_id;
        $warehouse->cabang_id = in_array($primary, $branchIds, true) ? $primary : ($branchIds[0] ?? null);
        $warehouse->save();
        $warehouse->branches()->sync($branchIds);
    }
}
