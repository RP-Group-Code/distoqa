# Distoqa: Git dan Docker

Project Laravel 11 / PHP 8.3 / Node 22 / MySQL 8.
Remote: https://github.com/RP-Group-Code/distoqa.git

## Setup pertama (PowerShell, Docker Desktop Linux containers)

Jalankan dari root repository:

```powershell
powershell -ExecutionPolicy Bypass -File docker/setup.ps1
docker compose up -d --build
docker compose exec app php artisan migrate:status
docker compose exec app php artisan migrate
docker compose exec app php artisan storage:link
```

Buka http://localhost:8080. Script membuat .env lokal dengan APP_KEY dan
password database acak. Jika .env sudah ada, script berhenti tanpa menimpanya;
sesuaikan sendiri berdasarkan docker/environment.example.
DB_USERNAME harus user aplikasi (misalnya distoqa), bukan root.
Migrate dijalankan eksplisit setelah meninjau status; startup tidak mengubah schema.
Database Docker terpisah dari database XAMPP dan tidak mengimpor data lama.
Seeder tidak dijalankan otomatis.

## Lokal dengan MySQL XAMPP (Windows)

Aktifkan MySQL di XAMPP Control Panel. Aplikasi tetap di Docker, database
menggunakan XAMPP pada host.docker.internal:3306. Apache XAMPP opsional
untuk phpMyAdmin; aplikasi diakses melalui http://localhost:8080.

```powershell
docker compose stop db
docker compose -f compose.xampp.yml up -d --build
docker compose -f compose.xampp.yml exec app php artisan migrate:status
```

Default koneksi XAMPP adalah database distoqa, user root, password kosong.
Jika berbeda, isi XAMPP_DB_DATABASE, XAMPP_DB_USERNAME, XAMPP_DB_PASSWORD,
dan XAMPP_DB_PORT di .env lokal. Konfigurasi ini khusus development lokal.
Migration ke database XAMPP dijalankan eksplisit setelah backup dan review.
Gunakan flag `-f compose.xampp.yml` pada semua perintah mode XAMPP.
Kembali ke MySQL Docker: `docker compose up -d`.

## Akses server remote

1. Clone repository pada komputer/server tujuan, checkout branch kerja.
2. Jalankan setup di atas. Di Linux gunakan PowerShell 7 (pwsh) atau salin
   docker/environment.example ke .env dan isi APP_KEY serta dua password unik.
3. Gunakan VS Code Remote - SSH untuk mengedit source pada server.
4. Forward port lewat SSH dari komputer lokal:

```sh
ssh -L 8080:127.0.0.1:8080 user@server
```

Buka http://localhost:8080 di komputer lokal. Web bind ke loopback server;
database tidak dipublikasikan. Untuk akses publik, pasang reverse proxy HTTPS
dan sesuaikan APP_ENV=production, APP_URL serta SESSION_SECURE_COOKIE=true.
Jangan membuka port MySQL ke internet.

Kode dan aset disalin saat build. Setelah mengubah PHP/Blade/JS:
```sh
docker compose up -d --build
```
Volume menyimpan database dan storage lintas rebuild.
Jangan gunakan docker compose down -v jika data masih diperlukan.
Worker opsional: docker compose exec app php artisan queue:work

## Git

```sh
git remote -v
git switch -c fitur/nama-perubahan
git add Dockerfile docker-compose.yml .dockerignore docker README.md
git commit -m "Configure Docker remote development"
git push -u origin HEAD
```

Commit hanya file yang sudah ditinjau. .env, dump database, vendor, node_modules
dan dokumen upload tidak boleh diunggah.
Branch setup/docker-remote dibuat dari master yang tersedia lokal.

## Pemeriksaan

```sh
docker compose config --quiet
docker compose ps
docker compose logs --tail=80 app web db
docker compose exec app php artisan about
docker compose exec app php artisan migrate:status
```

Backup MySQL memakai mysqldump sebelum menjalankan migration pada database berisi
data. Setup ini menyiapkan runtime; konsistensi migration ERP existing tetap
perlu diperiksa sebelum digunakan untuk data operasional.
