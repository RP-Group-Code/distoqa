<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Managed Human Capital

Modul HC tahap pertama tersedia di sidebar **Managed Human Capital** setelah login dan verifikasi OTP:

- **Manage User** (Power Admin): cari/tambah/edit akun, role aplikasi, daftar Teams, serta tautan ke pengaturan anggota dan role Teams bawaan Jetstream. Role akun sendiri tidak dapat diubah. Password kosong saat edit mempertahankan password lama; perubahan email membatalkan status verifikasi email sebelumnya.
- **Manage Pegawai** (Admin dan Power Admin): cari/tambah/detail/edit/hapus data pegawai, identitas dan kontak, jabatan, akun user opsional, tanggal masuk, salary, tunjangan, grade, branch kantor, dan status. NIP dan akun user yang ditautkan harus unik. Salary/tunjangan tidak boleh negatif dan maksimal dua angka desimal. Menghapus pegawai tidak menghapus akun user; gunakan status Tidak Aktif untuk mempertahankan riwayat data.
- **Manage Jabatan** (Admin dan Power Admin): kode unik, nama, deskripsi, tanggung jawab, dan status. Jabatan yang masih dipakai pegawai tidak dapat dihapus. Jabatan tidak aktif tidak dapat dipilih untuk penempatan baru; penempatan lama tetap bisa disimpan.

Role aplikasi dan role anggota Teams mengikuti mekanisme yang sudah ada. Endpoint HC menerapkan pembatasan akses di backend. Branch masih berupa teks; E-Branch, E-Lembur, Mutasi Pekerja, dan Administrasi Surat belum termasuk tahap ini.

Migration modul menambah tabel `jabatan` dan `pegawai`. Jalankan pada aplikasi yang sudah memiliki tabel dasar project, setelah kode baru tersedia di lingkungan tersebut:

```bash
php artisan migrate --path=database/migrations/2026_11_08_000001_create_human_capital_tables.php
```

Untuk aplikasi Docker, perbarui image/container aplikasi terlebih dahulu agar kode baru tersedia, kemudian jalankan migration yang sama melalui `docker compose --env-file .env.docker exec app php artisan migrate --path=database/migrations/2026_11_08_000001_create_human_capital_tables.php`.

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
