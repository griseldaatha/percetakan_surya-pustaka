# Aplikasi Percetakan

Aplikasi web untuk mengelola pesanan percetakan, data produk dan sekolah, proses produksi, invoice, serta laporan. Aplikasi menyediakan impor pesanan dan ekspor laporan/invoice ke Excel atau PDF.

## Role pengguna

Role yang tersedia sesuai pilihan pada menu manajemen pengguna:

- **Administrator** — mengelola pengguna dan pengaturan serta memiliki akses administrasi.
- **Operator** — menangani pesanan, data operasional, produksi, dan invoice.
- **Sales** — memasukkan dan memantau pesanan penjualan.
- **Owner** — memantau dashboard, produksi, dan laporan.

Hak akses tiap halaman mengikuti pemeriksaan role di kode aplikasi.

## Persyaratan sistem

- PHP 8.1 atau lebih baru.
- MySQL 8.0 atau MariaDB yang kompatibel.
- Apache atau web server lain yang dapat menjalankan PHP.
- Composer.
- Ekstensi PHP yang dibutuhkan aplikasi dan dependensinya, termasuk `mysqli`, `mbstring`, `dom`, `gd`, `zip`, `xml`, `iconv`, dan `zlib`.

## Instalasi

1. Salin atau clone repository ke document root web server, misalnya `C:\laragon\www\percetakan`.
2. Dari direktori project, pasang dependensi PHP:

   ```sh
   composer install
   ```

3. Buat database MySQL bernama `percetakan`, lalu impor struktur tabel:

   ```sh
   mysql -u root -p percetakan < database/percetakan.sql
   ```

   File SQL hanya berisi struktur tabel, bukan data aplikasi.
4. Salin `includes/db.example.php` menjadi `includes/db.php`, lalu sesuaikan host, username, password, dan nama database dengan konfigurasi lokal. File `includes/db.php` tidak disertakan di Git.
5. Pastikan web server dapat menulis ke folder `uploads/` untuk menyimpan berkas yang diunggah.
6. Jalankan aplikasi melalui web server, misalnya buka `http://localhost/percetakan/`.

Database hasil impor belum berisi akun pengguna maupun data operasional. Siapkan data awal sesuai kebutuhan sebelum digunakan.
