<x-app-layout :title="$managedUser->exists ? 'Edit User' : 'Tambah User'">
    <div class="py-8">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center justify-between gap-3">
                    <h1 class="text-xl font-semibold text-gray-900">{{ $managedUser->exists ? 'Edit User' : 'Tambah User' }}</h1>
                    <a href="{{ route('human-capital.users.index') }}" class="text-sm text-indigo-600">Kembali</a>
                </div>
                @include('human-capital._feedback')
                <form method="POST" action="{{ $managedUser->exists ? route('human-capital.users.update', $managedUser) : route('human-capital.users.store') }}">
                    @csrf
                    @if ($managedUser->exists) @method('PUT') @endif
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @foreach (['name' => 'Nama', 'username' => 'Username', 'email' => 'Email'] as $field => $label)
                            <div>
                                <x-label :for="$field" :value="$label.' *'" />
                                <x-input :id="$field" :name="$field" :type="$field === 'email' ? 'email' : 'text'" :value="old($field, $managedUser->$field)" :maxlength="$field === 'username' ? 50 : 255" required class="mt-1 block w-full" />
                            </div>
                        @endforeach
                        <div>
                            <x-label for="role_id" value="Role Aplikasi *" />
                            @if ($managedUser->is(auth()->user()))
                                <input type="hidden" name="role_id" value="{{ $managedUser->role_id }}">
                                <p class="mt-2 text-sm text-gray-700">{{ $managedUser->appRole?->name }} (role akun sendiri tidak dapat diubah)</p>
                            @else
                                <select id="role_id" name="role_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">Pilih role</option>
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->id }}" @selected((string) old('role_id', $managedUser->role_id) === (string) $role->id)>{{ $role->name }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                        <div>
                            <x-label for="password" :value="$managedUser->exists ? 'Password Baru (opsional)' : 'Password *'" />
                            <input id="password" name="password" type="password" autocomplete="new-password" @required(!$managedUser->exists) class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @if ($managedUser->exists)<p class="mt-1 text-xs text-gray-500">Kosongkan untuk mempertahankan password.</p>@endif
                        </div>
                        <div>
                            <x-label for="password_confirmation" value="Konfirmasi Password" />
                            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" @required(!$managedUser->exists) class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                    </div>
                    <div class="mt-6 flex justify-end"><x-button>Simpan User</x-button></div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
