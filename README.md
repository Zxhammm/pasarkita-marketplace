# PasarKita — Marketplace E-Commerce Multi-Penjual (Laravel 12)

**PasarKita** adalah aplikasi e-commerce multi-vendor (multi-penjual) berbasis **Laravel 12**, **MySQL**, **Tailwind CSS v4**, **Alpine.js**, dan **Leaflet.js** dengan sistem *order splitting*, *escrow* saldo penjual, verifikasi OTP, Google OAuth 2.0, dan integrasi pembayaran **Midtrans Core API Sandbox**.

---

## Fitur Utama

### 1. Autentikasi, RBAC & Keamanan
- **Login Fleksibel:** Menggunakan `username`, `email`, atau `nomor HP`.
- **Registrasi & OTP:** Verifikasi OTP Email via **Brevo SMTP** (real delivery) atau Nomor HP (driver `simulation | fonnte | wablas | twilio`) dengan hashing kode OTP & batas 5x percobaan.
- **Google OAuth 2.0:** Login langsung dengan pemilihan akun Google (`prompt=select_account`).
- **Lupa & Reset Password:** Menggunakan OTP dengan hitung mundur kirim ulang.
- **Multi-Role (RBAC):** Pembeli, Penjual (tetap bisa belanja di toko lain), dan Super Admin.

### 2. Pengalaman Pembeli
- **Katalog & Filter Lanjutan:** Pencarian berdasarkan nama produk, deskripsi, atau nama toko; filter kategori, rentang harga, kota, stok tersedia, dan urutan rating/terlaris.
- **Detail Produk:** Galeri multi-foto, ulasan terverifikasi, estimasi ongkir otomatis ke alamat utama pembeli, wishlist, dan tombol **Chat Penjual**.
- **Buku Alamat 2-Arah:** Dropdown wilayah Indonesia terstruktur (**Provinsi → Kabupaten/Kota → Kecamatan → Kelurahan + Kode Pos + Patokan Kurir**) yang sinkron 2 arah dengan peta **Leaflet.js** + live autocomplete + fallback geolokasi IP.
- **Keranjang & Checkout Multi-Toko:** Pengelompokan per toko, proteksi *self-purchase*, tombol **Beli Langsung**, pilihan layanan pengiriman (**Hemat / Reguler / Express**) berbasis jarak Haversine & pembulatan berat, voucher diskon 1x/user, dan catatan pembeli per toko.
- **Pembayaran & Invoice:** Integrasi **Midtrans Core API Sandbox** (VA BCA/BNI/BRI, QRIS, GoPay), sinkronisasi status manual (*Cek Status Pembayaran*), SHA-512 webhook, dan **Unduh Invoice PDF**.

### 3. Dashboard Penjual
- Ringkasan omzet & grafik penjualan 7 hari.
- CRUD Produk + galeri multi-foto.
- Manajemen pesanan masuk dengan privasi pembeli, input & ubah nomor resi, serta pembatalan + pengembalian stok.
- Laporan penjualan (harian/bulanan/tahunan/kustom) dengan ekspor **PDF** & **Excel (.xlsx)**.
- Manajemen saldo escrow & pengajuan penarikan dana (*withdraw*).
- Pengaturan profil toko, logo, rekening bank, dan titik peta asal pengiriman 2-arah.

### 4. Panel Super Admin
- Sidebar gelap kontras (`#1C1917`) terpisah dari halaman pembeli/penjual.
- Monitoring GMV & transaksi global + ekspor **PDF / .xlsx**.
- Verifikasi pengajuan toko baru (dengan preview peta & alasan penolakan).
- Manajemen Kategori, Voucher global, Moderasi Pengguna & Produk, serta Approval Penarikan Saldo (otomatis mengembalikan saldo jika ditolak).

---

## Palet Warna (Design System)

| Elemen | Hex |
| :--- | :--- |
| Kartu produk, navbar, modal, form | `#FFFFFF` |
| Latar belakang utama (canvas) | `#F7F4EE` |
| Primary CTA & ikon aktif | `#2E5A44` (Hover: `#1E3F2F`) |
| Accent promo, badge terlaris, voucher | `#8B5E3C` |
| Teks utama & Sidebar Super Admin | `#1C1917` |

---

## Instalasi & Menjalankan Lokal (Windows / XAMPP)

### Prasyarat
- PHP `>= 8.2`, Composer, Node.js & NPM
- MySQL / MariaDB (XAMPP)

### Langkah Setup
```bash
# 1. Masuk ke folder project
cd marketplace

# 2. Install dependensi PHP & Frontend
composer install
npm install

# 3. Salin environment & generate APP_KEY
cp .env.example .env
php artisan key:generate

# 4. Buat database MySQL `db_marketplace` (dan `db_marketplace_test` untuk PHPUnit)
# lalu jalankan migrasi & seeder demo:
php artisan migrate --seed
php artisan storage:link

# 5. Build aset frontend
npm run build

# 6. Jalankan server Laravel & Scheduler (di 2 terminal)
php artisan serve --host=127.0.0.1 --port=8000
php artisan schedule:work
```

Buka **http://127.0.0.1:8000** di browser.

---

## Akun Demo (Seeder)

Semua akun demo menggunakan password: `password`

| Peran | Username | Keterangan |
| :--- | :--- | :--- |
| **Super Admin** | `admin` | Panel Super Admin (`/admin/dashboard`) |
| **Penjual Aktif** | `tokojaya` | Toko elektronik/aksesoris di Jakarta |
| **Penjual Aktif** | `batiknusantara` | Toko batik di Bandung |
| **Penjual Pending** | `siti` | Untuk demo verifikasi toko oleh Admin |
| **Pembeli** | `budi` | Memiliki 2 alamat tersimpan & riwayat transaksi |

**Kode Voucher Demo:** `HEMAT20K` dan `DISKON10`

---

## Konfigurasi Integrasi Opsional (`.env`)

- **Google OAuth 2.0:** Isi `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI=http://127.0.0.1:8000/auth/google/callback`, dan `GOOGLE_SANDBOX=false`.
- **Brevo SMTP Email OTP:** Isi `MAIL_MAILER=smtp`, `MAIL_SCHEME=smtp`, `MAIL_HOST=smtp-relay.brevo.com`, `MAIL_PORT=587`, `MAIL_USERNAME`, `MAIL_PASSWORD`, dan `OTP_DEBUG_TOAST=false`.
- **Midtrans Core API Sandbox:** Isi `MIDTRANS_SERVER_KEY=SB-Mid-server-...` dan `MIDTRANS_IS_PRODUCTION=false` (uji bayar melalui https://simulator.sandbox.midtrans.com/).

---

## Automated Testing

```bash
php artisan test
```

Semua pengujian berjalan terisolasi menggunakan database `db_marketplace_test` dan driver mock/array yang dikonfigurasi di `phpunit.xml`.
