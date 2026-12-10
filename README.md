# Inventory & Point of Sale (POS) API + Web UI

Aplikasi backend REST API dan antarmuka kasir berbasis **Laravel**, **PostgreSQL**, dan **Laravel Sanctum** untuk mengelola stok inventaris, pencatatan mutasi barang keluar-masuk (*audit trail*), transaksi kasir *real-time*, serta ringkasan laporan penjualan.

## Fitur Utama
- **Autentikasi Token & Role-Based Access (Laravel Sanctum):** Pemisahan hak akses antara `admin` (akses penuh manajemen produk, *restock*, dan laporan) dan `cashier` (khusus operasional transaksi POS).
- **Concurrency & Data Integrity:** Menggunakan `DB::transaction()` dan *Pessimistic Locking* (`lockForUpdate()`) pada PostgreSQL untuk mencegah stok minus (*race condition*) saat transaksi bersamaan.
- **Automated Stock Audit Trail:** Setiap penambahan produk baru, *restock* gudang, dan penjualan kasir otomatis tercatat di tabel `stock_movements`.
- **Sales & Low-Stock Reporting:** Ringkasan omzet, total transaksi, 5 produk terlaris, dan peringatan otomatis untuk produk dengan stok menipis (`<= 5`).
- **Interactive Web UI:** Antarmuka kasir dan manajemen stok berbasis Blade, Tailwind CSS, dan Vanilla JS yang terhubung langsung ke REST API.

## Tech Stack
- **Backend:** PHP 8.5, Laravel 12, Laravel Sanctum
- **Database:** PostgreSQL
- **Frontend UI:** Blade Template, Tailwind CSS, Vanilla JavaScript

## Cara Instalasi Lokal
1. Clone repository ini dan masuk ke folder project:
   ```bash
   git clone <url-repo-kamu>
   cd pos-inventory
   ```
2. Install dependensi PHP:
   ```bash
   composer install
   ```
3. Salin file `.env.example` menjadi `.env` dan sesuaikan koneksi PostgreSQL (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`), lalu generate key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. Jalankan migrasi dan data dummy (*Seeder*):
   ```bash
   php artisan migrate:fresh --seed
   ```
5. Nyalakan server lokal:
   ```bash
   php artisan serve
   ```
   Akses Web UI di `http://127.0.0.1:8000`.

## Akun Demo (Hasil Seeder)

| Role | Email | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@toko.com` | `password123` |
| **Kasir** | `kasir@toko.com` | `password123` |

## Daftar Endpoint REST API

| Method | Endpoint | Akses | Keterangan |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/register` | Publik | Registrasi akun baru |
| `POST` | `/api/login` | Publik | Login & mendapatkan Bearer Token |
| `POST` | `/api/logout` | Auth | Menghapus token aktif |
| `GET` | `/api/categories` | Auth | Melihat daftar kategori |
| `POST` | `/api/categories` | Admin | Menambah kategori baru |
| `GET` | `/api/products` | Auth | Melihat daftar produk & pencarian (`?search=`) |
| `POST` | `/api/products` | Admin | Menambah produk baru (+ log stok awal) |
| `POST` | `/api/products/{id}/restock` | Admin | Menambah stok barang masuk |
| `GET` | `/api/orders` | Auth | Melihat riwayat transaksi |
| `POST` | `/api/orders` | Auth | Memproses transaksi kasir & potong stok otomatis |
| `GET` | `/api/reports/summary` | Admin | Ringkasan omzet, produk terlaris & stok menipis |
