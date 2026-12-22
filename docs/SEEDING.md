# Data demo lokal

Seeder demo sudah tersedia di `database/seeders` dan dijalankan dari project root:

```sh
docker compose exec app php artisan db:seed
```

Periksa database aktif sebelum menjalankannya. Gunakan hanya database demo:
seeder menggunakan upsert, dapat mengubah data yang sudah ada dan mereset
password akun demo. Jangan jalankan pada database operasional.

Akun demo termasuk `adminit` dengan password `Adminit1`. Kredensial ini
untuk lingkungan lokal dan tidak aman untuk lingkungan yang diakses publik.

Seeder saat ini menghasilkan data master dan saldo stok demo. Seeder stok
menulis langsung ke `stok_barang` tanpa membuat `stock_movements`, sehingga
tidak dapat dipakai untuk memvalidasi rekonsiliasi atau audit persediaan.
Seeder belum menghasilkan rangkaian transaksi pembelian dan penjualan lengkap.

Database dalam container menggunakan volume sendiri. Data XAMPP Windows tidak
diimpor atau dibagikan melalui Git. Migrasi dan data demo harus disiapkan
secara terpisah di setiap mesin.
