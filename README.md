# Inventory & Point of Sale (POS) API + Web UI

Aplikasi backend REST API dan antarmuka kasir berbasis **Laravel 12**, **PostgreSQL**, dan **Laravel Sanctum** untuk mengelola stok inventaris, pencatatan mutasi barang keluar-masuk (*audit trail*), transaksi kasir *real-time*, pencetakan ulang struk invoice, serta ekspor laporan penjualan.

## Fitur Utama
- **Autentikasi Token, RBAC & Keamanan Akun (Laravel Sanctum):**
  - Pemisahan hak akses antara `admin` (akses penuh manajemen produk, kategori, *restock*, dan laporan) dan `cashier` (operasional transaksi POS & riwayat transaksi).
  - Fitur ubah password (`change-password`) dan verifikasi email menggunakan kode **OTP 6-digit**.
- **Concurrency & Data Integrity:** Menggunakan `DB::transaction()` dan *Pessimistic Locking* (`lockForUpdate()`) pada PostgreSQL untuk mencegah stok minus (*race condition*) saat transaksi bersamaan.
- **Operasional Kasir (POS) & Struk Invoice:**
  - Pencarian produk (nama/SKU) dan filter kategori instan di layar kasir.
  - Kalkulator kembalian tunai (*cash change*) otomatis serta penyimpanan nominal bayar dan kembalian.
  - Modal detail struk siap cetak (`window.print()`) dan tab **Riwayat Transaksi** lengkap dengan pencarian invoice dan *pagination*.
- **Automated Stock Audit Trail:** Setiap penambahan produk baru, *restock* gudang, dan penjualan kasir otomatis tercatat di tabel `stock_movements` lengkap dengan filter tipe (`in`/`out`) dan *pagination*.
- **Sales Reporting & Export (Excel/CSV):** Ringkasan omzet, total transaksi, 5 produk terlaris, peringatan stok menipis (`<= 5`), filter rentang tanggal, serta unduh laporan penjualan langsung ke format **Excel (`.xls`)** dan **CSV (`.csv`)**.
- **Interactive Web UI:** Antarmuka kasir dan manajemen stok berbasis Blade, Tailwind CSS, dan Vanilla JS yang terhubung langsung ke REST API.

## Tech Stack
- **Backend:** PHP 8.5, Laravel 12, Laravel Sanctum
- **Database:** PostgreSQL
- **Frontend UI:** Blade Template, Tailwind CSS, Vanilla JavaScript

## Cara Instalasi Lokal
1. Clone repository ini dan masuk ke folder project:
   ```bash
   git clone https://github.com/Erkayes935/pos-inventory
   cd pos-inventory
   ```
2. Install dependensi PHP:
   ```bash
   composer install
   ```
3. Salin file `.env.example` menjadi `.env`, sesuaikan koneksi PostgreSQL (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) serta `MAIL_MAILER=log` untuk pengujian OTP lokal, lalu generate key:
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
| `POST` | `/api/register` | Publik | Registrasi akun baru & kirim kode OTP verifikasi |
| `POST` | `/api/login` | Publik | Login & mendapatkan Bearer Token |
| `POST` | `/api/logout` | Auth | Menghapus token aktif |
| `GET` | `/api/me` | Auth | Melihat profil user yang sedang login |
| `POST` | `/api/change-password` | Auth | Mengubah password akun |
| `POST` | `/api/email/send-verification` | Auth | Mengirim ulang kode OTP verifikasi email |
| `POST` | `/api/email/verify` | Auth | Memverifikasi email dengan kode OTP 6-digit |
| `GET` | `/api/categories` | Auth | Melihat daftar kategori |
| `POST` | `/api/categories` | Admin | Menambah kategori baru |
| `PUT` | `/api/categories/{id}` | Admin | Mengubah data kategori |
| `DELETE` | `/api/categories/{id}` | Admin | Menghapus kategori |
| `GET` | `/api/products` | Auth | Melihat daftar produk & pencarian (`?search=`) |
| `POST` | `/api/products` | Admin | Menambah produk baru (+ log stok awal) |
| `PUT` | `/api/products/{id}` | Admin | Mengubah data produk |
| `DELETE` | `/api/products/{id}` | Admin | Menghapus produk |
| `POST` | `/api/products/{id}/restock` | Admin | Menambah stok barang masuk |
| `GET` | `/api/orders` | Auth | Riwayat transaksi dengan pencarian & *pagination* (`?search=&page=`) |
| `POST` | `/api/orders` | Auth | Memproses transaksi kasir, hitung kembalian & potong stok otomatis |
| `GET` | `/api/orders/{id}` | Auth | Melihat detail struk transaksi |
| `GET` | `/api/reports/summary` | Admin | Ringkasan omzet, produk terlaris & stok menipis (`?start_date=&end_date=`) |
| `GET` | `/api/reports/export` | Admin | Mengunduh laporan penjualan format Excel/CSV (`?format=xls\|csv`) |
| `GET` | `/api/reports/stock-movements` | Admin | Log riwayat mutasi stok dengan filter & *pagination* (`?type=in\|out&page=`) |
