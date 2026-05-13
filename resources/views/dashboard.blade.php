<x-app-layout>
    <div class="py-8">
        <div class="mx-auto px-4 sm:px-6 lg:px-8">
            <section class="space-y-6">
                <div class="bg-white shadow-sm rounded-xl border border-gray-100 p-6">
                    <h1 class="text-xl font-semibold text-gray-900">Overview</h1>
                    <p class="mt-2 text-sm text-gray-600">
                        Selamat datang kembali, {{ Auth::user()->name }}. Ini area utama untuk memantau aktivitas aplikasi kamu.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    <div class="bg-white rounded-xl border border-gray-100 p-5 shadow-sm">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Total Transaksi</p>
                        <p class="mt-3 text-2xl font-semibold text-gray-900">128</p>
                        <p class="mt-2 text-sm text-emerald-600">+12% dari minggu lalu</p>
                    </div>

                    <div class="bg-white rounded-xl border border-gray-100 p-5 shadow-sm">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Order Pending</p>
                        <p class="mt-3 text-2xl font-semibold text-gray-900">23</p>
                        <p class="mt-2 text-sm text-amber-600">Perlu ditindaklanjuti hari ini</p>
                    </div>

                    <div class="bg-white rounded-xl border border-gray-100 p-5 shadow-sm">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Retur Barang</p>
                        <p class="mt-3 text-2xl font-semibold text-gray-900">5</p>
                        <p class="mt-2 text-sm text-gray-500">Status stabil minggu ini</p>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-gray-100 shadow-sm">
                    <div class="px-6 py-4 border-b border-gray-100">
                        <h2 class="text-base font-semibold text-gray-900">Aktivitas Terbaru</h2>
                    </div>

                    <div class="divide-y divide-gray-100">
                        <div class="px-6 py-4">
                            <p class="text-sm font-medium text-gray-800">PO-2026-105 berhasil diproses</p>
                            <p class="mt-1 text-xs text-gray-500">5 menit yang lalu</p>
                        </div>
                        <div class="px-6 py-4">
                            <p class="text-sm font-medium text-gray-800">Invoice SI-2026-044 menunggu pembayaran</p>
                            <p class="mt-1 text-xs text-gray-500">20 menit yang lalu</p>
                        </div>
                        <div class="px-6 py-4">
                            <p class="text-sm font-medium text-gray-800">Stok item “Botol 600ml” melewati batas minimum</p>
                            <p class="mt-1 text-xs text-gray-500">1 jam yang lalu</p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
