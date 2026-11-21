@php
    $editing = isset($warehouse);
    $selectedBranches = array_map('strval', array_filter((array) old('cabang_ids', old('branch_selection') ? [] : $branchIds), 'is_scalar'));
@endphp

<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <div>
        <x-label for="kode" value="Kode Gudang" />
        <x-input id="kode" name="kode" type="text" class="mt-1 block w-full" :value="old('kode', $warehouse->kode ?? '')" required />
        <x-input-error for="kode" class="mt-2" />
    </div>

    <div>
        <x-label for="nama" value="Nama Gudang" />
        <x-input id="nama" name="nama" type="text" class="mt-1 block w-full" :value="old('nama', $warehouse->nama ?? '')" required />
        <x-input-error for="nama" class="mt-2" />
    </div>

    <div class="md:col-span-2">
        <x-label for="warehouse-branches" value="Cabang" />
        @if ($assignBranches)
            <input type="hidden" name="branch_selection" value="1">
            <select id="warehouse-branches" name="{{ $multipleBranches ? 'cabang_ids[]' : 'cabang_id' }}"
                @if ($multipleBranches) multiple @endif data-placeholder="Cari cabang" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @unless ($multipleBranches)
                    <option value="">Pilih cabang (opsional)</option>
                @endunless
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected(in_array((string) $branch->id, $selectedBranches, true))>
                        {{ $branch->nama }} ({{ $branch->kode }})
                    </option>
                @endforeach
            </select>
            @if ($multipleBranches)
                <p class="mt-1 text-sm text-gray-500">Pilih satu atau beberapa cabang yang memakai gudang ini.</p>
            @endif
        @else
            <x-input id="warehouse-branches" type="text" class="mt-1 block w-full bg-gray-50" :value="$branchName" readonly />
        @endif
        @if ($sharedWarehouse)
            <p class="mt-1 text-sm text-gray-500">Perubahan kode, nama, atau status berlaku untuk semua cabang yang memakai gudang ini.</p>
        @endif
    </div>

    @if ($editing)
        <div class="md:col-span-2">
            <x-label for="status" value="Status" />
            <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                @foreach (['active' => 'Aktif', 'inactive' => 'Non-Aktif'] as $statusValue => $statusLabel)
                    <option value="{{ $statusValue }}" @selected(old('status', $warehouse->status ?? 'inactive') === $statusValue)>{{ $statusLabel }}</option>
                @endforeach
            </select>
            <x-input-error for="status" class="mt-2" />
        </div>
    @else
        <input type="hidden" name="status" value="inactive">
        <div class="md:col-span-2">
            <x-label value="Status" />
            <x-input type="text" class="mt-1 block w-full bg-gray-50" value="Non-Aktif" readonly />
        </div>
    @endif
</div>
