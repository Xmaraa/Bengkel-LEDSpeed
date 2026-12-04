# Bengkel LEDSpeed — Sistem Informasi Manajemen & Reservasi Servis

Aplikasi web berbasis **Laravel** untuk manajemen layanan bengkel, katalog suku cadang, serta sistem reservasi servis kendaraan secara daring. Dibangun dengan pemisahan hak akses antara **Pelanggan** dan **Administrator**.

---
## Kelompok 9
Dipa, Garda, Gilang, Excel
## Fitur Utama

### A. Pelanggan (Customer)
- **Autentikasi Ganda:** Registrasi dan masuk menggunakan email/kata sandi standar atau akun **Google OAuth** (*Single Sign-On*).
- **Verifikasi Nomor Telepon:** Pengisian nomor WhatsApp/telepon wajib sebelum melakukan pemesanan agar teknisi mudah menghubungi pelanggan.
- **Reservasi Servis Online:** Pemilihan jenis layanan, jadwal kedatangan, serta pencatatan data kendaraan (*plat nomor, merek, dan tipe*).
- **Katalog Produk & Layanan:** Daftar estimasi biaya jasa servis dan ketersediaan suku cadang secara transparan.
- **Riwayat & Status Servis:** Pemantauan status pengerjaan kendaraan secara real-time (*Menunggu, Dikerjakan, Selesai*).

### B. Administrator (Bengkel)
- **Manajemen Reservasi:** Konfirmasi jadwal masuk, pembaruan status pengerjaan, dan rekap data pelanggan.
- **Manajemen Layanan (CRUD):** Pengelolaan daftar paket servis beserta tarif jasa.
- **Manajemen Produk (CRUD):** Pengelolaan stok, harga, dan informasi suku cadang bengkel.

---

## Teknologi yang Digunakan

- **Backend:** PHP 8.2+, Laravel Framework
- **Database:** MySQL / MariaDB (tersedia juga dukungan SQLite & file dump `database/bengkel_ledspeed.sql`)
- **Frontend:** Blade Templating Engine, Vanilla CSS / Custom Design System, JavaScript
- **Autentikasi:** Laravel Socialite (Google OAuth)

---

## Struktur Direktori Penting

```text
bengkel-ledspeed/
├── app/
│   ├── Http/
│   │   ├── Controllers/        # Logika autentikasi, home, dan reservasi
│   │   │   └── Admin/          # Controller khusus manajemen admin (Product, Service, Reservation)
│   │   └── Middleware/         # Validasi role (EnsureRole) & kelengkapan telepon (EnsurePhone)
│   └── Models/                 # Eloquent Models (User, Vehicle, Service, Product, Reservation)
├── database/
│   ├── migrations/             # Skema tabel database
│   ├── seeders/                # Data awal layanan dan produk
│   └── bengkel_ledspeed.sql    # Backup database siap impor
├── public/
│   ├── assets/                 # Logo dan aset gambar statis
│   ├── css/style.css           # Stylesheet utama aplikasi
│   └── js/reservasi.js         # Interaktivitas form reservasi
└── resources/views/
    ├── admin/                  # Antarmuka dashboard admin
    ├── auth/                   # Halaman login, register, dan verifikasi nomor HP
    ├── layouts/                # Template induk (app.blade.php)
    ├── produk/                 # Halaman katalog suku cadang
    ├── reservations/           # Halaman pembuatan & riwayat reservasi
    └── welcome.blade.php       # Halaman utama (Landing Page)