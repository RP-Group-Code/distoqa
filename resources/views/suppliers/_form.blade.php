@php
    $editing = isset($supplier);
@endphp

<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <div>
        <x-label for="kode" value="Kode Supplier" />
        <x-input id="kode" name="kode" type="text" class="mt-1 block w-full" :value="old('kode', $supplier->kode ?? '')" required />
        <x-input-error for="kode" class="mt-2" />
    </div>

    <div>
        <x-label for="nama" value="Nama Supplier" />
        <x-input id="nama" name="nama" type="text" class="mt-1 block w-full" :value="old('nama', $supplier->nama ?? '')" required />
        <x-input-error for="nama" class="mt-2" />
    </div>

    @if ($editing)
        <div class="md:col-span-2">
            <x-label for="status" value="Status" />
            <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                @foreach (['active' => 'Aktif', 'inactive' => 'Non-Aktif'] as $statusValue => $statusLabel)
                    <option value="{{ $statusValue }}" @selected(old('status', $supplier->status ?? 'inactive') === $statusValue)>{{ $statusLabel }}</option>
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
