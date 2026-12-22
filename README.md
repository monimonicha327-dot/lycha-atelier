# Lycha.Atelier — Katalog & Pemesanan UMKM

## Deskripsi Singkat

**Lycha.Atelier** adalah aplikasi web katalog dan pemesanan produk UMKM bertema _fashion_, aksesori, dan kerajinan tangan (_handmade craft_) dengan tampilan **Y2K cute aesthetic** (pastel pink, lilac, dan cream). Aplikasi ini dibangun menggunakan **HTML5**, **CSS3 Native** (Flexbox, Grid, Media Queries tanpa framework), **PHP Native (PDO)**, dan **MySQL/MariaDB**.

Fitur utama:

- **Katalog Publik (`index.php`)**: Daftar produk, pencarian (`LIKE`), dan filter berdasarkan kategori.
- **Autentikasi & Pembagian Peran (`auth/`)**: Register, login (`password_hash` & `password_verify`), logout, serta akses terpisah untuk `admin` dan `user`.
- **Manajemen Data (`pages/`)**: Dashboard admin, CRUD produk beserta upload gambar ke `assets/uploads/`, dan CRUD kategori.
- **Keranjang & Checkout (`pages/keranjang.php`)**: Penyimpanan keranjang dengan `$_SESSION['cart']` dan pengurangan stok otomatis menggunakan transaksi PDO (`FOR UPDATE` dan `ROLLBACK`).

---

## Cara Instalasi di Localhost (XAMPP / Laragon)

### Menggunakan XAMPP

1. Salin atau _clone_ folder proyek ke dalam direktori `htdocs` (misalnya `D:\xampp\htdocs\PemrogramanWeb\project_uas2`).
2. Buka **XAMPP Control Panel**, lalu klik **Start** pada **Apache** dan **MySQL**.
3. Buka browser dan masuk ke `http://localhost/phpmyadmin`.
4. Import file `database.sql` (skrip sudah membuat database `lycha_atelier` beserta tabel `users`, `categories`, dan `products`).
5. Pastikan konfigurasi di `config/koneksi.php` sudah sesuai dengan pengaturan MySQL lokal (`host: localhost`, `dbname: lycha_atelier`, `user: root`, `password: ""`).
6. Akses aplikasi di browser melalui:
   `http://localhost/PemrogramanWeb/project_uas2/index.php`

### Menggunakan Laragon

1. Salin atau _clone_ folder proyek ke dalam direktori `www` Laragon (misalnya `C:\laragon\www\project_uas2`).
2. Buka **Laragon**, lalu klik **Start All**.
3. Buka database melalui tombol **Database** (HeidiSQL / phpMyAdmin), lalu import file `database.sql`.
4. Sesuaikan kredensial database di `config/koneksi.php` bila diperlukan.
5. Akses aplikasi melalui browser di `http://localhost/project_uas2/index.php` (atau `http://project_uas2.test`).

---

## Akun Demo (Admin & User)

| Peran     | Username                           | Password               | Hak Akses                             |
| :-------- | :--------------------------------- | :--------------------- | :------------------------------------ |
| **Admin** | `admin1`                           | `1admin1`              | Dashboard, CRUD Produk, CRUD Kategori |
| **User**  | _(daftar via `auth/register.php`)_ | _(sesuai saat daftar)_ | Katalog, Keranjang, Checkout          |

_(Untuk membuat akun admin baru: daftar dulu lewat `auth/register.php` agar password ter-hash dengan `password_hash()`, lalu ubah kolom `role` akun tersebut menjadi `admin` pada tabel `users` di phpMyAdmin.)_
