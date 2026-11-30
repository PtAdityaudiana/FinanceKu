# FinanceKu

Aplikasi web **personal finance tracker** berbasis mobile-first (PWA) untuk penggunaan pribadi (*single-user*), dibangun dengan Laravel, MySQL, Tailwind CSS, dan Alpine.js.

## Tech Stack

- **Backend:** PHP 8.4+, Laravel 13
- **Database:** MySQL
- **Frontend:** Blade, Tailwind CSS v4, Alpine.js 3, Vite
- **Ekspor Laporan:** `maatwebsite/excel` (`.xlsx` & `.csv`), `barryvdh/laravel-dompdf` (`.pdf`)
- **PWA:** Web App Manifest, Service Worker (Network-First HTML & Cache-First aset statis), halaman offline khusus
- **Testing & Formatting:** Pest, Laravel Pint

## Fitur Utama

- **Autentikasi Single-User:** Halaman login (`/login`) dan logout (`/logout`) tanpa registrasi publik, dilengkapi rate limiting login, Remember Me aktif secara default, dan durasi sesi panjang (`SESSION_LIFETIME=43200` / 30 hari).
- **Dashboard Ringkasan & Streak (`/`):**
  - Total Sisa Uang (saldo bersih) beserta ringkasan pemasukan & pengeluaran hari ini.
  - Badge streak pencatatan harian (`🔥 X Hari`) yang otomatis diperbarui setiap ada transaksi baru.
  - Kartu Sisa Budget Aktif dengan progress bar berwarna dan banner peringatan over-budget.
  - Komparasi pengeluaran & pemasukan **Hari Ini vs Kemarin** beserta status hemat/boros.
  - Pratinjau 5 aktivitas transaksi terbaru.
- **Pencatatan Cepat (Quick Add) & Riwayat Transaksi (`/transactions`):**
  - Bottom sheet instan via Floating Action Button (`+`) dengan toggle Pengeluaran/Pemasukan, input nominal `inputmode="numeric"` berformat pemisah ribuan otomatis, grid kategori 1-klik, catatan opsional, dan waktu otomatis.
  - Riwayat transaksi dikelompokkan kronologis (`Hari Ini`, `Kemarin`, format tanggal `20 Nov 2026`) lengkap dengan subtotal pemasukan/pengeluaran harian.
  - Filter berdasarkan tipe (`Semua` / `Keluar` / `Masuk`), kategori, dan rentang tanggal, serta fitur Edit & Hapus dengan konfirmasi.
- **Pengaturan & Tracking Budget (`/budgets`):**
  - Pengaturan batas budget Bulanan, Mingguan, dan Harian dalam satu halaman mobile-first.
  - Dukungan **Tanggal Mulai Siklus Bulanan (`1–31`)** agar selaras dengan tanggal gajian dan otomatis bergulir tiap bulan.
  - **Mode Budget Harian Dinamis** yang otomatis membagi sisa budget bulanan ke sisa hari siklus aktif.
- **Laporan Keuangan & Ekspor Data (`/reports`):**
  - Preset periode cepat (`Siklus Budget Aktif`, `Minggu Ini`, `Bulan Ini`, `Bulan Lalu`, `Rentang Kustom`) dengan pratinjau ringkasan & breakdown pengeluaran per kategori.
  - Unduh laporan siap cetak dalam format **PDF** (DomPDF), **Excel (`.xlsx`)**, dan **CSV (`.csv`)** dengan nama file dinamis sesuai periode.
- **Mobile-First & PWA:**
  - Tata letak ramah layar ponsel (`max-w-md`), target sentuh minimal `44px`, angka sejajar (`tabular-nums`), dukungan *safe area*, pencegahan *double submit*, ikon aplikasi, dan prompt *Install to Home Screen*.

## Instalasi & Setup Lokal

1. **Clone repositori & install dependensi:**
   ```bash
   git clone <URL_REPO_GITHUB>
   cd FinanceKu
   composer install
   npm install
   ```

2. **Konfigurasi environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan konfigurasi MySQL di `.env` (default: `DB_DATABASE=financeku`), lalu pastikan database `financeku` sudah dibuat di MySQL.

3. **Migrasi & seed database:**
   ```bash
   php artisan migrate --seed
   ```

4. **Build aset frontend & jalankan server lokal:**
   ```bash
   npm run build
   php artisan serve
   ```
   Atau gunakan mode development:
   ```bash
   composer run dev
   ```

## Akun Default (Development)

Setelah menjalankan `php artisan migrate --seed`, Anda dapat masuk menggunakan akun default dari `UserSeeder`:

- **Email:** `admin@financeku.test`
- **Password:** `password`

> **Keamanan:** Segera ganti email dan password default tersebut sebelum digunakan di lingkungan produksi.

## Deployment Produksi

Untuk konfigurasi `.env` produksi, urutan perintah build/migrasi, dan checklist HTTPS/PWA, lihat panduan lengkap di [DEPLOYMENT.md](DEPLOYMENT.md).

## Pengujian & Code Formatting

Jalankan test suite (Pest):
```bash
php artisan test --compact
```

Rapikan format kode PHP (Laravel Pint):
```bash
php vendor/bin/pint
```

## Lisensi

Proyek ini dirilis di bawah lisensi [MIT](https://opensource.org/licenses/MIT).
