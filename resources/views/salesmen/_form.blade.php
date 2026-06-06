<div class="grid grid-cols-1 gap-4 md:grid-cols-3">
    <div>
        <x-label for="kode" value="Kode Salesman" />
        <x-input id="kode" name="kode" type="text" class="mt-1 block w-full" :value="old('kode', $salesman->kode ?? '')" required />
        <x-input-error for="kode" class="mt-2" />
    </div>

    <div>
        <x-label for="nama" value="Nama Salesman" />
        <x-input id="nama" name="nama" type="text" class="mt-1 block w-full" :value="old('nama', $salesman->nama ?? '')" required />
        <x-input-error for="nama" class="mt-2" />
    </div>

    <div>
        <x-label for="user_id" value="User Login" />
        <select id="user_id" name="user_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">Tanpa user login</option>
            @foreach ($users as $user)
                <option value="{{ $user->id }}" @selected((string) old('user_id', $salesman->user_id ?? '') === (string) $user->id)>
                    {{ $user->name }}{{ $user->username ? ' ('.$user->username.')' : '' }}
                </option>
            @endforeach
        </select>
        <x-input-error for="user_id" class="mt-2" />
    </div>

    <div>
        <x-label for="nik" value="NIK" />
        <x-input id="nik" name="nik" type="text" class="mt-1 block w-full" :value="old('nik', $salesman->nik ?? '')" />
        <x-input-error for="nik" class="mt-2" />
    </div>

    <div>
        <x-label for="npwp" value="NPWP" />
        <x-input id="npwp" name="npwp" type="text" class="mt-1 block w-full" :value="old('npwp', $salesman->npwp ?? '')" />
        <x-input-error for="npwp" class="mt-2" />
    </div>

    <div>
        <x-label for="jenis_kelamin" value="Jenis Kelamin" />
        <select id="jenis_kelamin" name="jenis_kelamin" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">Pilih jenis kelamin</option>
            <option value="male" @selected(old('jenis_kelamin', $salesman->jenis_kelamin ?? '') === 'male')>Laki-laki</option>
            <option value="female" @selected(old('jenis_kelamin', $salesman->jenis_kelamin ?? '') === 'female')>Perempuan</option>
        </select>
        <x-input-error for="jenis_kelamin" class="mt-2" />
    </div>

    <div>
        <x-label for="tempat_lahir" value="Tempat Lahir" />
        <x-input id="tempat_lahir" name="tempat_lahir" type="text" class="mt-1 block w-full" :value="old('tempat_lahir', $salesman->tempat_lahir ?? '')" />
        <x-input-error for="tempat_lahir" class="mt-2" />
    </div>

    <div>
        <x-label for="tanggal_lahir" value="Tanggal Lahir" />
        <x-input id="tanggal_lahir" name="tanggal_lahir" type="date" class="mt-1 block w-full" :value="old('tanggal_lahir', optional($salesman->tanggal_lahir ?? null)->format('Y-m-d'))" />
        <x-input-error for="tanggal_lahir" class="mt-2" />
    </div>

    <div>
        <x-label for="kontak" value="Kontak" />
        <x-input id="kontak" name="kontak" type="text" class="mt-1 block w-full" :value="old('kontak', $salesman->kontak ?? '')" />
        <x-input-error for="kontak" class="mt-2" />
    </div>

    <div>
        <x-label for="email" value="Email" />
        <x-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $salesman->email ?? '')" />
        <x-input-error for="email" class="mt-2" />
    </div>

    <div>
        <x-label for="area" value="Area" />
        <x-input id="area" name="area" type="text" class="mt-1 block w-full" :value="old('area', $salesman->area ?? '')" />
        <x-input-error for="area" class="mt-2" />
    </div>

    <div>
        <x-label for="status" value="Status" />
        <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
            <option value="active" @selected(old('status', $salesman->status ?? 'active') === 'active')>Active</option>
            <option value="inactive" @selected(old('status', $salesman->status ?? 'active') === 'inactive')>Inactive</option>
        </select>
        <x-input-error for="status" class="mt-2" />
    </div>

    <div class="md:col-span-3">
        <x-label for="alamat" value="Alamat" />
        <textarea id="alamat" name="alamat" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('alamat', $salesman->alamat ?? '') }}</textarea>
        <x-input-error for="alamat" class="mt-2" />
    </div>

    <div>
        <x-label for="foto_ktp" value="Foto KTP (Opsional)" />
        <input id="foto_ktp" name="foto_ktp" type="file" accept="image/*" class="mt-1 block w-full text-sm text-gray-700" />
        @if (! empty($salesman->foto_ktp))
            <p class="mt-1 text-xs text-gray-500">{{ $salesman->foto_ktp }}</p>
        @endif
        <x-input-error for="foto_ktp" class="mt-2" />
    </div>

    <div>
        <x-label for="foto_profile" value="Foto Profile (Opsional)" />
        <input id="foto_profile" name="foto_profile" type="file" accept="image/*" class="mt-1 block w-full text-sm text-gray-700" />
        @if (! empty($salesman->foto_profile))
            <p class="mt-1 text-xs text-gray-500">{{ $salesman->foto_profile }}</p>
        @endif
        <x-input-error for="foto_profile" class="mt-2" />
    </div>
</div>
