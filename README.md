<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Docker FPM dan Nginx

Konfigurasi alternatif `docker-compose.yml` menggunakan PHP-FPM dan Nginx, dengan volume database dan storage tersendiri. Jalankan secara eksplisit dengan `docker compose -f docker-compose.yml ...`, karena Compose memilih `compose.yaml` secara default. Siapkan `.env` menggunakan `docker/setup.ps1` hanya jika file tersebut belum ada. Jangan jalankan kedua konfigurasi pada port yang sama. Migration harus dijalankan secara manual setelah status database diperiksa.

## Development Docker: Rebuild Otomatis

Gunakan Docker Compose 2.22 atau lebih baru. Konfigurasi development ada di `compose.dev.yaml`; jalankan dari root project:

```bash
docker compose --env-file .env.docker -f compose.yaml -f compose.dev.yaml watch --prune=false app
```

Biarkan terminal tersebut berjalan saat mengedit kode di VS Code. Compose membangun dan menjalankan aplikasi saat mulai, lalu otomatis rebuild image dan mengganti container `app` setiap ada perubahan sumber PHP, Blade, JavaScript, CSS, atau Dockerfile. Tunggu rebuild selesai lalu refresh `http://localhost:8080`. Proses ini membutuhkan waktu build; halaman browser tidak otomatis refresh.

Watcher mengikuti `.dockerignore`, sehingga `.env`, dependency lokal, cache, storage, dan hasil build tidak dipantau. Dokumentasi, tests, dan konfigurasi editor juga dikecualikan. Volume database dan storage tetap menggunakan konfigurasi utama. Opsi `--prune=false` mempertahankan image lama; hentikan watcher dengan `Ctrl+C`.

Migration tetap dijalankan secara manual setelah kode migration tersedia di container. Jika konfigurasi Compose atau `.env.docker` berubah, hentikan dan jalankan kembali perintah watcher. Untuk menjalankan aplikasi tanpa watcher, gunakan perintah Compose biasa dengan `compose.yaml`.

## Pemenuhan Sales Order

SO menampilkan **Status Dokumen** (Draft, Approved, Cancelled) dan **Status Pemenuhan** yang dihitung dari konfirmasi penerimaan per detail barang. Klik status pemenuhan pada daftar SO untuk melihat qty dipesan, diterima, dan sisa, serta mencatat penerimaan per DO/muatan yang sudah loaded. Waktu penerimaan diisi dalam WIB; penerima, user pencatat, catatan, dan detail qty disimpan sebagai riwayat yang tidak menyediakan edit/hapus.

Satu SO dapat memiliki beberapa DO. Alokasi seluruh DO aktif, termasuk Draft, tidak boleh melebihi qty SO. Setelah DO Post, kuota SO mengikuti qty aktual pada muatan aktif; qty yang tidak jadi dimuat dapat dialokasikan ke DO susulan. DO tidak lagi otomatis mengubah SO menjadi Post. Data SO lama berstatus Post tetap terkunci dan ditampilkan sebagai Approved (legacy post); tidak dianggap terpenuhi tanpa catatan penerimaan. Status pemenuhan tidak mengikuti pembayaran atau habisnya reserved. Muatan yang sudah memiliki penerimaan tidak dapat diedit, dibatalkan, atau dihapus.

Jalankan migration khusus sebelum memakai konfirmasi:

```sh
php artisan migrate --path=database/migrations/2026_12_13_000001_create_delivery_receipts.php
```

Penerimaan tahap ini mencatat progres SO, tidak mengubah mekanisme mutasi stok/invoice atau menyediakan pembatalan sisa dan koreksi retur. Reservasi SO yang sudah ada tetap dipertahankan. Konfirmasi tidak mengisi ulang penerimaan transaksi lama secara otomatis. Akses mengikuti Admin/Power Admin dan role Finance/Operations/Warehouse, dalam cabang akun; aksi berhasil masuk Log Aktivitas User.

## Log Aktivitas User

Menu **Managed Human Capital → Log Aktivitas User** tersedia untuk Admin/Power Admin dan dibatasi pada cabang akun. Tabel menampilkan User (username), Nama, Last Transaksi (nomor dokumen), Last Action, Last Logon, Last Logout, Last Latitude, Last Longitude, Last Battery, dan Total Runtime. Klik user untuk melihat riwayat aksi serta sesi; waktu ditampilkan dalam WIB. Data riwayat tidak menyediakan endpoint edit/hapus.

- Login/logout mengikuti event autentikasi Laravel, termasuk login Fortify dengan 2FA. Perubahan ID sesi saat login tetap menggunakan satu catatan sesi. Sesi yang sudah berjalan sebelum fitur ini tersedia mulai dihitung sejak pertama teramati; waktu login terdahulu tidak ditebak.
- Runtime adalah penjumlahan durasi tiap sesi dari mulai dicatat/login sampai logout atau batas timeout `session.lifetime`, bukan jam kerja aktif. Beberapa tab yang memakai sesi browser sama tidak menggandakan durasi; perangkat/sesi login yang berbeda dijumlahkan. Tab terlihat mengirim heartbeat sekitar 60 detik sekali, sehingga sesi tetap hidup saat aplikasi terbuka. Setelah komunikasi berhenti, durasi dibatasi pada waktu komunikasi terakhir + timeout. Menutup tab tidak diperlakukan sebagai logout eksplisit; Last Logout tetap kosong jika belum ada event logout.
- Aksi berhasil dicatat sebagai `Created SO`, `Updated SO`, `Deleted DO`, `Updated Status SO`, dan sebagainya. Cakupan: SO desktop/mobile, DO, Load Barang, Sales Invoice, Penjualan, PO, Purchase Invoice, Good/Bad/Retur Stock, serta Saldo Stok. Last Transaksi/Last Action merujuk pada transaksi terakhir, sementara login/logout tersedia pada kolom khusus dan riwayat. Aksi otomatis pada dokumen turunan tidak menggantikan label aksi pengguna pada dokumen utama. Validasi gagal, akses ditolak, atau transaksi rollback tidak dicatat sebagai aksi berhasil. Data log hanya menyimpan identitas, label aksi, referensi dokumen, status, serta waktu; password, OTP, token autentikasi, dan isi form tidak disalin.
- Lokasi hanya dikirim setelah pengguna memilih **Bagikan lokasi** dan mengizinkan akses browser. **Hentikan berbagi** menghentikan pengiriman berikutnya, tanpa menghapus catatan terakhir. Baterai dikirim jika API browser mendukungnya. Lokasi/baterai yang tidak tersedia ditampilkan demikian, bukan diisi nol. Metadata perangkat merupakan laporan browser yang dapat berbeda antar perangkat dan bukan bukti posisi fisik; akses lokasi memerlukan secure context seperti HTTPS/localhost.
- Penyimpanan terpisah: `user_activity_sessions` dan `user_activity_logs`. Pencatatan aktif setelah migration tersedia dan tidak mengisi ulang transaksi/login lama. Kegagalan penyimpanan log dilaporkan di server tanpa membuat transaksi bisnis yang sudah committed terlihat gagal.

Migration terarah setelah kode baru tersedia (tidak perlu seeder):

```bash
php artisan migrate --path=database/migrations/2026_12_12_000001_create_user_activity_tables.php
```

Pengujian memakai SQLite in-memory, tanpa mengubah database project:

```bash
DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test tests/Feature/UserActivityLogTest.php
```

Uji manual: login/logout lalu periksa waktu dan runtime sebagai Admin; buat/edit SO dan DO termasuk perubahan status; pastikan permintaan gagal tidak menambah aksi berhasil. Coba akun cabang lain dan role non-admin, izinkan/tolak lokasi, serta periksa fallback browser tanpa Battery API.

## Validasi Stok SO dan Tagihan Muatan

- Sales Order ditolak jika total barang yang sama pada seluruh baris, setelah konversi kemasan ke satuan dasar, melebihi stok tersedia pada `GDG-M01` cabang akun. Form desktop/mobile menonaktifkan tombol simpan dan memblokir submit saat kekurangan diketahui. Backend tetap memvalidasi kembali dan mengunci saldo saat reservasi; stok yang sudah direservasi SO lain tidak dapat dipakai. Jika reservasi gagal, dokumen SO beserta detailnya dibatalkan dalam transaksi database.
- Total kuantitas invoice aktif untuk customer dan muatan yang sama tidak boleh melebihi jumlah SO asal maupun jumlah yang dimuat. Semua status selain `cancelled` dihitung, **termasuk draft**; invoice yang dihapus tidak dihitung. Edit mengecualikan invoice sendiri. Pembatalan/penghapusan melepaskan kuota tagihan; pengaktifan kembali dan perubahan status massal memvalidasi kuota secara atomik. Baris SKU yang sama dengan harga berbeda tetap dibatasi oleh total muatan barang dari SO tersebut.
- Proses tambah/edit/hapus/perubahan status invoice mengunci muatan dengan urutan ID yang konsisten sebelum memproses invoice. Pembacaan kuota memakai locking read agar melihat invoice terbaru. Pengeluaran stok invoice ditolak jika saldo loading tidak mencukupi, tanpa memotong kekurangan menjadi nol. Invoice lama yang sudah berlebih perlu diperiksa/dibatalkan terlebih dahulu; pembaruan ini tidak mengubah data lama secara otomatis.

Uji terarah: `DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test tests/Feature/BranchIsolationTest.php`. Uji manual: muatan 10 unit hanya menerima invoice total 10 (misalnya 6 + 4); draft tambahan ditolak. SO dengan stok 10 menerima pesanan 8, kemudian menolak pesanan lain sebanyak 3. Tidak ada migration atau seeder baru.

## Dashboard Analytics

Dashboard desktop menampilkan kartu Penjualan, Pembelian, Load Barang, Piutang, dan Hutang sesuai role serta cabang akun. Admin/Power Admin melihat kelimanya, Finance melihat data keuangan, dan Operations/Warehouse melihat Load Barang. Workspace mobile Salesman/Driver tetap mengikuti alur existing.

- Filter periode memakai tombol **YOY**, **Last 1 Month**, **MOM**, dan **MTD** (default), mengikuti timezone aplikasi. YOY membandingkan awal tahun sampai hari ini dengan periode sama tahun lalu; Last 1 Month memakai 30 hari terakhir vs 30 hari sebelumnya; MOM memakai bulan penuh terakhir vs bulan sebelumnya; MTD memakai awal bulan sampai hari ini vs rentang hari yang sama bulan lalu (dibatasi akhir bulan jika harinya lebih sedikit). Tanggal cakupan serta pembanding ditampilkan sebagai keterangan; input tanggal manual dihilangkan. Tanggal yang dipakai adalah tanggal input (`created_at`). Penjualan/pembelian berasal dari total detail nota final berstatus `post`, tanpa menjumlahkan kembali invoice atau order. Load Barang menghitung dokumen `loaded`/`post`. Dokumen yang dihapus tidak masuk ringkasan.
- Grafik garis menampilkan tren harian, atau bulanan jika periode lebih dari 62 hari; seri dapat ditampilkan/disembunyikan dan nilai setiap titik tersedia melalui tooltip serta tabel data grafik. Pie chart menunjukkan jumlah dokumen per jenis, bukan nilai rupiah atau transaksi unik lintas jenis.
- Perbandingan kartu mengikuti cakupan pembanding pada tombol periode. Jika nilai pembanding nol, persentase tidak dihitung. Saldo piutang/hutang adalah sisa positif `amount - paid_amount` pada ledger `piutang_customer`/`hutang_supplier` saat ini, **semua periode**, bukan saldo historis di akhir filter. Invoice tanpa ledger belum termasuk. Saldo tanpa referensi invoice tetap dihitung jika cabang dan customer/supplier sesuai; invoice yang dihapus atau referensi beda cabang dikecualikan.
- Tabel Aktivitas Transaksi mempertahankan tautan detail existing, dengan pencarian, filter jenis, dan pagination. Tab Piutang/Hutang menampilkan tagihan terbuka beserta nilai dibayar dan sisa saldo. Pencarian tabel tidak mengubah total kartu/grafik. Data kosong ditampilkan sebagai nol; tidak ada data contoh yang ditulis ke database.

Tidak memerlukan migration, seeder, atau dependency baru. Pengujian menggunakan SQLite in-memory:

```bash
DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test tests/Feature/BranchIsolationTest.php
```

Uji manual: buka Dashboard sebagai Admin/Finance, ubah periode dan periksa total terhadap nota post, coba pencarian/pagination dan tab saldo. Login sebagai Warehouse/Operations untuk memastikan nilai penjualan/pembelian/piutang/hutang tidak ditampilkan; akun cabang lain harus hanya melihat cabangnya sendiri.

## Managed Human Capital

Modul HC tahap pertama tersedia di sidebar **Managed Human Capital** setelah login dan verifikasi OTP:

- **Manage User** (Power Admin): cari/tambah/edit akun, role aplikasi, daftar Teams, serta tautan ke pengaturan anggota dan role Teams bawaan Jetstream. Role akun sendiri tidak dapat diubah. Password kosong saat edit mempertahankan password lama; perubahan email membatalkan status verifikasi email sebelumnya.
- **Manage Pegawai** (Admin dan Power Admin): cari/tambah/detail/edit/hapus data pegawai, identitas dan kontak, jabatan, akun user opsional, tanggal masuk, salary, tunjangan, grade, cabang kantor, dan status. Cabang dipilih dari E-Branch melalui relasi `cabang_id`; tambah pegawai mengutamakan Kantor Pusat (`0001`). Daftar pegawai dapat difilter berdasarkan cabang. NIP dan akun user yang ditautkan harus unik. Salary/tunjangan tidak boleh negatif dan maksimal dua angka desimal. Menghapus pegawai tidak menghapus akun user; gunakan status Tidak Aktif untuk mempertahankan riwayat data.
- **Manage Jabatan** (Admin dan Power Admin): kode unik, nama, deskripsi, tanggung jawab, dan status. Jabatan yang masih dipakai pegawai tidak dapat dihapus. Jabatan tidak aktif tidak dapat dipilih untuk penempatan baru; penempatan lama tetap bisa disimpan.
- **E-Branch** (Admin dan Power Admin): cari/tambah/edit master `cabang`, termasuk nama, kode, alamat lokasi, provinsi, kota, dan kode pos. Nama cabang pada daftar/detail pegawai mengikuti master ini.
- **Mutasi Pegawai** (Admin dan Power Admin): pilih jenis terlebih dahulu, lalu pegawai aktif. Rotasi mempertahankan kategori dan grade. Vertikal Naik mensyaratkan grade lebih tinggi pada kategori yang sama atau lebih tinggi; Turun mensyaratkan grade lebih rendah pada kategori yang sama atau lebih rendah. Dropdown grade/jabatan hanya menawarkan kombinasi yang sesuai. Cabang tujuan harus aktif dan berbeda dari asal.

Mutasi langsung berlaku saat disimpan, tanpa mengubah gaji/tunjangan. Perubahan kategori membuat NIP baru sesuai format kategori tujuan; allocator mutasi menghindari NIP current serta NIP lama/baru yang tercatat dalam riwayat mutasi. Jika kategori tetap, NIP tetap. Riwayat mencatat nama pegawai, cabang/jabatan/kategori/grade asal dan tujuan, NIP lama/baru, alasan, waktu, dan pemroses. Riwayat tersedia melalui menu Mutasi dan detail pegawai, termasuk setelah NIP berganti beberapa kali. Pegawai yang memiliki riwayat tidak dapat dihapus; gunakan status Tidak Aktif. Data pegawai yang berubah sejak form dimuat harus dipilih ulang sebelum proses mutasi.

Role aplikasi dan role anggota Teams mengikuti mekanisme yang sudah ada. Endpoint HC menerapkan pembatasan akses di backend. Master Gaji, E-Lembur, dan Administrasi Surat belum termasuk tahap ini.

Migration modul menambah tabel `jabatan` dan `pegawai`. Jalankan pada aplikasi yang sudah memiliki tabel dasar project, setelah kode baru tersedia di lingkungan tersebut:

```bash
php artisan migrate --path=database/migrations/2026_11_08_000001_create_human_capital_tables.php
```

Untuk aplikasi Docker, perbarui image/container aplikasi terlebih dahulu agar kode baru tersedia, kemudian jalankan migration yang sama melalui `docker compose --env-file .env.docker exec app php artisan migrate --path=database/migrations/2026_11_08_000001_create_human_capital_tables.php`.

Setelah tabel HC dan master `cabang` tersedia, terapkan kategori jabatan dan relasi cabang pegawai:

```bash
php artisan migrate --path=database/migrations/2026_11_08_000002_add_kategori_to_jabatan_table.php
php artisan migrate --path=database/migrations/2026_11_08_000003_add_cabang_id_to_pegawai_table.php
php artisan migrate --path=database/migrations/2026_11_08_000004_create_mutasi_pegawai_table.php
```

Untuk melengkapi **25 pegawai di Kantor Pusat Jakarta (`0001`) dan 25 di Distoqa Palembang (`0021`)**, gunakan seeder terarah berikut. Kedua cabang dan jabatan umum harus sudah tersedia di master; seeder ini tidak membuat cabang, jabatan, atau akun login baru.

```bash
php artisan db:seed --class=HumanCapitalBranchEmployeeSeeder
```

Data tambahan berupa pegawai fiktif dengan salary/tunjangan `0`. Seeder menghubungkan 16 NIP contoh lama yang belum memiliki relasi cabang ke Kantor Pusat. Dua jabatan khusus cabang lama dialihkan ke `BOH`/`SBOH` dan dinonaktifkan jika tidak dipakai lagi. Penambahan dilakukan sampai masing-masing cabang berisi 25 pegawai, tanpa menimpa identitas/kompensasi pegawai existing atau mengisi cabang lain. Seeder dapat dijalankan ulang; NIP baru mengikuti kategori jabatan dan menghindari nomor yang sudah digunakan.

Untuk memastikan **setiap jabatan aktif memiliki minimal satu pegawai aktif di masing-masing Kantor Pusat dan Palembang**, jalankan:

```bash
php artisan db:seed --class=HumanCapitalPositionCoverageSeeder
```

Seeder ini menambah pegawai fiktif hanya pada jabatan yang masih kosong di cabang tersebut, sehingga jumlah pegawai dapat melebihi 25. Pegawai existing dan master jabatan/cabang tidak diubah. Grade awal mengikuti batas bawah kategori, NIP tetap unik, serta salary/tunjangan awal `0`. Jabatan tidak aktif dan cabang lain tidak diisi. Menjalankan ulang seeder tidak menambah data jika seluruh jabatan aktif sudah terisi. Hasilnya langsung mengikuti tampilan Struktur Organisasi per cabang.

Pengujian terarah memakai SQLite in-memory dan hanya tabel yang diperlukan HC, tanpa mengubah database project:

```bash
DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test --filter=HumanCapitalTest
```

Uji manual: login sebagai Admin/Power Admin, buat jabatan aktif, buat pegawai dengan NIP baru, periksa detail salary/tunjangan dan edit data. Pastikan penghapusan jabatan yang sudah dipakai ditolak. Login sebagai User/Finance/Operations/Warehouse/Salesman dan pastikan URL HC ditolak. Sebagai Power Admin, buat akun lalu kelola Teams melalui Manage User.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[WebReinvent](https://webreinvent.com/)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Jump24](https://jump24.co.uk)**
- **[Redberry](https://redberry.international/laravel/)**
- **[Active Logic](https://activelogic.com)**
- **[byte5](https://byte5.de)**
- **[OP.GG](https://op.gg)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
