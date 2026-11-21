<x-app-layout title="Manage User">
    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 class="text-xl font-semibold text-gray-900">Manage User</h1>
                        <p class="text-sm text-gray-500">Managed Human Capital · Akun user, cabang asal, dan role aplikasi.</p>
                    </div>
                    <a href="{{ route('human-capital.users.create') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-center text-sm font-medium text-white hover:bg-indigo-700">Tambah User</a>
                </div>
                @include('human-capital._feedback')
                <form method="GET" class="mb-4 flex flex-wrap gap-2">
                    <label for="cabang_id" class="sr-only">Filter cabang asal</label>
                    <select id="cabang_id" name="cabang_id" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:w-72">
                        <option value="">Semua cabang</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) $selectedBranch === (string) $branch->id)>{{ $branch->kode }} — {{ $branch->nama }}</option>
                        @endforeach
                    </select>
                    <label for="q" class="sr-only">Cari user</label>
                    <x-input id="q" name="q" type="search" :value="$search" maxlength="100" placeholder="Nama, username, atau email" class="w-full sm:w-80" />
                    <x-button>Cari</x-button>
                    <a href="{{ route('human-capital.users.index') }}" class="self-center text-sm text-indigo-600">Reset</a>
                </form>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                        <thead class="bg-gray-50 text-gray-500"><tr>
                            <th class="px-4 py-3">User</th><th class="px-4 py-3">Email</th><th class="px-4 py-3">Cabang Asal</th><th class="px-4 py-3">Role</th><th class="px-4 py-3">Teams</th><th class="px-4 py-3">Aksi</th>
                        </tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($users as $user)
                                <tr>
                                    <td class="px-4 py-3"><div class="font-medium text-gray-900">{{ $user->name }}</div><div class="text-gray-500">{{ $user->username }}</div></td>
                                    <td class="px-4 py-3">{{ $user->email }}</td>
                                    <td class="px-4 py-3">{{ $user->officeBranch?->nama ?? 'Belum ditetapkan' }}</td>
                                    <td class="px-4 py-3">{{ $user->appRole?->name ?? 'Belum memiliki role' }}</td>
                                    <td class="px-4 py-3">{{ $user->ownedTeams->merge($user->teams)->pluck('name')->implode(', ') ?: '—' }}</td>
                                    <td class="px-4 py-3"><a href="{{ route('human-capital.users.edit', $user) }}" class="font-medium text-indigo-600">Edit</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">User tidak ditemukan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $users->links() }}</div>
            </div>
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div><h2 class="text-lg font-semibold text-gray-900">Teams Group</h2><p class="text-sm text-gray-500">Kelola anggota grup untuk kolaborasi.</p></div>
                </div>
                @error('team', 'deleteTeam')
                    <p role="alert" class="mb-4 text-sm text-rose-700">{{ $message }}</p>
                @enderror
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                        <thead class="bg-gray-50 text-gray-500"><tr><th class="px-4 py-3">Team</th><th class="px-4 py-3">Pemilik</th><th class="px-4 py-3">Anggota termasuk pemilik</th><th class="px-4 py-3">Aksi</th></tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($teams as $team)
                                <tr>
                                    <td class="px-4 py-3">{{ $team->name }} @if ($team->personal_team)<span class="text-xs text-gray-500">(Personal)</span>@endif</td>
                                    <td class="px-4 py-3">{{ $team->owner?->name ?? '—' }}</td>
                                    <td class="px-4 py-3">{{ $team->users_count + ($team->owner ? 1 : 0) }}</td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-3">
                                            @can('view', $team)
                                                <a href="{{ route('teams.show', $team) }}" class="font-medium text-indigo-600">Kelola Team</a>
                                            @endcan
                                            @if (!$team->personal_team && auth()->user()->can('delete', $team))
                                                <form method="POST" action="{{ route('human-capital.teams.destroy', $team) }}"
                                                    data-confirm-title="Hapus grup {{ $team->name }}?"
                                                    data-confirm-message="Grup dan keanggotaannya akan dihapus permanen. Akun anggota tetap tersedia."
                                                    data-confirm-label="Hapus Grup">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="font-medium text-rose-700 hover:text-rose-900">Hapus Grup</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500">Belum ada Teams.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $teams->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
