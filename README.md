# Sistem POS Warung Kopi Berbasis Web

Aplikasi ini adalah bagian dari implementasi skripsi:
**"Rancang Bangun Sistem Point of Sale (POS) Berbasis Web untuk Pengelolaan Transaksi pada Warung Kopi"**

Dibangun dengan PHP native (PDO) + MySQL, tanpa framework, sesuai rancangan pada Bab III proposal.

## Fitur yang sudah tersedia (cicilan 1)
- Login & manajemen sesi (role: admin/pemilik dan kasir)
- Dashboard ringkasan (transaksi hari ini, penjualan hari ini, stok menipis, menu terlaris)
- **Halaman Kasir**: pilih menu dari katalog (bisa cari & filter kategori), keranjang belanja interaktif, hitung kembalian otomatis, simpan transaksi ke database, kurangi stok otomatis, cetak struk

## Fitur menyusul (cicilan berikutnya)
- CRUD Menu & Kategori (admin)
- Laporan penjualan (filter tanggal, export)
- Manajemen akun pengguna (admin)

## Cara Instalasi (XAMPP)
1. Install XAMPP, aktifkan modul **Apache** dan **MySQL**.
2. Copy folder `pos-warkop` ke dalam folder `htdocs` XAMPP Anda
   (contoh: `C:\xampp\htdocs\pos-warkop`).
3. Buka **phpMyAdmin** (`http://localhost/phpmyadmin`), buat/pilih tab **Import**,
   lalu import file `database/pos_warkop.sql`. Ini akan membuat database `pos_warkop`
   beserta tabel dan data contoh (kategori & menu).
4. Jika pengaturan MySQL Anda berbeda dari default XAMPP (user `root` tanpa password),
   sesuaikan di file `config/database.php`.
5. Buka browser ke `http://localhost/pos-warkop/`.
6. Saat pertama kali diakses, sistem otomatis membuat 2 akun default:
   - **Admin/Pemilik** — username: `admin`, password: `password123`
   - **Kasir** — username: `kasir1`, password: `password123`

   (Silakan ganti password ini nanti melalui menu Pengguna setelah fitur tersebut selesai.)

## Struktur Folder
```
pos-warkop/
├── config/database.php       -> koneksi database + auto-seed akun default
├── includes/                 -> auth.php, header.php, footer.php (dipakai bersama)
├── assets/css/style.css      -> tampilan
├── kasir/
│   ├── transaksi.php         -> halaman kasir utama
│   ├── proses_transaksi.php  -> simpan transaksi & update stok (backend)
│   └── struk.php             -> cetak struk
├── database/pos_warkop.sql   -> skema & data awal
├── login.php / logout.php / index.php / dashboard.php
```

## Catatan Teknis
- Stok divalidasi ulang di server (bukan hanya di JavaScript) sebelum transaksi disimpan,
  dan proses simpan transaksi + potong stok dibungkus dalam **database transaction**
  (COMMIT/ROLLBACK) agar data tetap konsisten.
- Password disimpan dengan **bcrypt** (`password_hash`/`password_verify`), bukan teks biasa.
