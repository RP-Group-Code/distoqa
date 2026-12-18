<x-app-layout title="Import Master Data">
    <style>
        .import-page { max-width: 78rem; margin: auto; padding: clamp(1rem, 3vw, 2rem); }
        .import-page header { display:flex; align-items:baseline; justify-content:space-between; gap:1rem; margin-bottom:1.25rem; }
        .import-cards { display:grid; grid-template-columns:minmax(17rem, 2fr) minmax(0, 3fr); gap:1.25rem; align-items:start; }
        .import-card { min-width:0; background:white; border:1px solid #dbe1e8; border-radius:1rem; overflow:hidden; }
        .import-section { padding:1.25rem; }
        .import-section + .import-section { border-top:1px solid #e5e7eb; }
        .import-card h2 { font-size:1.125rem; font-weight:650; margin-bottom:.35rem; }
        .import-note { color:#475569; font-size:.875rem; line-height:1.5; }
        .import-page a { color:#4338ca; font-weight:600; }
        .import-page .template-download { display:inline-flex; align-items:center; gap:.5rem; min-height:44px; padding:.6rem 1rem; border-radius:.6rem; background:#4338ca; color:white; font-size:.875rem; text-decoration:none; }
        .template-download:hover { background:#3730a3; }
        .template-download:active { background:#312e81; }
        .template-download:focus-visible { outline:3px solid #4338ca; outline-offset:3px; }
        .import-fields { width:100%; text-align:left; font-size:.875rem; border-collapse:collapse; }
        .import-fields th,.import-fields td { padding:.65rem 1rem; border-top:1px solid #e5e7eb; vertical-align:top; }
        .import-fields thead { background:#f8fafc; color:#475569; }
        .import-fields code { overflow-wrap:anywhere; }
        .import-requirement { display:block; font-size:.75rem; color:#64748b; margin-top:.15rem; }
        .import-requirement.required { color:#3730a3; font-weight:600; }
        @media screen {
            [data-theme=dark] .import-card { background:#1e293b; color:#e2e8f0; border-color:#405067; }
            [data-theme=dark] .import-card :is(.import-section, th, td) { border-color:#405067; }
            [data-theme=dark] .import-fields thead { background:#273449; color:#e2e8f0; }
            [data-theme=dark] :is(.import-note, .import-requirement) { color:#b8c5d7; }
            [data-theme=dark] .import-page header a, [data-theme=dark] .import-requirement.required { color:#a5b4fc; }
            [data-theme=dark] .import-section button { background:#4338ca; }
            [data-theme=dark] .import-section button:hover { background:#4f46e5; }
        }
        @media(max-width:850px) { .import-cards { grid-template-columns:minmax(0,1fr); } }
    </style>
    <div class="import-page">
        <header>
            <h1 class="text-xl font-semibold">Import Master Data</h1>
            <a href="{{ route('master-imports.history') }}" class="text-sm">Riwayat Import</a>
        </header>
        <x-validation-errors />
        <div class="import-cards">
            <section class="import-card">
                <div class="import-section">
                    <h2>Siapkan file impor</h2>
                    <form method="GET" action="{{ route('master-imports.index') }}" class="mt-4">
                        <x-label for="master" value="Jenis master" />
                        <select id="master" name="master" onchange="this.form.submit()" class="mt-1 block w-full rounded-md border-gray-300">
                            @foreach ($masters as $key => $label)
                                <option value="{{ $key }}" @selected($master === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <noscript><x-button>Tampilkan</x-button></noscript>
                    </form>
                    <p class="mt-4">
                        <a class="template-download" href="{{ route('master-imports.template', $master) }}" aria-label="Unduh template Excel untuk {{ $masters[$master] }}">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4"/>
                            </svg>
                            Unduh template Excel
                        </a>
                    </p>
                    <p class="import-note mt-1">Isi satu baris per data baru. Pertahankan semua judul kolom dan urutannya, termasuk kolom opsional.</p>
                </div>
                <form method="POST" enctype="multipart/form-data" action="{{ route('master-imports.preview', $master) }}" class="import-section space-y-3">
                    @csrf
                    <x-label for="file" value="Unggah file yang sudah diisi" />
                    <input id="file" type="file" name="file" required accept=".xlsx,.csv" aria-describedby="file-help" class="block w-full text-sm">
                    <p id="file-help" class="import-note">Excel (.xlsx) atau CSV UTF-8. Maksimal 2 MB dan 500 baris data.</p>
                    <x-button>Validasi file</x-button>
                    <p class="import-note">Periksa hasil validasi, lalu konfirmasi untuk menyimpan data ke cabang Anda.</p>
                </form>
            </section>
            <section class="import-card" aria-labelledby="import-detail">
                <div class="import-section">
                    <h2 id="import-detail">Rincian kolom · {{ $masters[$master] }}</h2>
                    <p class="import-note">{{ count($columns) }} kolom template · {{ count(array_intersect($columns, $required)) }} wajib diisi. Simpan kode dan nomor identitas sebagai teks agar angka nol di depan tetap terbaca.</p>
                </div>
                <table class="import-fields" data-datatable="false" aria-labelledby="import-detail">
                    <thead><tr><th scope="col">Kolom template</th><th scope="col">Cara mengisi</th></tr></thead>
                    <tbody>
                        @foreach ($columns as $column)
                            @php
                                $hint = match ($column) {
                                    'sku' => 'Kode unik barang, misalnya AIR-005.',
                                    'Kdbrg' => 'Kode barang tambahan yang digunakan di master barang.',
                                    'barcode' => 'Nomor barcode unik pada kemasan.',
                                    'kode' => 'Kode unik untuk data '.$masters[$master].' baru.',
                                    'nama' => 'Nama yang akan ditampilkan di master '.$masters[$master].'.',
                                    'kode_cabang_tambahan' => 'Kode cabang lain yang juga memakai gudang ini. Pisahkan dengan |, misalnya 0001|0002.',
                                    'kode_jabatan' => 'Kode jabatan aktif dengan kategori yang sudah ditentukan.',
                                    'kode_satuan', 'kode_satuan2', 'kode_satuan3', 'kode_satuan4' => 'Kode dari Master Satuan Barang untuk tingkat '.(substr($column, -1) === 'n' ? '1' : substr($column, -1)).'.',
                                    'isi1', 'isi2', 'isi3', 'isi4' => 'Nilai isi untuk satuan tingkat '.substr($column, -1).'. Gunakan angka nol atau lebih.',
                                    'ppn' => 'Persentase PPN. Tulis 11 untuk 11%.',
                                    'harga_beli' => 'Harga beli dalam rupiah, misalnya 15000.',
                                    'jenis_penggunaan' => 'Penggunaan satuan, misalnya kemasan.',
                                    'keterangan_standar' => 'Penjelasan satuan, misalnya satu dus berisi 24 botol.',
                                    'owner_name' => 'Nama pemilik usaha customer.',
                                    'alamat' => 'Alamat lengkap.',
                                    'nik', 'npwp' => 'Nomor '.strtoupper($column).' dalam format teks.',
                                    'kontak' => 'Nomor telepon atau ponsel, termasuk angka nol di depan.',
                                    'email' => 'Alamat email, misalnya nama@contoh.id.',
                                    'plat_nomor' => 'Nomor polisi kendaraan yang unik, misalnya BG 1234 AB.',
                                    'username_driver' => 'Username akun Driver di cabang ini.',
                                    'username' => 'Username akun '.($master === 'salesman' ? 'Salesman ' : '').'di cabang ini yang akan dihubungkan.',
                                    'nip' => 'NIP unik sesuai kategori jabatan, misalnya 991001 untuk Lapangan.',
                                    'tempat_lahir' => 'Nama kota atau tempat lahir.',
                                    'tanggal_lahir', 'tanggal_masuk' => 'Tanggal dalam format YYYY-MM-DD, misalnya 2026-01-31.',
                                    'jenis_kelamin' => 'Isi male untuk laki-laki atau female untuk perempuan.',
                                    'salary', 'tunjangan' => ($column === 'salary' ? 'Gaji' : 'Tunjangan').' dalam rupiah. Isi 0 jika nilainya nol.',
                                    'grade' => 'Angka grade dalam rentang kategori jabatan pegawai.',
                                    'status' => 'Isi active atau inactive. Jika kosong, status awal active.',
                                    'area' => 'Wilayah penjualan yang menjadi tanggung jawab salesman.',
                                    default => 'Kode '.str_replace('_', ' ', substr($column, 5)).' yang sudah terdaftar untuk cabang ini.',
                                };
                                $isRequired = in_array($column, $required, true);
                            @endphp
                            <tr>
                                <th scope="row"><code>{{ $column }}</code><span class="import-requirement {{ $isRequired ? 'required' : '' }}">{{ $isRequired ? 'Wajib' : 'Opsional' }}</span></th>
                                <td>{{ $hint }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        </div>
    </div>
</x-app-layout>
