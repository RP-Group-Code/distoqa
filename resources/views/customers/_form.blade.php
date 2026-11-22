@php
    $editing = isset($customer);
@endphp

<div class="grid grid-cols-1 gap-4 md:grid-cols-3">
    <div>
        <x-label for="kode" value="Kode Customer" />
        <x-input id="kode" name="kode" type="text" class="mt-1 block w-full" :value="old('kode', $customer->kode ?? '')" required />
        <x-input-error for="kode" class="mt-2" />
    </div>

    <div>
        <x-label for="nama" value="Nama Customer" />
        <x-input id="nama" name="nama" type="text" class="mt-1 block w-full" :value="old('nama', $customer->nama ?? '')" required />
        <x-input-error for="nama" class="mt-2" />
    </div>

    <div>
        <x-label for="group_customer_id" value="Group Customer" />
        <select id="group_customer_id" name="group_customer_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
            <option value="">Pilih group customer</option>
            @foreach ($groupCustomers as $groupCustomer)
                <option value="{{ $groupCustomer->id }}" @selected((string) old('group_customer_id', $customer->group_customer_id ?? '') === (string) $groupCustomer->id)>
                    {{ $groupCustomer->nama }}{{ $groupCustomer->kode ? ' ('.$groupCustomer->kode.')' : '' }}
                </option>
            @endforeach
        </select>
        <x-input-error for="group_customer_id" class="mt-2" />
    </div>

    @unless (request()->routeIs('mobile.*'))
    <div>
        <x-label for="salesman_id" value="PIC Salesman" />
        <select id="salesman_id" name="salesman_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">Pilih salesman</option>
            @foreach ($salesmen as $salesman)
                <option value="{{ $salesman->id }}" @selected((string) old('salesman_id', $customer->salesman_id ?? '') === (string) $salesman->id)>
                    {{ $salesman->nama }}{{ $salesman->kode ? ' ('.$salesman->kode.')' : '' }}
                </option>
            @endforeach
        </select>
        <x-input-error for="salesman_id" class="mt-2" />
    </div>
    @endunless

    <div>
        <x-label for="owner_name" value="Nama Owner" />
        <x-input id="owner_name" name="owner_name" type="text" class="mt-1 block w-full" :value="old('owner_name', $customer->owner_name ?? '')" />
        <x-input-error for="owner_name" class="mt-2" />
    </div>

    <div>
        <x-label for="nik" value="NIK" />
        <x-input id="nik" name="nik" type="text" class="mt-1 block w-full" :value="old('nik', $customer->nik ?? '')" />
        <x-input-error for="nik" class="mt-2" />
    </div>

    <div>
        <x-label for="npwp" value="NPWP" />
        <x-input id="npwp" name="npwp" type="text" class="mt-1 block w-full" :value="old('npwp', $customer->npwp ?? '')" />
        <x-input-error for="npwp" class="mt-2" />
    </div>

    <div>
        <x-label for="kontak" value="Kontak" />
        <x-input id="kontak" name="kontak" type="text" class="mt-1 block w-full" :value="old('kontak', $customer->kontak ?? '')" />
        <x-input-error for="kontak" class="mt-2" />
    </div>

    <div>
        <x-label for="email" value="Email" />
        <x-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $customer->email ?? '')" />
        <x-input-error for="email" class="mt-2" />
    </div>

    @if ($editing)
        <div>
            <x-label for="status" value="Status" />
            <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                @foreach (['active' => 'Aktif', 'inactive' => 'Non-Aktif'] as $statusValue => $statusLabel)
                    <option value="{{ $statusValue }}" @selected(old('status', $customer->status ?? 'inactive') === $statusValue)>{{ $statusLabel }}</option>
                @endforeach
            </select>
            <x-input-error for="status" class="mt-2" />
        </div>
    @else
        <input type="hidden" name="status" value="inactive">
        <div>
            <x-label value="Status" />
            <x-input type="text" class="mt-1 block w-full bg-gray-50" value="Non-Aktif" readonly />
        </div>
    @endif

    <div class="md:col-span-3">
        <x-label for="alamat" value="Alamat" />
        <textarea id="alamat" name="alamat" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('alamat', $customer->alamat ?? '') }}</textarea>
        <x-input-error for="alamat" class="mt-2" />
    </div>

    <div>
        <x-label for="foto_ktp" value="Foto KTP (Opsional)" />
        <input id="foto_ktp" name="foto_ktp" type="file" accept="image/*" class="mt-1 block w-full text-sm text-gray-700" />
        @if (! empty($customer->foto_ktp))
            <p class="mt-1 text-xs text-gray-500">{{ $customer->foto_ktp }}</p>
        @endif
        <x-input-error for="foto_ktp" class="mt-2" />
    </div>

    <div>
        <x-label for="foto_tempat" value="Foto Tempat (Opsional)" />
        <input id="foto_tempat" name="foto_tempat" type="file" accept="image/*" class="mt-1 block w-full text-sm text-gray-700" />
        @if (! empty($customer->foto_tempat))
            <p class="mt-1 text-xs text-gray-500">{{ $customer->foto_tempat }}</p>
        @endif
        <x-input-error for="foto_tempat" class="mt-2" />
    </div>
</div>
