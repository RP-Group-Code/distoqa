<x-app-layout :title="$managedUser->exists ? 'Edit User' : 'Tambah User'">
    <div class="py-8">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center justify-between gap-3">
                    <h1 class="text-xl font-semibold text-gray-900">{{ $managedUser->exists ? 'Edit User' : 'Tambah User' }}</h1>
                    <a href="{{ route('human-capital.users.index') }}" class="text-sm text-indigo-600">Kembali</a>
                </div>
                @include('human-capital._feedback')
                <form method="POST"
                    action="{{ $managedUser->exists ? route('human-capital.users.update', $managedUser) : route('human-capital.users.store') }}"
                    @unless ($managedUser->exists)
                        x-data="{
                            employeeId: @js(old('pegawai_id', '')),
                            roleId: @js(old('role_id', '')),
                            manualName: @js(old('name', '')),
                            manualUsername: @js(old('username', '')),
                            employees: @js($employees),
                            roleNames: @js($roles->pluck('name', 'id')),
                            previews: @js($usernamePreviews),
                            get employee() {
                                return this.employees.find(employee => String(employee.id) === String(this.employeeId)) ?? null;
                            },
                            get employeeUsername() {
                                return this.previews[this.employee?.cabang_id]?.[this.roleNames[this.roleId]] ?? '';
                            },
                        }"
                    @endunless
                    data-confirm-title="{{ $managedUser->exists ? 'Simpan perubahan user?' : 'Buat akun user?' }}"
                    data-confirm-message="{{ $managedUser->exists ? 'Perubahan data akun ini akan disimpan.' : 'Akun baru akan dibuat dengan role yang dipilih.' }}"
                    data-confirm-label="{{ $managedUser->exists ? 'Simpan Perubahan' : 'Buat User' }}">
                    @csrf
                    @if ($managedUser->exists) @method('PUT') @endif
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @unless ($managedUser->exists)
                            <div class="sm:col-span-2">
                                <x-label for="pegawai_id" value="Data Pegawai" />
                                <select id="pegawai_id" name="pegawai_id" x-model="employeeId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">Buat akun tanpa data pegawai</option>
                                    @php($branchNames = $branches->pluck('nama', 'id'))
                                    @foreach ($employees as $employee)
                                        <option value="{{ $employee->id }}" @selected(in_array(old('pegawai_id'), [$employee->id, (string) $employee->id], true))>{{ $employee->nama }} — {{ $employee->nip }} — {{ $employee->jobPosition?->nama ?? 'Jabatan belum diisi' }} — {{ $branchNames[$employee->cabang_id] }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-gray-500">Pilih pegawai aktif tanpa akun untuk membuat username otomatis.</p>
                            </div>
                        @endunless
                        <div>
                            <x-label for="role_id" value="Role Aplikasi *" />
                            @if ($managedUser->is(auth()->user()))
                                <input type="hidden" name="role_id" value="{{ $managedUser->role_id }}">
                                <p class="mt-2 text-sm text-gray-700">{{ $managedUser->appRole?->name }} (role akun sendiri tidak dapat diubah)</p>
                            @else
                                <select id="role_id" name="role_id" @unless ($managedUser->exists) x-model="roleId" @endunless required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">Pilih role</option>
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->id }}" @selected((string) old('role_id', $managedUser->role_id) === (string) $role->id)>{{ $role->name }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                        @foreach (['name' => 'Nama', 'username' => 'Username', 'email' => 'Email'] as $field => $label)
                            <div>
                                <x-label :for="$field" :value="$label.' *'" />
                                @if (!$managedUser->exists && $field === 'name')
                                    <x-input id="name" name="name" :value="old('name')" maxlength="255" required class="mt-1 block w-full"
                                        x-bind:value="employee ? employee.nama : manualName" x-bind:readonly="!!employee"
                                        x-on:input="if (!employee) manualName = $event.target.value" />
                                @elseif (!$managedUser->exists && $field === 'username')
                                    <x-input id="username" name="username" :value="old('username')" maxlength="50" required class="mt-1 block w-full"
                                        x-bind:value="employee ? employeeUsername : manualUsername" x-bind:readonly="!!employee"
                                        x-on:input="if (!employee) manualUsername = $event.target.value" />
                                    <p x-cloak x-show="employee && !roleId" class="mt-1 text-xs text-gray-500">Pilih role untuk melihat username.</p>
                                    <p x-cloak x-show="employee && roleId && !employeeUsername" class="mt-1 text-xs text-rose-700">Nomor username untuk role ini tidak tersedia.</p>
                                @else
                                    <x-input :id="$field" :name="$field" :type="$field === 'email' ? 'email' : 'text'" :value="old($field, $managedUser->$field)" :maxlength="$field === 'username' ? 50 : 255" required class="mt-1 block w-full" />
                                @endif
                            </div>
                        @endforeach
                        @php($branchRequired = !$managedUser->exists || $managedUser->cabang_id !== null)
                        <div>
                            <x-label for="cabang_id" :value="$branchRequired ? 'Cabang Asal *' : 'Cabang Asal'" />
                            @if (\App\Support\BranchData::id() !== null)
                                <x-input id="cabang_id" type="text" class="mt-1 block w-full bg-gray-50" :value="$branches->first()?->nama" readonly />
                            @else
                            <select id="cabang_id" name="cabang_id" @required($branchRequired) class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">{{ $branchRequired ? 'Pilih cabang' : 'Belum ditetapkan' }}</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected(in_array(old('cabang_id', $managedUser->cabang_id), [$branch->id, (string) $branch->id], true))>{{ $branch->kode }} - {{ $branch->nama }}{{ $branch->deleted_at ? ' (Tidak Aktif)' : '' }}</option>
                                @endforeach
                            </select>
                            @endif
                        </div>
                        <div>
                            <x-label for="password" :value="$managedUser->exists ? 'Password Baru (opsional)' : 'Password (opsional)'" />
                            <input id="password" name="password" type="password" autocomplete="new-password" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @if ($managedUser->exists)<p class="mt-1 text-xs text-gray-500">Kosongkan untuk mempertahankan password.</p>@else<p class="mt-1 text-xs text-gray-500">Kosongkan untuk memakai password awal akun.</p>@endif
                        </div>
                        <div>
                            <x-label for="password_confirmation" value="Konfirmasi Password" />
                            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                    </div>
                    <div class="mt-6 flex justify-end"><x-button>Simpan User</x-button></div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
