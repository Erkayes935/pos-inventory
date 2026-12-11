# Inventory & Point of Sale (POS) API + Web UI

Aplikasi backend REST API dan antarmuka kasir berbasis **Laravel 12**, **PostgreSQL**, dan **Laravel Sanctum** untuk mengelola stok inventaris, pencatatan mutasi barang keluar-masuk (*audit trail*), transaksi kasir *real-time*, pembayaran tunai maupun **Midtrans Snap**, pencetakan ulang struk invoice, serta ekspor laporan penjualan.

## Fitur Utama

- **Autentikasi Token, RBAC & Keamanan Akun (Laravel Sanctum):**
  - Pemisahan hak akses antara `admin` (akses penuh manajemen produk, kategori, *restock*, dan laporan) dan `cashier` (operasional transaksi POS & riwayat transaksi).
  - Fitur ubah password (`change-password`) dan verifikasi email menggunakan kode **OTP 6-digit**.
- **Concurrency & Data Integrity:** Menggunakan `DB::transaction()` dan *Pessimistic Locking* (`lockForUpdate()`) pada PostgreSQL untuk mencegah stok minus (*race condition*) saat transaksi bersamaan.
- **Operasional Kasir (POS), Diskon & Struk Invoice:**
  - Pencarian produk (nama/SKU) dan filter kategori instan di layar kasir.
  - Input diskon nominal (`discount_amount`) di kasir yang dihitung ulang di server agar total bersih tidak dimanipulasi dari browser.
  - Kalkulator kembalian tunai (*cash change*) otomatis serta penyimpanan nominal bayar dan kembalian.
  - Modal detail struk siap cetak (`window.print()`), badge **SIMULASI e-METERAI Rp 10.000** untuk total bersih di atas **Rp 5.000.000**, dan tab **Riwayat Transaksi** lengkap dengan pencarian invoice dan *pagination*.
- **Pembayaran Midtrans Snap & Webhook:**
  - Pembuatan `snap_token` dilakukan di luar `DB::transaction()` agar *lock* baris produk cepat dilepas.
  - Endpoint webhook memverifikasi `signature_key` SHA-512 dan bersifat *idempotent* (notifikasi ulang tidak menimpa order yang sudah `paid`).
- **Automated Stock Audit Trail:** Setiap penambahan produk baru, *restock* gudang, dan penjualan kasir otomatis tercatat di tabel `stock_movements` lengkap dengan filter tipe (`in`/`out`) dan *pagination*.
- **Sales Reporting & Export (Excel/CSV):** Ringkasan omzet, total transaksi, 5 produk terlaris, peringatan stok menipis (`<= 5`), filter rentang tanggal, serta unduh laporan penjualan langsung ke format **Excel (`.xls`)** dan **CSV (`.csv`)**.
- **Interactive Web UI:** Antarmuka kasir dan manajemen stok berbasis Blade, Tailwind CSS, dan Vanilla JS yang terhubung langsung ke REST API.

## Tech Stack

- **Backend:** PHP 8.5, Laravel 12, Laravel Sanctum
- **Database:** PostgreSQL
- **Payment Gateway:** Midtrans Snap API (Sandbox)
- **Frontend UI:** Blade Template, Tailwind CSS, Vanilla JavaScript

## Cara Instalasi Lokal

1. Clone repository ini dan masuk ke folder project:

```bash
git clone https://github.com/Erkayes/pos-inventory
cd pos-inventory
```

2. Install dependensi PHP:

```bash
composer install
```

3. Salin file `.env.example` menjadi `.env`, sesuaikan koneksi PostgreSQL (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`), `MAIL_MAILER=log` untuk pengujian OTP lokal, serta kredensial Midtrans Sandbox (*Settings -> Access Keys -> General Credentials*), lalu generate key:

```bash
cp .env.example .env
php artisan key:generate
```

```env
MIDTRANS_MERCHANT_ID=your_merchant_id
MIDTRANS_CLIENT_KEY=your_client_key
MIDTRANS_SERVER_KEY=your_server_key
MIDTRANS_SIGNATURE_SECRET_KEY=your_signature_secret_key
MIDTRANS_IS_PRODUCTION=false
```

4. Jalankan migrasi dan data dummy (*Seeder*):

```bash
php artisan config:clear
php artisan migrate --seed
```

> Gunakan `migrate:fresh --seed` hanya saat memang ingin mereset seluruh isi database lokal.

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
| `POST` | `/api/orders` | Auth | Memproses transaksi kasir, diskon, kembalian, stok & `snap_token` Midtrans |
| `GET` | `/api/orders/{id}` | Auth | Melihat detail struk transaksi |
| `POST` | `/api/midtrans/webhook` | Publik (Signature) | Menerima notifikasi status pembayaran Midtrans |
| `GET` | `/api/reports/summary` | Admin | Ringkasan omzet, produk terlaris & stok menipis (`?start_date=&end_date=`) |
| `GET` | `/api/reports/export` | Admin | Mengunduh laporan penjualan format Excel/CSV (`?format=xls\|csv`) |
| `GET` | `/api/reports/stock-movements` | Admin | Log riwayat mutasi stok dengan filter & *pagination* (`?type=in\|out&page=`) |

## Menjalankan Test

Pengujian dikunci ke SQLite `:memory:` di `phpunit.xml` (`force="true"`) agar tidak menyentuh database PostgreSQL utama:

```bash
php artisan test
```

Cakupan pengujian meliputi RBAC, pemotongan stok + log mutasi, perhitungan diskon + pembuatan `snap_token` via `Http::fake()`, verifikasi `signature_key` webhook, dan *idempotency*.

## Catatan & Batasan Diketahui

- **Simulasi e-Meterai:** Badge pada struk untuk total bersih di atas **Rp 5.000.000** hanya tampilan demo UI, bukan meterai elektronik resmi PERURI.
- **Akses Sandbox dari Lokal:** Koneksi keluar ke host API Sandbox Midtrans dapat mengalami *timeout* tergantung rute jaringan/ISP lokal.
- **Webhook di `localhost`:** Server Midtrans tidak dapat mengirim webhook ke `127.0.0.1` tanpa tunnel publik.
- **Stok saat gagal/kedaluwarsa:** Stok dikurangi saat order dibuat dan belum dikembalikan otomatis jika request Snap gagal atau webhook mengirim `expire`/`cancel`/`deny`.
