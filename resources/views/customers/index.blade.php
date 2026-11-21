<x-app-layout title="Customer">
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
<<<<<<< HEAD
                        <h1 class="text-xl font-semibold text-gray-900">Customer</h1>
                        <p class="text-sm text-gray-500">Master data group customer customer</p>
=======
                        <h1 class="text-xl font-semibold text-gray-900">Customers   </h1>
                        <p class="text-sm text-gray-500">Master data customer per group customer</p>
>>>>>>> main
                    </div>

                    <a href="{{ route('customers.create') }}" class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">Tambah Customer</a>
                </div>

                @if (session('success'))
                    <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-700">{{ session('success') }}</div>
                @endif

                @if (session('error'))
                    <div class="mb-4 rounded-md border border-rose-200 bg-rose-50 px-4 py-2 text-sm text-rose-700">{{ session('error') }}</div>
                @endif

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Kode</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Nama</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Group Customer</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Owner</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Kontak</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">PIC</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Action</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Toggle Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($customers as $customer)
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $customer->kode }}</td>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $customer->nama }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $customer->groupCustomer?->nama ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $customer->owner_name ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $customer->kontak ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $customer->salesman?->nama ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $customer->status === 'active' ? 'Aktif' : 'Non-Aktif' }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('customers.edit', $customer) }}" class="inline-flex items-center rounded-md border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-700 transition hover:bg-indigo-100">Edit</a>

                                            <form method="POST" action="{{ route('customers.destroy', $customer) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex items-center rounded-md border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 transition hover:bg-rose-100">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-right">
                                        <form method="POST" action="{{ route('customers.toggle-status', $customer) }}">
                                            @csrf
                                            <button type="submit" class="relative inline-flex h-6 w-11 items-center rounded-full transition {{ $customer->status === 'active' ? 'bg-emerald-500' : 'bg-rose-500' }}" aria-label="Ubah status customer {{ $customer->nama }}">
                                                <span class="inline-block h-4 w-4 rounded-full bg-white transition {{ $customer->status === 'active' ? 'translate-x-6' : 'translate-x-1' }}"></span>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-4 py-6 text-center text-sm text-gray-500">Belum ada data customer.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
