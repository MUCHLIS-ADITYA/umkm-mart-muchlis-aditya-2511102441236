# UMKM MART — Katalog & Pemesanan UMKM

Website katalog publik dan sistem pemesanan produk UMKM dengan panel admin. Dibangun menggunakan HTML5 semantik, CSS3 Native, PHP Native, dan MySQL (PDO), tanpa framework CSS maupun backend.

## Fitur
- Katalog publik, pencarian produk, dan filter kategori.
- Form pemesanan pelanggan dan pengurangan stok otomatis dalam transaksi database.
- Registrasi pelanggan, login, logout, session, dan password hashing.
- Dashboard admin dengan ringkasan produk, pesanan, dan omzet terkonfirmasi.
- CRUD produk dan kategori; upload foto produk tervalidasi (JPG/PNG/WEBP, maksimal 2 MB).
- Daftar pesanan masuk dan perubahan status pesanan.
- Prepared Statements, `htmlspecialchars()`, CSRF token, dan validasi input.
- Tampilan responsif untuk desktop dan ponsel.

## Struktur direktori
```text
umkm-mart/
├── assets/
│   ├── css/style.css
│   └── uploads/
├── config/koneksi.php
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── includes/
│   ├── functions.php
│   ├── header.php
│   └── footer.php
├── pages/
│   ├── dashboard.php
│   ├── produk.php
│   ├── tambah.php
│   ├── edit.php
│   ├── hapus.php
│   ├── kategori.php
│   ├── pesanan.php
│   └── pesan.php
├── database.sql
├── index.php
└── README.md
```

## Instalasi di localhost (XAMPP/Laragon)
1. Pastikan Apache dan MySQL berjalan.
2. Ekstrak folder `umkm-mart` ke `htdocs` (XAMPP) atau `www` (Laragon).
3. Buka `http://localhost/phpmyadmin`.
4. Import file `database.sql`. Database `umkm_mart` dan tabel akan dibuat otomatis.
5. Periksa `config/koneksi.php`. Default: host `localhost`, database `umkm_mart`, user `root`, password kosong. Sesuaikan jika konfigurasi MySQL berbeda.
6. Buka `http://localhost/umkm-mart/`.
7. Buat akun melalui menu Daftar. Untuk menjadikan akun admin, jalankan query berikut di phpMyAdmin (ganti email dengan email akun yang baru dibuat):

```sql
UPDATE users SET role = 'admin' WHERE email = 'email-akunmu@example.com';
```

8. Keluar, lalu login kembali. Dashboard admin dapat dibuka melalui menu Admin atau `http://localhost/umkm-mart/pages/dashboard.php`.

## Akun demo
Buat akun lewat halaman Register, kemudian ubah role menjadi `admin` menggunakan query pada langkah 7. Tidak ada password admin bawaan yang ditanam dalam source code.

## Alur penggunaan
- Pengunjung melihat katalog, mencari/filter produk, lalu membuka halaman pesan.
- Pelanggan mengisi nama, nomor WhatsApp, alamat, dan jumlah produk.
- Sistem membuat pesanan, menyimpan item pesanan, dan mengurangi stok secara atomik.
- Admin login untuk mengelola kategori/produk dan memperbarui status pesanan.

## Catatan
- Folder `assets/uploads/` harus dapat ditulisi oleh web server.
- Pastikan ekstensi PHP `pdo_mysql` dan `fileinfo` aktif.
- Penghapusan produk yang sudah tercatat pada detail pesanan akan ditolak oleh relasi foreign key agar riwayat transaksi tetap utuh.
