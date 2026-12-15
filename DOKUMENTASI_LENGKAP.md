# Dokumentasi Teknis & Panduan Lengkap — PasarKita (Marketplace Multi-Penjual)

Dokumen ini merupakan dokumentasi menyeluruh untuk aplikasi e-commerce multi-penjual **PasarKita** (URL produksi: `https://pasarkita-marketplace-production.up.railway.app`, repository: `https://github.com/Zxhammm/pasarkita-marketplace`).

---

## Daftar Isi

1. [Ringkasan & Daftar Fitur Lengkap](#1-ringkasan--daftar-fitur-lengkap)
2. [Palet Warna & Sistem Desain (UI/UX)](#2-palet-warna--sistem-desain-uiux)
3. [Teknologi, Pustaka & Detail Integrasi (Brevo, Midtrans, Google OAuth, Peta, Railway)](#3-teknologi-pustaka--layanan-pihak-ketiga)
4. [Arsitektur Database & Alur Data (ERD)](#4-arsitektur-database--alur-data-erd)
5. [Alur Web (User Journey & Flowchart)](#5-alur-web-user-journey--flowchart)
6. [Alur Source Code (Request Lifecycle Laravel)](#6-alur-source-code-request-lifecycle-laravel)
7. [Penjelasan Lengkap Setiap File & Baris Kode](#7-penjelasan-lengkap-setiap-file--baris-kode)
8. [Cara Instalasi, Penggunaan & Pengujian](#8-cara-instalasi-penggunaan--pengujian)
9. [Daftar Lengkap Endpoint REST API (`/api/*`)](#9-daftar-lengkap-endpoint-rest-api-api)

---

## 1. Ringkasan & Daftar Fitur Lengkap

**PasarKita** adalah platform marketplace multi-vendor berbasis **Laravel 12 + MySQL** yang mendukung skenario belanja dari banyak toko dalam satu kali pembayaran (*Order Splitting*), sistem penahanan dana (*Escrow*), varian produk (warna & ukuran), perhitungan ongkos kirim berbasis jarak koordinat (Haversine), pembayaran **Midtrans Core API Sandbox**, autentikasi **Google OAuth 2.0**, dan **OTP Email (Brevo SMTP)**.

### A. Modul Publik & Autentikasi
- **Katalog Publik & Pencarian Lanjutan:** Pencarian berdasarkan nama produk, deskripsi, atau nama toko; filter kategori, rentang harga (`min_price`/`max_price`), kota penjual, filter stok tersedia, dan urutan (terbaru, terlaris, harga termurah/termahal, rating tertinggi).
- **Detail Produk Interaktif:** Galeri multi-foto + **Lightbox Zoom fullscreen** (`1.5x` zoom + navigasi keyboard `←`/`→`/`Esc`), pemilih **Varian Warna & Ukuran** (mengubah harga, stok, dan foto secara langsung), estimasi ongkir otomatis ke alamat utama pembeli, ulasan terverifikasi, wishlist, dan tombol **Chat Penjual**.
- **Login Fleksibel:** Bisa masuk menggunakan `username`, `email`, atau `nomor HP`.
- **Registrasi & Verifikasi OTP:**
  - **Email OTP (Live):** Dikirim langsung ke inbox menggunakan **Brevo SMTP**, kode disimpan dalam bentuk hash (`Hash::make`) dengan batas maksimal 5 kali salah input (*brute-force lockout*).
  - **Nomor HP OTP (Multi-Driver):** Mendukung mode `simulation` (aktif saat ini), `fonnte`, `wablas`, dan `twilio`.
  - Otomatis membersihkan akun lama yang belum terverifikasi jika pengguna mendaftar ulang.
- **Google OAuth 2.0 (`laravel/socialite`):** Mendukung pemilih akun Google (`prompt=select_account`) dan langsung memverifikasi akun (*bypass OTP*).
- **Lupa & Reset Password:** Menggunakan OTP + hitung mundur kirim ulang 60 detik.
- **Role-Based Access Control (RBAC):** 3 peran terpisah (`buyer`, `seller`, `admin`) — penjual tetap dapat berbelanja di toko penjual lain, namun dilindungi dari pembelian produk tokonya sendiri (*self-purchase protection*).

### B. Modul Pembeli (`buyer` & `seller`)
- **Buku Alamat 2-Arah & Peta Leaflet.js:**
  - Dropdown wilayah administratif Indonesia berjenjang (**Provinsi → Kabupaten/Kota → Kecamatan → Kelurahan/Desa + Kode Pos + Patokan Kurir**).
  - Sinkronisasi **2 arah** dengan peta OpenStreetMap (**Leaflet.js**): memilih dropdown menggeser pin & mengisi kode pos; mengklik/menggeser pin peta otomatis mengisi provinsi hingga kelurahan, kode pos, dan alamat jalan.
  - Dilengkapi **live autocomplete pencarian**, deteksi GPS browser dengan **fallback geolokasi IP otomatis**, dan tombol pintasan kota cepat.
- **Keranjang Belanja per Toko:** Pengelompokan item berdasarkan toko, dukung banyak varian berbeda dari produk yang sama, centang pilih semua / per toko, tombol **Beli Langsung (`buy_now`)**.
- **Checkout Multi-Toko & Layanan Pengiriman:**
  - Pilih/ubah/tambah alamat langsung dari halaman checkout.
  - Pilihan layanan pengiriman per toko: **Hemat (3–5 hari)**, **Reguler (2–3 hari)**, dan **Express (1 hari)** berbasis rumus Haversine + pembulatan berat (`ceil(gram / 1000)`).
  - Voucher diskon (nominal tetap / persen + batas maksimal diskon + minimal belanja + proteksi 1x pakai per pengguna).
  - Catatan pembeli per toko (`buyer_note`).
  - **Atomic Order Splitting (`DB::transaction` + `lockForUpdate`):** 1 transaksi induk (`transactions`) otomatis dipecah menjadi $N$ sub-pesanan per toko (`orders`) dengan pemotongan stok produk & varian secara aman dari *race condition*.
- **Pembayaran Midtrans & Invoice PDF:**
  - Integrasi **Midtrans Core API Sandbox**: Virtual Account (**BCA, BNI, BRI**), **QRIS** (render SVG QR Code), dan **GoPay**.
  - Tombol **Cek Status Pembayaran** (`syncStatus`) + endpoint **Webhook SHA-512** (`/api/payments/webhook`).
  - Pembatalan otomatis mengembalikan stok produk, stok varian, dan kuota voucher (*stock rollback*) + cancel ke Midtrans.
  - **Unduh Invoice PDF** & cetak bukti transaksi untuk pesanan lunas.
- **Pelacakan Pesanan, Konfirmasi, Ulasan, Wishlist & Chat:**
  - Timeline status pesanan (`unpaid → processed → shipped → completed / cancelled`), salin nomor resi, tombol **Pesanan Diterima** (mencairkan escrow ke saldo toko), form rating & ulasan bintang 1–5 (khusus transaksi selesai), daftar **Wishlist**, dan **Chat real-time polling** (4 detik) dengan penjual.
- **Pengajuan Buka Toko (`become-seller`):** Pembeli dapat mengajukan toko dengan wilayah & titik peta asal pengiriman.

### C. Modul Penjual (`seller` dengan status toko `approved`)
- **Dashboard & Grafik 7 Hari:** Ringkasan omzet, total pesanan, saldo escrow, stok menipis, dan grafik penjualan 7 hari terakhir.
- **Manajemen Produk, Multi-Foto & Varian:** CRUD produk, upload foto utama + hingga 5 foto galeri tambahan + baris dinamis **Varian Warna & Ukuran** (dengan tombol pintasan `+ Ukuran S–XL` dan foto per varian).
- **Manajemen Pesanan Masuk:** Privasi data pembeli terjaga (hanya menampilkan nama penerima, no. HP, alamat, dan catatan), input wajib kurir & nomor resi, ubah resi saat berstatus `shipped`, dan pembatalan pesanan `processed` dengan alasan + rollback stok otomatis.
- **Laporan Penjualan & Ekspor:** Filter harian, bulanan, tahunan, atau rentang tanggal kustom dengan ekspor **PDF (DomPDF)** dan **Excel native OpenXML (`.xlsx`)**.
- **Saldo Escrow & Penarikan Dana (`Withdraw`):** Pengajuan pencairan saldo ke rekening toko dengan pemotongan saldo atomik.
- **Pengaturan Toko:** Ubah nama, deskripsi, logo toko, rekening bank, serta wilayah & titik peta asal pengiriman 2-arah.

### D. Modul Super Admin (`admin`)
- **Panel Gelap Kontras (`#1C1917`):** Membedakan antarmuka pengelola platform dari pembeli/penjual.
- **Monitoring GMV & Transaksi Global:** Statistik total GMV, pengguna, toko, pesanan, daftar transaksi seluruh platform + ekspor **PDF / `.xlsx`**.
- **Verifikasi Pengajuan Toko:** Preview lokasi toko pada peta Leaflet, tombol **Setujui** (otomatis upgrade role user menjadi `seller`) atau **Tolak** (dengan alasan penolakan), serta **Suspend / Aktifkan** toko.
- **Manajemen Kategori & Voucher Global:** CRUD penuh kategori produk dan voucher promo.
- **Approval Penarikan Saldo:** Setujui atau tolak pengajuan withdraw penjual (jika ditolak, saldo otomatis dikembalikan ke toko).
- **Moderasi Pengguna & Produk:** Nonaktifkan/aktifkan akun pengguna atau produk bermasalah.

### E. Otomasi, REST API & Keamanan
- **Laravel Scheduler (`routes/console.php`):**
  - `transactions:expire` (tiap 5 menit): membatalkan transaksi `pending` yang lewat batas waktu dan mengembalikan stok + voucher.
  - `orders:auto-complete` (harian): menyelesaikan otomatis pesanan `shipped` setelah 7 hari dan mencairkan dana escrow ke penjual.
- **REST API Sanctum (`routes/api.php`):** Endpoint JSON lengkap dengan rate limiting (`throttle`) dan token Bearer Sanctum.
- **Keamanan Terverifikasi:** **Trivy `0.77.0`** (0 CVE, 0 secret, 0 misconfig), **Semgrep `1.189.0`** (0 findings pada 192 file / 124 rules), dan workflow CI [.github/workflows/security.yml](.github/workflows/security.yml).

---

## 2. Palet Warna & Sistem Desain (UI/UX)

Palet warna didefinisikan secara terpusat menggunakan token `@theme` Tailwind CSS v4 di `resources/css/app.css`:

| Nama Token | Kode Hex | Peran Visual & Alasan Desain |
| :--- | :--- | :--- |
| `--color-card` | `#FFFFFF` | **Kartu produk, navbar, modal, dan form** — menjaga foto barang dari berbagai penjual tetap bersih dan kontras. |
| `--color-canvas` | `#F7F4EE` | **Latar belakang utama halaman (canvas)** — nuansa krem hangat agar kartu putih `#FFFFFF` terlihat menonjol secara alami. |
| `--color-primary` | `#2E5A44` | **Warna Primary (Hijau Hutan)** — tombol aksi penting (*Tambah Keranjang, Checkout, Bayar, Masuk*) dan ikon/tab aktif. |
| `--color-primary-hover` | `#1E3F2F` | **Hover Primary** — memberi umpan balik visual tegas saat kursor mengarah ke tombol utama. |
| `--color-primary-soft` | `#E7EFEA` | **Tint Primary lembut** — latar badge aktif, tombol sekunder, dan sorotan pilihan varian/alamat. |
| `--color-accent` | `#8B5E3C` | **Warna Accent (Cokelat Hangat)** — elemen sekunder seperti badge promo/terlaris, tiket voucher diskon, patokan kurir, dan aksen kategori. |
| `--color-accent-soft` | `#F3EADF` | **Tint Accent lembut** — latar belakang tiket voucher & badge kategori. |
| `--color-ink` | `#1C1917` | **Teks utama & Sidebar Panel Super Admin** — keterbacaan tinggi untuk judul/harga, serta latar sidebar Super Admin agar kontras tegas dengan halaman pembeli/penjual. |
| `--color-line` | `#E9E3D8` | **Garis pemisah & border** — garis tipis hangat yang menyatu dengan canvas. |

### Tipografi & Animasi Mikro
- **Font:** `Plus Jakarta Sans` (di-load via Bunny Fonts di `resources/views/partials/head.blade.php`).
- **Logo & Watermark:** Ikon kios + keranjang + daun (`public/images/logo-icon.png`) sebagai logo navbar/sidebar & favicon, plus siluet vektor transparan (`resources/views/components/logo-watermark.blade.php`) di latar panel Auth & Hero.
- **Animasi Unik (`resources/css/app.css`):**
  - *Shimmer sweep* kilau diagonal saat hover `.btn-primary`, *spring lift* kartu produk, *focus halo* input, getar error (`field-shake`), *staggered rise-in* halaman Auth, *sliding pill* tab Daftar Email/HP, *ambient orbs* & kartu produk melayang, serta dukungan aksesibilitas `prefers-reduced-motion`.

---

## 3. Teknologi, Pustaka & Layanan Pihak Ketiga

| Lapisan | Teknologi / Paket | Versi | Fungsi Utama |
| :--- | :--- | :--- | :--- |
| **Bahasa & Framework** | PHP + Laravel | `8.2.12` / `^12.0` | Backend MVC, routing, ORM Eloquent, migrasi, scheduler, validasi |
| **Database** | MySQL / MariaDB (InnoDB) | `10.4+` / `8.x` | Penyimpanan relasional dengan dukungan `DB::transaction` & `lockForUpdate` |
| **Autentikasi API** | `laravel/sanctum` | `^4.0` | Token API untuk endpoint REST (`/api/*`) |
| **OAuth 2.0** | `laravel/socialite` | `^5.16` | Login/Daftar dengan akun Google asli |
| **Payment Gateway** | `midtrans/midtrans-php` | `^2.6` | Midtrans Core API Sandbox (VA BCA/BNI/BRI, QRIS, GoPay, cek status, cancel) |
| **Ekspor PDF** | `barryvdh/laravel-dompdf` | `^3.0` | Cetak Invoice PDF pembeli & Laporan Penjualan / Transaksi PDF |
| **Ekspor Excel** | `App\Services\XlsxExporter` | Native PHP `ZipArchive` | Generator `.xlsx` OpenXML ringan tanpa dependensi berat |
| **Styling & Build** | Tailwind CSS v4 + Vite 7 | `^4.0.0` / `^7.0.7` | Utilitas CSS, token tema, bundling aset cepat |
| **Interaktivitas UI** | Alpine.js + Axios | `^3.17.6` / `^1.11.0` | State reaktif (varian, lightbox, keranjang, checkout, peta, chat polling) |
| **Peta & QR Code** | Leaflet.js + `qrcode` | `^1.9.4` / `^1.5.4` | Peta interaktif OpenStreetMap & render SVG QRIS client-side |
| **Email OTP & Notifikasi** | Brevo Transactional API v3 & SMTP | HTTPS `443` / SMTP `587` | Pengiriman email OTP 6 digit & notifikasi pesanan via custom transport `BrevoTransport` (anti blokir port SMTP Railway) |
| **Geolokasi & Wilayah** | OpenStreetMap Nominatim + API Wilayah Indonesia (`emsifa`) + `ip-api`/`ipwho.is` | REST Proxy | Pencarian alamat, reverse geocoding, dropdown Provinsi–Kelurahan (cache 24 jam), fallback IP |
| **Testing & DevSecOps** | PHPUnit 11 + Trivy `0.77.0` + Semgrep `1.189.0` | Automated | 17 test suite (225 assertions) + scan CVE/Secret/SAST (0 temuan) |
| **Deployment** | Railway + Nixpacks + GitHub | Cloud PaaS | Hosting HTTPS otomatis dengan MySQL terkelola |

### 3.2 Detail Integrasi Layanan Pihak Ketiga (Brevo, Midtrans, Google OAuth, Peta & Railway)

Bagian ini menjelaskan secara rinci bagaimana setiap layanan eksternal dihubungkan ke **PasarKita**:

#### 1. Brevo Transactional Email API v3 & SMTP (Email OTP & Notifikasi Transaksi)
- **Fungsi:** Mengirim kode **OTP 6 digit** secara asli ke kotak masuk (Gmail/email pengguna) saat registrasi akun baru, kirim ulang OTP, lupa/reset password, serta notifikasi pembayaran/pesanan.
- **Alasan Pemilihan & Solusi Cloud Railway:** Brevo memberikan kuota gratis hingga **300 email/hari** tanpa kartu kredit. Karena **Railway Free/Trial/Hobby memblokir seluruh port SMTP keluar (`25`, `465`, `587`)**, PasarKita menyediakan custom Laravel Mail Transport **`App\Mail\Transport\BrevoTransport`** yang mengirim email melalui **Brevo REST API v3 (`POST https://api.brevo.com/v3/smtp/email`) di port HTTPS `443`** (tidak pernah diblokir cloud).
- **Alur Kerja:** `RegisterController` / `ForgotPasswordController` → `OtpService::send()` (simpan hash OTP di `otp_verifications`) → `Mail::mailer('brevo')->to()->send(new OtpMail)` → `BrevoTransport::doSend()` menembak HTTPS API Brevo dengan template `resources/views/emails/otp.blade.php`. Jika di lokal hanya memakai SMTP (`BREVO_API_KEY` kosong), sistem otomatis tetap mendukung SMTP standar (`smtp-relay.brevo.com:587`).
- **Variabel `.env` (Produksi / Railway):** `MAIL_MAILER=brevo`, `BREVO_API_KEY=xkeysib-...` *(dari Brevo → SMTP & API → tab API Keys)*, `MAIL_FROM_ADDRESS` *(email pengirim terverifikasi di Brevo)*, `MAIL_FROM_NAME=PasarKita`, dan `OTP_DEBUG_TOAST=false`.

#### 2. Midtrans Core API Sandbox (Payment Gateway)
- **Fungsi:** Memproses tagihan pembayaran **Virtual Account (BCA, BNI, BRI)**, **QRIS**, dan **GoPay** secara langsung melalui API resmi Midtrans Sandbox (bukan sekadar simulasi statis).
- **Alasan Memakai Core API:** Dengan Core API (`midtrans/midtrans-php`), PasarKita menampilkan halaman pembayaran kustom sendiri (nomor VA + tombol salin + SVG QRIS + countdown 24 jam) dan **cukup memerlukan `MIDTRANS_SERVER_KEY`** (tidak membutuhkan `Client Key` / Snap.js).
- **Alur Kerja:**
  1. `CheckoutService::checkout()` membuat transaksi induk (`pending`) lalu memanggil `PaymentService::createCharge()` → `Midtrans\CoreApi::charge()` → menyimpan `va_number`, `qr_string`, `actions`, dan `transaction_id` ke `transactions.payment_details`.
  2. Pembayaran diuji lewat simulator resmi Midtrans (`https://simulator.sandbox.midtrans.com/`).
  3. Pembaruan status ke **Lunas (`paid`)** didukung 2 mekanisme:
     - **Otomatis via Webhook:** Midtrans mengirim HTTP POST ke `/api/payments/webhook` → `PaymentService::verifySignature()` memverifikasi hash `SHA-512(order_id + status_code + gross_amount + server_key)` → `markPaid()`.
     - **Manual via Tombol *Cek Status Pembayaran*:** `PaymentController::checkStatus()` → `PaymentService::syncStatus()` → `Midtrans\Transaction::status()`.
  4. Jika pesanan dibatalkan sebelum bayar, `PaymentService::markFailed()` memanggil `Midtrans\Transaction::cancel()` sekaligus mengembalikan stok produk, stok varian, dan kuota voucher.
- **Variabel `.env`:** `MIDTRANS_SERVER_KEY=SB-Mid-server-...`, `MIDTRANS_IS_PRODUCTION=false`.

#### 3. Google OAuth 2.0 (`laravel/socialite` + Google Cloud Console)
- **Fungsi:** Memungkinkan pengguna login/daftar 1-klik memakai akun Google asli tanpa perlu memasukkan kode OTP lagi.
- **Alur Kerja:** Klik **Masuk/Daftar dengan Google** → `GoogleController::redirect()` (`prompt=select_account`) → halaman autentikasi Google → kembali ke `/auth/google/callback` → `GoogleController::findOrCreateFromGoogle()` mencocokkan `google_id`/`email`, membuat akun (`is_verified=true`, `is_active=true`), dan langsung masuk ke sesi aplikasi.
- **Konfigurasi:** `GOOGLE_SANDBOX=false`, `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, dan `GOOGLE_REDIRECT_URI` (terdaftar di Google Cloud Console untuk lokal `http://127.0.0.1:8000/auth/google/callback` maupun produksi `https://pasarkita-marketplace-production.up.railway.app/auth/google/callback`).

#### 4. OTP Nomor HP (Multi-Driver)
- **Fungsi:** Mendukung verifikasi registrasi lewat nomor HP melalui `app/Services/WhatsAppService.php`.
- **Konfigurasi:** `OTP_PHONE_DRIVER=simulation` (aktif saat ini agar demo tidak terhambat limitasi geo-permission `+62` Twilio Free Trial / pairing WA), namun kode sudah siap beralih ke driver `fonnte`, `wablas`, atau `twilio` hanya dengan mengganti `.env`.

#### 5. Peta, Wilayah Indonesia & Geolokasi (`LocationController`)
- **OpenStreetMap + Leaflet.js:** Render peta interaktif + pin draggable untuk titik alamat pembeli dan titik asal pengiriman toko.
- **OpenStreetMap Nominatim (Proxy Backend):** Endpoint `/location/search` & `/location/reverse` mengambil nama jalan, wilayah, dan kode pos 5 digit dari koordinat tanpa terkena blokir CORS browser.
- **API Wilayah Indonesia (`emsifa.github.io`):** Endpoint `/location/provinces`, `/regencies/{id}`, `/districts/{id}`, `/villages/{id}` (di-cache 24 jam di Laravel + fallback lokal) untuk dropdown berjenjang sinkron 2-arah dengan peta.
- **IP Geolocation Fallback (`ip-api.com` & `ipwho.is`):** Endpoint `/location/ip` otomatis memperkirakan lokasi pengguna saat GPS browser desktop tidak tersedia/ditolak.

#### 6. Hosting Cloud Railway & DevSecOps (GitHub Actions + Trivy + Semgrep)
- **Railway (`nixpacks.toml` & `railway.json`):** Terhubung langsung ke GitHub (`Zxhammm/pasarkita-marketplace`), otomatis menjalankan build PHP 8.2 + Vite, migrasi database MySQL terkelola, serta SSL HTTPS gratis (`https://pasarkita-marketplace-production.up.railway.app`).
- **Trivy & Semgrep:** Terpasang lokal sebagai global skill Antigravity (`security-scanner`) sekaligus otomatis berjalan di GitHub Actions (`.github/workflows/security.yml`) untuk memastikan 0 CVE, 0 secret bocor, dan 0 celah SAST.

---

## 4. Arsitektur Database & Alur Data (ERD)

Database menggunakan **MySQL (engine InnoDB)** dengan 2 database terpisah saat pengembangan lokal:
- `db_marketplace` — database utama aplikasi.
- `db_marketplace_test` — database khusus PHPUnit (dikonfigurasi di `phpunit.xml` agar pengujian terisolasi).

### Diagram Relasi Entitas (ERD)

```mermaid
erDiagram
    users ||--o{ otp_verifications : "memiliki"
    users ||--o{ user_addresses : "memiliki"
    users ||--o| stores : "membuka (maks 1)"
    users ||--o{ carts : "mengisi"
    users ||--o{ transactions : "melakukan"
    users ||--o{ reviews : "menulis"
    users ||--o{ wishlists : "menyimpan"
    users ||--o{ conversations : "memulai"
    users ||--o{ messages : "mengirim"

    stores ||--o{ products : "menjual"
    stores ||--o{ orders : "menerima"
    stores ||--o{ withdrawals : "mengajukan"
    stores ||--o{ conversations : "melayani"

    categories ||--o{ products : "mengelompokkan"

    products ||--o{ product_images : "punya galeri"
    products ||--o{ product_variants : "punya varian"
    products ||--o{ carts : "dimasukkan"
    products ||--o{ order_items : "dibeli"
    products ||--o{ reviews : "diulas"
    products ||--o{ wishlists : "disukai"

    product_variants ||--o{ carts : "dipilih"
    product_variants ||--o{ order_items : "dipesan"

    vouchers ||--o{ transactions : "memotong"
    transactions ||--o{ orders : "dipecah (order splitting)"
    orders ||--o{ order_items : "berisi"
    order_items ||--o| reviews : "1 ulasan per item"
    conversations ||--o{ messages : "berisi"
```

### Daftar Lengkap Tabel & Perannya

| No | Nama Tabel | Kolom Kunci & Catatan Penting | Fungsi |
| :-: | :--- | :--- | :--- |
| 1 | `users` | `username`, `email`, `phone`, `google_id`, `role` (`buyer`/`seller`/`admin`), `is_verified`, `is_active` | Data seluruh pengguna & hak akses |
| 2 | `otp_verifications` | `user_id`, `code` (hash 255 char), `type` (`email`/`phone`/`reset_pass`), `attempts`, `expires_at`, `is_used` | Penyimpanan kode OTP terenkripsi & anti brute-force |
| 3 | `user_addresses` | `label`, `recipient_name`, `phone`, `full_address`, `province_name`, `city_name`, `district_name`, `village_name`, `postal_code`, `landmark`, `latitude`, `longitude`, `is_default` | Buku alamat pembeli + koordinat hitung ongkir Haversine |
| 4 | `stores` | `user_id` (unique), `store_name`, `logo_url`, `address`, `latitude`, `longitude`, `bank_name`, `bank_account`, `balance` (escrow), `status`, `rejection_reason` | Profil toko penjual, titik asal kirim, dan saldo escrow |
| 5 | `categories` | `name`, `slug` | Kategori produk global dikelola Super Admin |
| 6 | `products` | `store_id`, `category_id`, `name`, `price`, `stock`, `weight_gram`, `image_url`, `is_active` + fulltext index | Katalog produk penjual |
| 7 | `product_images` | `product_id`, `image_url`, `sort_order` | Galeri foto tambahan produk (hingga 5 foto per upload) |
| 8 | `product_variants` | `product_id`, `color`, `size`, `price`, `stock`, `image_url` | Varian warna & ukuran dengan harga, stok, dan foto masing-masing |
| 9 | `carts` | `user_id`, `product_id`, `variant_id`, `quantity`, `is_selected` | Keranjang belanja (mendukung beda varian dari produk yang sama) |
| 10 | `vouchers` | `code`, `discount_type` (`fixed`/`percent`), `discount_value`, `max_discount`, `min_purchase`, `quota`, `used_count`, `valid_until`, `is_active` | Kode promo diskon platform |
| 11 | `transactions` | `invoice_number`, `user_id`, `voucher_id`, `voucher_code_snapshot`, `total_product_price`, `total_shipping_cost`, `discount_amount`, `grand_total`, `payment_method`, `payment_status`, `payment_reference`, `payment_details` (JSON), `expires_at`, `paid_at` | Transaksi induk 1x checkout |
| 12 | `orders` | `transaction_id`, `store_id`, `address_snapshot` (JSON + layanan kirim), `shipping_cost`, `distance_km`, `subtotal`, `buyer_note`, `cancel_reason`, `tracking_number`, `courier`, `order_status`, `shipped_at`, `completed_at` | Sub-pesanan terpisah per toko (*Order Splitting*) |
| 13 | `order_items` | `order_id`, `product_id`, `variant_id`, `product_name_snapshot`, `variant_snapshot`, `image_snapshot`, `price_snapshot`, `quantity`, `weight_snapshot` | Snapshot barang saat dibeli (immutability jika harga/produk berubah) |
| 14 | `withdrawals` | `store_id`, `amount`, `bank_account`, `status` (`pending`/`approved`/`rejected`), `admin_note`, `processed_at` | Riwayat & antrean penarikan saldo penjual |
| 15 | `reviews` | `user_id`, `product_id`, `order_item_id` (unique), `rating` (1–5), `comment` | Ulasan pembeli terverifikasi |
| 16 | `wishlists` | `user_id`, `product_id` (unique pair) | Daftar produk favorit pembeli |
| 17 | `conversations` | `buyer_id`, `store_id` (unique pair), `last_message_at` | Ruang percakapan pembeli ↔ toko |
| 18 | `messages` | `conversation_id`, `sender_id`, `product_id`, `body`, `read_at` | Pesan chat + tautan produk opsional |
| 19 | `notifications` | `id` (UUID), `notifiable_type`, `notifiable_id`, `data` (JSON), `read_at` | Notifikasi in-app (ikon lonceng) |
| 20 | Tabel Sistem Laravel | `sessions`, `cache`, `cache_locks`, `jobs`, `failed_jobs`, `password_reset_tokens`, `personal_access_tokens` | Manajemen sesi, cache wilayah, antrean, dan token Sanctum |

### Alur Pergerakan Data di Database
1. **Registrasi & Verifikasi:** Insert ke `users` (`is_verified=false`) → insert hash OTP ke `otp_verifications` → setelah cocok, `otp_verifications.is_used=true` dan `users.is_verified=true`. (Jika lewat Google OAuth, langsung `is_verified=true` dengan `google_id`.)
2. **Belanja & Keranjang:** Insert/update `carts` dengan `(user_id, product_id, variant_id, quantity)`.
3. **Checkout Atomik:**
   - `SELECT ... FOR UPDATE` pada `products`, `product_variants`, dan `vouchers`.
   - Insert 1 baris di `transactions` (`payment_status='pending'`).
   - Insert $N$ baris di `orders` (1 per toko, `order_status='unpaid'`) dengan JSON `address_snapshot`.
   - Insert baris di `order_items` dengan snapshot nama, varian, harga, berat, dan gambar.
   - `DECREMENT` `products.stock` & `product_variants.stock`, `INCREMENT` `vouchers.used_count`, lalu `DELETE` item terkait di `carts`.
4. **Pembayaran Sukses vs Gagal/Expired:**
   - **Lunas (`paid`):** `transactions.payment_status='paid'`, semua `orders.order_status='processed'`, insert notifikasi ke `notifications` untuk Pembeli & semua Penjual terkait.
   - **Gagal / Batal / Kedaluwarsa (`failed`/`cancelled`/`expired`):** `orders.order_status='cancelled'`, `INCREMENT` kembali `products.stock` & `product_variants.stock`, `DECREMENT` `vouchers.used_count`.
5. **Pengiriman & Escrow:**
   - Penjual input resi → `orders.order_status='shipped'`, `shipped_at=now()`.
   - Pembeli klik **Pesanan Diterima** (atau otomatis setelah 7 hari via `orders:auto-complete`) → `orders.order_status='completed'`, `INCREMENT stores.balance` sebesar `orders.subtotal`.
6. **Penarikan Saldo (`Withdraw`):**
   - Penjual mengajukan tarik dana → `DECREMENT stores.balance` secara atomik + insert `withdrawals` (`status='pending'`).
   - Admin `approved` → `withdrawals.status='approved'`. Jika Admin `rejected` → `withdrawals.status='rejected'` + `INCREMENT` kembali `stores.balance`.

---

## 5. Alur Web (User Journey & Flowchart)

```mermaid
flowchart TD
    Start([Pengunjung Buka PasarKita]) --> Catalog[Jelajahi Katalog, Cari & Filter]
    Catalog --> Detail[Detail Produk: Lightbox Zoom, Pilih Warna/Ukuran, Estimasi Ongkir]
    Detail --> AuthCheck{Sudah Login?}
    AuthCheck -- Belum --> Auth[Login / Daftar OTP Email / Google OAuth]
    Auth --> Detail
    AuthCheck -- Sudah --> Cart[Tambah Keranjang / Beli Langsung]
    Cart --> Checkout[Checkout: Pilih Alamat 2-Arah, Layanan Hemat/Reguler/Express, Voucher, Metode Bayar]
    Checkout --> Pay[Halaman Bayar: Midtrans Sandbox VA/QRIS/GoPay]
    Pay -- Bayar Sukses / Cek Status / Webhook --> Processed[Status: Diproses Penjual]
    Pay -- Batal / Expired 24 Jam --> Rollback[Rollback Stok Produk, Varian & Voucher]
    Processed --> Ship[Penjual Input Kurir & Resi -> Status: Dikirim]
    Processed -- Penjual Batalkan --> Rollback
    Ship --> Confirm[Pembeli Klik Pesanan Diterima / Otomatis 7 Hari]
    Confirm --> Escrow[Status: Selesai -> Saldo Escrow Masuk ke Toko]
    Escrow --> Review[Pembeli Tulis Rating & Ulasan]
    Escrow --> Withdraw[Penjual Ajukan Tarik Saldo -> Approval Super Admin]
```

### Alur Per Peran
1. **Pembeli:** Daftar/Masuk → Lengkapi Alamat (Peta + Wilayah 2-Arah) → Pilih Produk & Varian → Keranjang → Checkout (Order Splitting) → Bayar Midtrans → Pantau Resi → Unduh Invoice PDF → Konfirmasi Terima → Tulis Ulasan / Chat / Wishlist.
2. **Penjual:** Daftar sebagai Pembeli → Ajukan Buka Toko (`/become-seller`) → Tunggu Approval Admin → Masuk Dashboard Penjual (`/seller/dashboard`) → Kelola Produk & Varian → Proses Pesanan & Input Resi → Pantau Laporan PDF/Excel → Tarik Saldo Escrow.
3. **Super Admin:** Login (`admin`) → Masuk Panel Gelap (`/admin/dashboard`) → Review & Approve Penjual Baru → Kelola Kategori & Voucher → Pantau Transaksi Global & Ekspor Laporan → Proses Approval Withdraw → Moderasi User & Produk.

---

## 6. Alur Source Code (Request Lifecycle Laravel)

```mermaid
flowchart LR
    Browser[Browser / API Client] --> Entry[public/index.php]
    Entry --> Boot[bootstrap/app.php & AppServiceProvider]
    Boot --> Routes[routes/web.php & routes/api.php]
    Routes --> MW[Middleware: auth, otp.verified, role, seller.approved, throttle]
    MW --> Ctrl[Controllers: Web / Seller / Admin / Api]
    Ctrl --> Svc[Service Layer: Checkout, Payment, Shipping, Order, Otp, Report, Xlsx]
    Svc --> Model[Eloquent Models -> MySQL InnoDB]
    Ctrl --> View[Blade Views + Tailwind v4 + Alpine.js / JSON Response]
    View --> Browser
```

**Pola Arsitektur yang Dipakai:**
- **MVC + Service Layer Pattern:** Controller dijaga tetap tipis (validasi request & routing respons), sedangkan logika bisnis krusial (transaksi atomik checkout, Haversine ongkir, signature Midtrans, hash OTP, rollback stok, dan ekspor Excel) dipusatkan di `app/Services/` agar dapat dipakai ulang oleh **Web Controller**, **API Controller**, maupun **Console Scheduler** tanpa duplikasi kode.
- **Snapshot Immutability:** Data yang bisa berubah di masa depan (alamat pembeli, nama produk, varian, harga, berat, foto, dan kode voucher) disalin sebagai *snapshot* saat checkout agar riwayat transaksi dan invoice tetap akurat selamanya.

---

## 7. Penjelasan Lengkap Setiap File & Baris Kode

Di bawah ini adalah pemetaan lengkap seluruh file kode sumber **PasarKita** beserta jumlah baris, fungsi utama, dan rincian baris method/blok pentingnya.

### 7.1 Konfigurasi Root, Build, Deployment & CI

| File | Baris | Penjelasan Per Bagian / Baris |
| :--- | :-: | :--- |
| `composer.json` | 95L | **L8–L16:** Dependensi utama PHP (`laravel/framework ^12.0`, `sanctum`, `socialite`, `midtrans-php`, `laravel-dompdf`). **L17–L24:** Dependensi testing (`phpunit`, `faker`, `mockery`). **L25–L34:** Autoload PSR-4 `App\` dan file helper global `app/helpers.php`. **L81–L85:** Pin `platform.php` ke `8.2.12` untuk kompatibilitas XAMPP Windows. |
| `package.json` | 25L | **L5–L8:** Script Vite `build` & `dev`. **L9–L16:** Dev dependencies (`tailwindcss ^4.0`, `@tailwindcss/vite`, `vite ^7.0.7`, `axios`). **L17–L21:** Runtime JS frontend (`alpinejs`, `leaflet`, `qrcode`). |
| `vite.config.js` | 18L | **L1–L18:** Menghubungkan `laravel-vite-plugin` dengan `@tailwindcss/vite`, menetapkan entry point `resources/css/app.css` dan `resources/js/app.js`. |
| `phpunit.xml` | 43L | **L7–L14:** Definisi test suite `Unit` dan `Feature`. **L20–L42:** Isolasi environment testing: paksa `DB_DATABASE=db_marketplace_test`, `MAIL_MAILER=array`, `GOOGLE_SANDBOX=true`, `OTP_PHONE_DRIVER=simulation`, dan kosongkan `MIDTRANS_SERVER_KEY` agar test tidak menyentuh API live atau database dev. |
| `nixpacks.toml` | 28L | **L1–L14 (`[phases.setup]`):** Instalasi PHP 8.2 + ekstensi (`pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`, `gd`, `bcmath`, `intl`), Composer, dan Node 20 di Railway. **L16–L20 (`[phases.install]`):** `composer install --no-dev` & `npm ci`. **L22–L24 (`[phases.build]`):** `npm run build`. **L26–L28 (`[start]`):** Jalankan `storage:link`, `migrate --force`, cache config/route/view, dan `php artisan serve --host=0.0.0.0 --port=${PORT:-8080}`. |
| `railway.json` | 11L | **L1–L11:** Mengarahkan Railway memakai builder `NIXPACKS`, healthcheck pada `/up`, dan auto-restart maksimal 5 kali jika gagal. |
| `.github/workflows/security.yml` | 38L | **L1–L9:** Trigger CI pada `push`/`pull_request` ke `main`/`master`. **L11–L28 (`trivy`):** Menjalankan `aquasecurity/trivy-action` (di-pin SHA 40-karakter) untuk scan CVE, secret, dan misconfig. **L30–L38 (`semgrep`):** Menjalankan container `semgrep/semgrep` untuk SAST otomatis. |

### 7.2 Bootstrap, Config, Routes & Lokalisasi Bahasa Indonesia

| File | Baris | Penjelasan Per Bagian / Baris |
| :--- | :-: | :--- |
| `bootstrap/app.php` | 36L | **L8–L14:** Mendaftarkan file routing `web.php`, `api.php`, `console.php`, serta endpoint healthcheck `/up`. **L15–L33:** Mengaktifkan `trustProxies('*')` (HTTPS Railway), mendaftarkan alias middleware (`role`, `seller.approved`, `otp.verified`), mengecualikan `/api/payments/webhook` dari CSRF, dan mengatur redirect login per role. **L34–L36:** Mengembalikan respons JSON otomatis untuk path `api/*`. |
| `bootstrap/providers.php` | 7L | **L1–L7:** Mendaftarkan `AppServiceProvider`. |
| `config/marketplace.php` | 37L | **L4–L14:** Pengaturan OTP (`otp_debug_toast`, `otp_phone_driver`, `otp_max_attempts=5`, `otp_expiry_minutes=5`, `otp_resend_seconds=60`) & guard simulasi Google/Payment. **L16–L23:** Tarif ongkir Haversine (`shipping_base_rate=500`, `shipping_min_cost=5000`), daftar layanan (`hemat` 0.85×, `reguler` 1.0×, `express` 1.45×). **L25–L36:** Batas bayar 24 jam, auto-selesai 7 hari, minimal withdraw Rp10.000, dan daftar 5 metode bayar (`va_bca`, `va_bni`, `va_bri`, `qris`, `ewallet_gopay`). |
| `config/services.php` | 67L | **L35–L66:** Konfigurasi kredensial pihak ketiga (`google`, `midtrans`, `fonnte`, `wablas`, `twilio`) yang dibaca dari `.env`. |
| `config/{app,auth,cache,database,filesystems,logging,mail,queue,sanctum,session}.php` | Standar Laravel | Konfigurasi inti Laravel 12 (koneksi MySQL, SMTP mail, driver session/cache database, Sanctum token, disk `public`). |
| `routes/web.php` | 193L | **L25–L45:** Rute publik katalog, produk, toko, dan proxy `/location/*` (search, reverse, ip, provinces–villages). **L46–L69:** Rute guest (login, register, OTP, forgot/reset password, Google OAuth) dengan rate limiter `throttle`. **L70–L76:** Logout & notifikasi lonceng. **L78–L124:** Rute Pelanggan (`role:buyer,seller`): profil, buku alamat, keranjang, checkout, pembayaran & Invoice PDF, pesanan, ulasan, wishlist, chat, buka toko. **L126–L157:** Rute Penjual (`/seller/*`, middleware `role:seller` + `seller.approved`). **L159–L193:** Rute Super Admin (`/admin/*`, middleware `role:admin`). |
| `routes/api.php` | 100L | **L13–L21:** Endpoint publik `/api/auth/*` (register, google, verify-otp, login, forgot/reset password). **L23–L29:** Katalog publik & webhook Midtrans `/api/payments/webhook`. **L31–L65:** Endpoint Sanctum untuk alamat, metode bayar, keranjang, checkout, pesanan, dan ajukan toko. **L67–L81:** API Penjual (`/api/seller/*`). **L83–L100:** API Super Admin (`/api/admin/*`). |
| `routes/console.php` | 9L | **L6–L8:** Mendaftarkan jadwal otomatis `transactions:expire` setiap 5 menit (`everyFiveMinutes()`) dan `orders:auto-complete` setiap hari (`daily()`). |
| `lang/id/{validation,auth,pagination}.php` | 173L total | Terjemahan penuh pesan validasi form, autentikasi gagal, dan paginasi ke Bahasa Indonesia. |

### 7.3 Console Commands, Middleware, Mail, Notifications, Provider & Helper

| File | Baris | Penjelasan Per Baris / Method |
| :--- | :-: | :--- |
| `app/Console/Commands/ExpireTransactionsCommand.php` | 37L | **L19–L36 (`handle`):** Mencari transaksi `pending` dengan `expires_at <= now()`, memanggil `PaymentService::markFailed($trx, 'expired')` untuk membatalkan sub-pesanan dan mengembalikan stok produk, stok varian, serta kuota voucher. |
| `app/Console/Commands/AutoCompleteOrdersCommand.php` | 35L | **L16–L34 (`handle`):** Mencari pesanan `shipped` lebih dari 7 hari lalu memanggil `OrderService::complete()` untuk menyelesaikan pesanan dan mencairkan saldo escrow ke toko. |
| `app/Http/Middleware/RoleMiddleware.php` | 32L | **L14–L31 (`handle`):** Memverifikasi login, status akun `is_active`, serta kecocokan role user terhadap rute; otomatis mengarahkan Admin yang mencoba mengakses halaman belanja ke dashboard admin dan menolak role tidak sah dengan `403`. |
| `app/Http/Middleware/EnsureOtpVerified.php` | 42L | **L13–L41 (`handle`):** Memastikan akun sudah terverifikasi (`is_verified=true`) dan aktif; jika belum, mengalihkan ke `/verify-otp` (web) atau mengembalikan `403` JSON (API). |
| `app/Http/Middleware/EnsureApprovedSeller.php` | 32L | **L12–L31 (`handle`):** Memastikan penjual memiliki toko berstatus `approved` sebelum mengakses `/seller/*`; jika masih `pending`/`rejected`/`suspended`, diarahkan ke `/become-seller`. |
| `app/Mail/OtpMail.php` | 29L | **L16–L28:** Mailable Laravel yang merender template email `emails.otp` dengan subjek dinamis (Verifikasi Akun vs Reset Password). |
| `app/Mail/Transport/BrevoTransport.php` | 133L | **L20–L95 (`doSend`):** Custom Symfony/Laravel Mail Transport untuk mengirim email lewat **Brevo API v3 (`POST https://api.brevo.com/v3/smtp/email`)** pada port HTTPS `443` agar lolos blokir port SMTP Railway. **L97–L132:** Helper pemformatan penerima (`to`, `cc`, `bcc`, `replyTo`) dan ekstraksi body HTML/teks. |
| `app/Notifications/MarketplaceNotification.php` | 85L | **L18–L42 (`__construct`, `sendSafely`):** Pengiriman notifikasi aman agar gangguan email tidak menggagalkan transaksi. **L44–L62 (`resolveMailer`, `via`):** Menyimpan ke channel `database` (ikon lonceng) dan opsional `mail` (otomatis memilih `brevo` jika `BREVO_API_KEY` terisi). **L64–L84 (`toMail`, `toArray`):** Format payload email & in-app. |
| `app/Providers/AppServiceProvider.php` | 35L | **L18–L34 (`boot`):** Memaksa skema `https` saat `production`, mendaftarkan driver mail kustom `Mail::extend('brevo', ...)`, mengatur pagination kustom, dan mengatur locale `Carbon` ke `'id'`. |
| `app/helpers.php` | 23L | **L4–L10 (`rupiah`):** Format angka ke mata uang `Rp 100.000`. **L12–L22 (`status_badge`):** Mapping status transaksi/pesanan/toko ke kelas warna Tailwind badge. |

### 7.4 Service Layer (`app/Services/` — Inti Logika Bisnis)

| File | Baris | Penjelasan Per Baris / Method |
| :--- | :-: | :--- |
| `app/Services/ShippingService.php` | 68L | **L13–L24 (`distanceKm`):** Menghitung jarak garis lurus 2 koordinat menggunakan rumus **Haversine** ($R = 6371\text{ km}$). **L27–L30 (`billableKg`):** Pembulatan berat ke atas per 1.000 gram, minimal 1 kg. **L32–L38 (`normalizeService`):** Validasi kode layanan (`hemat`/`reguler`/`express`). **L40–L51 (`cost`):** Rumus `jarak × tarif × kg × pengali layanan`, dibulatkan ke kelipatan Rp100 dengan lantai minimal Rp5.000. **L54–L67 (`options`):** Menghasilkan daftar 3 paket pengiriman beserta estimasi hari & biayanya. |
| `app/Services/CheckoutService.php` | 308L | **L25–L36 (`selectedItems`):** Mengambil item keranjang terpilih beserta relasi `product.store` & `variant`. **L44–L142 (`preview`):** Mengelompokkan keranjang per toko, memvalidasi stok produk/varian & self-purchase, menghitung ongkir tiap layanan, mengecek kelayakan & kuota voucher 1x per user, dan mengembalikan ringkasan JSON checkout. **L144–L150 (`voucherAlreadyUsedByUser`):** Proteksi 1x pakai voucher per akun. **L159–L307 (`checkout`):** Transaksi DB atomik (`lockForUpdate` pada `products`, `product_variants`, dan `vouchers`), membuat 1 `Transaction` + $N$ `Order` (Order Splitting) + `OrderItem` snapshot, memotong stok produk & varian, menghapus keranjang, lalu memanggil `PaymentService::createCharge()`. |
| `app/Services/PaymentService.php` | 298L | **L23–L37:** Cek mode Midtrans aktif, guard simulasi (mati otomatis di production), dan inisialisasi `Midtrans\Config`. **L39–L45 (`methods`):** Daftar metode bayar. **L47–L115 (`createCharge`):** Menembak **Midtrans Core API** (`CoreApi::charge`) untuk VA BCA/BNI/BRI, QRIS, atau GoPay; otomatis fallback ke simulasi lokal jika key kosong. **L118–L149 (`syncStatus`):** Sinkronisasi status langsung ke `Midtrans\Transaction::status()` (tombol *Cek Status Pembayaran*). **L152–L187 (`markPaid`):** Transaksi lunas → seluruh sub-pesanan jadi `processed` + kirim notifikasi ke Pembeli & Penjual. **L193–L251 (`markFailed`):** Rollback stok produk, stok varian, dan kuota voucher + memanggil `Midtrans\Transaction::cancel()`. **L253–L297 (`simulate`, `verifySignature`, `applyMidtransStatus`, `handleNotification`):** Verifikasi SHA-512 webhook & pemetaan status Midtrans. |
| `app/Services/OrderService.php` | 141L | **L18–L25 (`cancel`):** Pembatalan oleh pembeli saat `unpaid` (mendelegasikan ke `PaymentService::markFailed`). **L28–L47 (`complete`):** Konfirmasi terima barang → status `completed` + `lockForUpdate` mencairkan `subtotal` escrow ke `stores.balance` + notifikasi penjual. **L50–L70 (`ship`):** Penjual kirim pesanan (`processed → shipped`) wajib nomor resi + notifikasi pembeli. **L73–L91 (`updateTracking`):** Koreksi kurir/resi saat status `shipped`. **L94–L140 (`cancelBySeller`):** Pembatalan oleh penjual saat `processed` dengan alasan + rollback stok produk & varian secara atomik. |
| `app/Services/OtpService.php` | 142L | **L26–L82 (`send`):** Mematikan OTP lama, membuat kode 6 digit acak, menyimpan `Hash::make($code)` di `otp_verifications`, lalu mengirim via `Mail::to()->send(new OtpMail)` (Brevo SMTP) atau `WhatsAppService` (HP). **L85–L127 (`verify`):** Verifikasi hash OTP (atau Twilio Verify), mencatat `attempts`, dan mengunci otomatis jika salah 5 kali. **L129–L141 (`maskDestination`):** Menyamarkan alamat email/HP di UI verifikasi. |
| `app/Services/WhatsAppService.php` | 157L | **L14–L28 (`activeDriver`):** Membaca driver OTP HP (`simulation`, `fonnte`, `wablas`, `twilio`). **L30–L41 (`toInternational`):** Konversi `08...` → `628...`. **L43–L132 (`sendOtp`):** Pengiriman OTP sesuai driver aktif. **L134–L156 (`verifyTwilioCode`):** Verifikasi kode via Twilio Verify API jika driver Twilio diaktifkan. |
| `app/Services/SalesReportService.php` | 65L | **L16–L31 (`range`):** Menghitung rentang tanggal untuk filter harian, bulanan, tahunan, dan kustom. **L33–L64 (`report`):** Mengagregasi pesanan valid (`processed`/`shipped`/`completed`), menghitung omzet, total item, dan data grafik penjualan per hari. |
| `app/Services/XlsxExporter.php` | 128L | **L18–L114 (`generate`):** Membangun file Excel `.xlsx` valid berformat OpenXML menggunakan `ZipArchive` (tanpa package eksternal), lengkap dengan styling header dan auto-width kolom. **L116–L127 (`colLetter`):** Konversi indeks kolom ke huruf Excel (`A`, `B`, ..., `AA`). |

### 7.5 Eloquent Models (`app/Models/`)

| File | Baris | Penjelasan Method & Relasi Per Baris |
| :--- | :-: | :--- |
| `app/Models/User.php` | 132L | **L28–L35 (`casts`):** Hash password otomatis & cast boolean. **L37–L75:** Relasi `addresses`, `defaultAddress`, `store`, `carts`, `transactions`, `otps`, `wishlists`, `reviews`. **L77–L87 (`unreadChatCount`):** Hitung pesan chat belum dibaca. **L89–L103:** Helper `isAdmin()`, `isSeller()`, `displayName()`. **L105–L126 (`findByIdentifier`, `normalizePhone`):** Pencarian login fleksibel (username/email/HP) & normalisasi format HP Indonesia (`+62`/`62` → `08`). **L128–L131 (`cartCount`):** Total kuantitas keranjang. |
| `app/Models/UserAddress.php` | 74L | **L16–L28:** Cast koordinat float & relasi `user()`. **L30–L50 (`regionSummary`, `shortLocation`):** Format ringkas wilayah (Kelurahan, Kec., Kota, Provinsi, Kode Pos). **L52–L73 (`snapshot`):** Membuat array JSON alamat lengkap + patokan kurir untuk disimpan permanen di `orders.address_snapshot`. |
| `app/Models/Store.php` | 70L | **L16–L44:** Cast koordinat & saldo escrow, relasi `user`, `products`, `orders`, `withdrawals`. **L46–L69 (`city`, `initials`, `logo`, `conversations`):** Ekstraksi kota toko (null-safe), inisial avatar, resolver URL logo, dan relasi chat toko. |
| `app/Models/Category.php` | 16L | **L12–L15:** Relasi `products()`. |
| `app/Models/Product.php` | 127L | **L19–L65:** Cast harga/stok/berat & relasi `store`, `category`, `orderItems`, `images`, `variants`, `reviews`, `wishlists`. **L67–L80 (`gallery`):** Menggabungkan foto utama, foto galeri, dan foto varian tanpa duplikat. **L83–L96 (`syncFromVariants`):** Menyinkronkan total stok & harga mulai dari semua varian. **L98–L126 (`scopeVisible`, `resolveImage`, `soldCount`):** Filter produk aktif milik toko approved, resolver gambar lokal/storage, dan hitung jumlah terjual. |
| `app/Models/ProductImage.php` | 23L | **L14–L22:** Relasi `product()` & accessor `image`. |
| `app/Models/ProductVariant.php` | 53L | **L14–L52:** Cast harga/stok, relasi `product()`, resolver `image()`, dan helper `label()` (`Warna: ... · Ukuran: ...`). |
| `app/Models/Cart.php` | 49L | **L12–L33:** Relasi `user`, `product`, `variant`. **L35–L48 (`unitPrice`, `availableStock`, `displayImage`):** Memilih harga, stok, dan foto dari varian jika ada, atau fallback ke produk induk. |
| `app/Models/Voucher.php` | 71L | **L14–L31:** Cast & sisa kuota `remaining()`. **L33–L49 (`validationError`):** Cek aktif, kadaluarsa, kuota, dan minimal belanja. **L51–L70 (`calculateDiscount`, `label`):** Hitung potongan `fixed` atau `percent` (dengan `max_discount`). |
| `app/Models/Transaction.php` | 85L | **L17–L43:** Cast `payment_details` array & relasi `user`, `voucher`, `orders`. **L45–L64:** Label metode bayar & status Indonesia. **L66–L84 (`generateInvoiceNumber`, `invoiceSlug`, `findBySlug`):** Generator nomor invoice `INV/YYYYMMDD/XXXXXXXX` dan konversi aman URL (`INV-YYYYMMDD-XXXXXXXX`). |
| `app/Models/Order.php` | 68L | **L16–L41:** Cast `address_snapshot` array & relasi `transaction`, `store`, `items`. **L43–L67 (`statusLabels`, `statusLabel`, `orderCode`, `totalWeight`):** Label status pesanan, kode `ORD-000001`, dan total berat gram. |
| `app/Models/OrderItem.php` | 56L | **L18–L45:** Relasi `order`, `product`, `variant`, `review`. **L47–L55 (`lineTotal`, `image`):** Hitung subtotal baris & resolver foto snapshot. |
| `app/Models/OtpVerification.php` | 27L | **L14–L26:** Cast `expires_at`/`is_used`/`attempts` & relasi `user()`. |
| `app/Models/Withdrawal.php` | 36L | **L14–L35:** Cast `amount`/`processed_at`, relasi `store()`, dan label status penarikan. |
| `app/Models/Review.php` | 31L | **L12–L30:** Cast `rating` & relasi `user`, `product`, `orderItem`. |
| `app/Models/Wishlist.php` | 23L | **L14–L22:** Relasi `user()` & `product()`. |
| `app/Models/Conversation.php` | 51L | **L14–L50:** Relasi `buyer`, `store`, `messages`, `latestMessage`, hitung pesan belum dibaca (`unreadCountFor`), dan pengecekan peserta (`involves`). |
| `app/Models/Message.php` | 33L | **L14–L32:** Relasi `conversation`, `sender`, `product`. |

### 7.6 Controllers — Publik, Autentikasi & Pembeli (`app/Http/Controllers/`)

| File | Baris | Penjelasan Method Per Baris |
| :--- | :-: | :--- |
| `HomeController.php` | 136L | **L16–L79 (`index`):** Katalog utama dengan pencarian (nama/deskripsi/toko), filter harga/kota/stok/kategori, sorting, produk terlaris, voucher hero, dan wishlist user. **L81–L119 (`show`):** Detail produk + galeri + varian + ulasan + kalkulasi estimasi ongkir ke alamat utama pembeli. **L121–L135 (`store`):** Halaman etalase toko. |
| `LocationController.php` | 272L | **L51–L90 (`search`):** Proxy Nominatim search Indonesia + fallback daftar kota lokal. **L92–L148 (`reverse`, `extractComponents`):** Reverse geocoding koordinat ke alamat + ekstraksi struktur `province`, `city`, `district`, `village`, dan `postcode` 5 digit. **L150–L199 (`ip`):** Fallback geolokasi lewat IP publik (`ip-api.com` / `ipwho.is`). **L201–L271 (`provinces`, `regencies`, `districts`, `villages`, `fetchRegions`, `formatRegionName`):** Proxy API wilayah Indonesia dengan cache 24 jam + formatting Title Case (`DKI`, `DI`, dll.). |
| `Auth/LoginController.php` | 68L | **L16–L20 (`show`):** Halaman login. **L22–L49 (`login`):** Login fleksibel via username/email/HP, cek password, cek akun aktif & terverifikasi OTP. **L51–L67 (`logout`, `redirectAfterLogin`):** Hapus sesi & arahkan Admin ke panel admin / user ke beranda. |
| `Auth/RegisterController.php` | 78L | **L17–L21 (`show`):** Halaman daftar. **L23–L77 (`store`):** Normalisasi HP, hapus otomatis akun unverified lama dengan identifier sama, validasi input, buat akun, lalu kirim OTP via `OtpService`. |
| `Auth/OtpController.php` | 96L | **L19–L49 (`pendingUser`, `show`):** Menampilkan halaman input OTP 6 digit dengan alamat tersamar & timer kirim ulang. **L51–L71 (`verify`):** Memverifikasi OTP, menandai `is_verified=true`, dan otomatis login. **L73–L95 (`resend`):** Kirim ulang OTP dengan cooldown 60 detik. |
| `Auth/ForgotPasswordController.php` | 111L | **L19–L47 (`show`, `sendOtp`):** Form lupa password & kirim OTP reset. **L49–L88 (`showReset`, `resend`):** Halaman input OTP + password baru & kirim ulang OTP. **L90–L110 (`reset`):** Verifikasi OTP lalu simpan password baru. |
| `Auth/GoogleController.php` | 141L | **L18–L26 (`configured`, `sandboxEnabled`):** Cek apakah kredensial Google OAuth terisi atau fallback sandbox (mati di production). **L28–L40 (`redirect`):** Redirect ke Google dengan `prompt=select_account`. **L42–L72 (`sandbox`, `sandboxLogin`):** Pemilih akun Google simulasi untuk dev/test. **L74–L140 (`callback`, `completeLogin`, `findOrCreateFromGoogle`):** Menangani callback Socialite, mencari/membuat akun dengan `is_verified=true` & `is_active=true`, lalu login. |
| `ProfileController.php` | 63L | **L16–L21 (`edit`):** Tampilkan profil, buku alamat, dan keamanan password. **L23–L44 (`update`):** Update biodata dengan normalisasi HP & `Rule::unique()->ignore((int) Auth::id())`. **L46–L62 (`password`):** Ubah atau buat password baru. |
| `AddressController.php` | 127L | **L14–L51 (`rules`, `messages`, `normalizeInput`):** Validasi alamat + wilayah administratif + kode pos 5 digit + normalisasi HP. **L53–L72 (`saveAddress`):** Simpan alamat & jaga tepat 1 alamat utama (`is_default`). **L74–L126 (`store`, `update`, `destroy`, `setDefault`, `back`):** CRUD alamat dengan pelacakan `editing_address_id` agar error membuka modal yang tepat. |
| `CartController.php` | 166L | **L17–L28 (`index`):** Daftar keranjang dikelompokkan per toko. **L31–L74 (`addToCart`):** Validasi produk aktif, proteksi self-purchase, resolusi varian warna/ukuran, dan cek stok varian. **L76–L99 (`store`):** Tambah keranjang atau mode **Beli Langsung (`buy_now`)**. **L101–L165 (`update`, `selectAll`, `destroy`):** Ubah kuantitas/centang (AJAX), pilih semua/per toko, dan hapus item. |
| `CheckoutController.php` | 102L | **L18–L45 (`index`):** Halaman checkout dengan daftar alamat, voucher aktif, metode bayar, dan ringkasan awal. **L47–L67 (`preview`):** Endpoint AJAX hitung ulang ongkir (berdasarkan alamat, layanan `hemat`/`reguler`/`express`, dan voucher). **L69–L101 (`store`):** Validasi & eksekusi `CheckoutService::checkout()`. |
| `PaymentController.php` | 83L | **L18–L43 (`findOwned`, `show`):** Menampilkan instruksi bayar VA/QRIS/GoPay + auto-expire jika lewat 24 jam. **L45–L54 (`invoicePdf`):** Mengunduh bukti transaksi dalam format **PDF** (DomPDF). **L56–L82 (`checkStatus`, `simulate`):** Sinkronisasi status ke Midtrans API & simulasi pembayaran lokal (non-production). |
| `OrderController.php` | 61L | **L16–L31 (`index`):** Daftar pesanan pembeli dengan filter status & tab counter. **L33–L44 (`authorizeOrder`, `show`):** Detail pesanan, timeline, resi, dan ulasan. **L46–L60 (`cancel`, `confirm`):** Batalkan pesanan `unpaid` & konfirmasi terima barang (`completed` + cairkan escrow). |
| `ReviewController.php` | 55L | **L14–L54 (`store`):** Menyimpan ulasan bintang 1–5 khusus untuk item dari pesanan milik sendiri yang sudah `completed` (maksimal 1 ulasan per `order_item_id`). |
| `WishlistController.php` | 49L | **L14–L27 (`index`):** Daftar produk favorit pembeli. **L29–L48 (`toggle`):** Tambah/hapus wishlist (mendukung AJAX JSON maupun form POST). |
| `ChatController.php` | 147L | **L17–L46 (`index`):** Inbox chat (berfungsi untuk pembeli maupun penjual). **L48–L67 (`start`):** Memulai/membuka percakapan dengan toko (bisa menyertakan referensi produk). **L69–L87 (`messages`):** Polling JSON pesan baru + tandai telah dibaca. **L89–L146 (`send`, `formatMessage`):** Kirim pesan baru & format respons JSON. |
| `NotificationController.php` | 28L | **L10–L27 (`read`, `readAll`):** Menandai notifikasi lonceng sebagai dibaca lalu mengarahkan ke URL tujuan. |
| `BecomeSellerController.php` | 73L | **L16–L38 (`create`, `rules`):** Form pengajuan buka toko & aturan validasi. **L40–L72 (`store`):** Menyimpan/mengajukan ulang toko berstatus `pending` + mengirim notifikasi ke seluruh Super Admin. |

### 7.7 Controllers — Penjual (`app/Http/Controllers/Seller/`) & Super Admin (`app/Http/Controllers/Admin/`)

| File | Baris | Penjelasan Method Per Baris |
| :--- | :-: | :--- |
| `Seller/DashboardController.php` | 50L | **L12–L49 (`index`):** Statistik toko (saldo escrow, omzet bulan ini, pesanan perlu dikirim, stok menipis) & data grafik penjualan 7 hari. |
| `Seller/ProductController.php` | 240L | **L21–L42 (`rules`):** Validasi produk, galeri maks 5 foto, dan array `variants.*`. **L44–L65 (`own`, `index`):** Filter daftar produk milik toko sendiri. **L67–L124 (`create`, `store`, `edit`, `update`):** CRUD produk atomik beserta upload foto utama, galeri, dan sinkronisasi varian. **L126–L191 (`validateProduct`, `syncVariants`):** Validasi minimal warna/ukuran pada tiap varian, simpan/hapus varian, dan sinkronkan total stok & harga. **L193–L239 (`destroyImage`, `storeGallery`, `toggle`, `destroy`, `deleteImage`):** Kelola foto galeri & status aktif produk. |
| `Seller/OrderController.php` | 94L | **L20–L55 (`own`, `index`, `show`):** Daftar & detail pesanan masuk milik toko (menjaga privasi akun pembeli). **L57–L93 (`ship`, `updateTracking`, `cancel`):** Input resi wajib, koreksi resi, dan batalkan pesanan `processed` dengan alasan + rollback stok. |
| `Seller/ReportController.php` | 72L | **L18–L38 (`build`, `index`):** Tampilkan laporan penjualan per periode (`daily`/`monthly`/`yearly`/`custom`). **L39–L71 (`export`):** Ekspor laporan penjualan toko ke **PDF** atau **Excel (`.xlsx`)**. |
| `Seller/BalanceController.php` | 72L | **L19–L33 (`index`):** Tampilkan saldo escrow & riwayat penarikan. **L35–L71 (`requestWithdrawal`, `withdraw`):** Pemotongan saldo atomik (`lockForUpdate`) + pencatatan pengajuan withdraw & notifikasi Super Admin. |
| `Seller/SettingController.php` | 47L | **L16–L46 (`edit`, `update`):** Ubah nama toko (`Rule::unique()->ignore((int) $storeId)`), deskripsi, alamat, titik peta, rekening bank, dan upload logo toko. |
| `Admin/DashboardController.php` | 45L | **L16–L44 (`index`):** Ringkasan platform: total GMV, jumlah transaksi lunas, user, toko aktif/pending, withdraw pending, dan transaksi terbaru. |
| `Admin/SellerController.php` | 76L | **L16–L31 (`index`):** Daftar toko dengan filter status (`pending`/`approved`/`rejected`/`suspended`). **L33–L75 (`review`, `reviewAction`, `suspend`):** Approve toko (otomatis upgrade role menjadi `seller`) atau tolak dengan alasan + notifikasi, serta suspend/aktifkan toko. |
| `Admin/CategoryController.php` | 56L | **L16–L55 (`index`, `validated`, `store`, `update`, `destroy`):** CRUD kategori global + proteksi hapus kategori yang masih dipakai produk. |
| `Admin/VoucherController.php` | 71L | **L15–L70 (`index`, `validated`, `store`, `update`, `toggle`, `destroy`):** CRUD & toggle aktif voucher promo platform. |
| `Admin/TransactionController.php` | 89L | **L16–L34 (`index`):** Monitoring seluruh transaksi platform dengan filter status/pencarian/tanggal. **L36–L88 (`export`, `show`):** Ekspor transaksi global ke **PDF** / **Excel (`.xlsx`)** dan detail transaksi induk + sub-pesanan. |
| `Admin/WithdrawalController.php` | 76L | **L16–L30 (`index`):** Antrean penarikan dana penjual. **L32–L75 (`process`, `update`):** Approve atau reject withdraw (`lockForUpdate` — otomatis mengembalikan saldo ke toko jika ditolak) + kirim notifikasi. |
| `Admin/UserController.php` | 45L | **L14–L44 (`index`, `toggle`):** Daftar pengguna & tombol nonaktifkan/aktifkan akun (melindungi akun admin agar tidak menonaktifkan diri sendiri). |
| `Admin/ProductController.php` | 40L | **L15–L39 (`index`, `toggle`):** Moderasi seluruh produk di platform (nonaktifkan/aktifkan produk bermasalah). |

### 7.8 Controllers — REST API (`app/Http/Controllers/Api/`)

| File | Baris | Penjelasan Method Per Baris |
| :--- | :-: | :--- |
| `Api/AuthController.php` | 168L | **L19–L167:** Endpoint JSON `register`, `google`, `verifyOtp` (blokir tipe `reset_pass`), `login` (menerbitkan token Sanctum), `forgotPassword`, `resetPassword`, dan `logout`. |
| `Api/CatalogController.php` | 45L | **L13–L44:** Endpoint publik `categories`, `products` (search/filter/paginate), dan `showProduct` (memuat toko, kategori, dan `variants`). |
| `Api/AddressController.php` | 48L | **L13–L47:** CRUD buku alamat via API dengan normalisasi nomor HP. |
| `Api/CartController.php` | 87L | **L14–L86:** Keranjang grouped per toko + dukungan `variant_id`, `variant_label`, `unitPrice()`, dan `availableStock()`. |
| `Api/CheckoutController.php` | 113L | **L21–L112:** `preview`, `store` (checkout), `showTransaction`, `orders`, `cancelOrder`, `confirmOrder`, dan `applyStore` (ajukan toko). |
| `Api/PaymentController.php` | 67L | **L15–L66:** `methods`, `webhook` (verifikasi signature SHA-512 Midtrans), `status` (sinkronisasi Midtrans), dan `simulate`. |
| `Api/SellerController.php` | 182L | **L25–L181:** Endpoint lengkap penjual: `products`, `storeProduct`, `updateProduct`, `destroyProduct`, `orders` (dengan penyaringan privasi pembeli), `shipOrder`, `reports`, `exportReport`, `withdrawals`, dan `requestWithdrawal`. |
| `Api/AdminController.php` | 117L | **L20–L116:** Endpoint lengkap Super Admin: `sellers`, `reviewSeller`, CRUD kategori & voucher, `transactions`, dan `updateWithdrawal`. |

### 7.9 Database Migrations, Factories & Seeders (`database/`)

| File | Baris | Penjelasan Isi Per Baris |
| :--- | :-: | :--- |
| `migrations/0001_01_01_000000_create_users_table.php` | 42L | **L9–L35:** Membuat tabel `users` (termasuk `username`, `phone`, `google_id`, `role`, `is_verified`, `is_active`), `password_reset_tokens`, dan `sessions`. |
| `migrations/0001_01_01_000001_create_cache_table.php` | 35L | Membuat tabel `cache` dan `cache_locks`. |
| `migrations/0001_01_01_000002_create_jobs_table.php` | 57L | Membuat tabel antrean `jobs`, `job_batches`, dan `failed_jobs`. |
| `migrations/2026_01_01_000001_create_marketplace_tables.php` | 192L | **L17–L175:** Membuat 11 tabel inti marketplace (`otp_verifications`, `user_addresses`, `stores`, `categories`, `products`, `carts`, `vouchers`, `transactions`, `orders`, `order_items`, `withdrawals`) lengkap dengan foreign key & index. |
| `migrations/2026_01_02_000001_add_marketplace_enhancements.php` | 121L | **L9–L96:** Menambah hash OTP & `attempts`, `stores.logo_url` & `rejection_reason`, `transactions.voucher_code_snapshot`, `orders.buyer_note` & `cancel_reason`, serta tabel `product_images`, `notifications`, `reviews`, `wishlists`, `conversations`, dan `messages`. |
| `migrations/2026_01_03_000001_add_region_fields_to_user_addresses.php` | 30L | Menambah kolom wilayah Indonesia terstruktur (`province_name`, `city_name`, `district_name`, `village_name`, `postal_code`, `landmark`) pada `user_addresses`. |
| `migrations/2026_01_04_000001_create_product_variants_table.php` | 57L | Membuat tabel `product_variants`, memperbarui indeks `carts` untuk `variant_id`, serta menambah `variant_id` & `variant_snapshot` pada `order_items`. |
| `migrations/2026_12_14_015120_create_personal_access_tokens_table.php` | 33L | Membuat tabel token Sanctum (`personal_access_tokens`). |
| `seeders/DatabaseSeeder.php` | 281L | **L22–L280 (`run`):** Mengisi data awal lengkap: 1 Admin (`admin`), 2 Penjual aktif (`tokojaya`, `batiknusantara`), 1 Penjual pending (`siti`), 1 Pembeli (`budi`) + 2 alamat, 5 kategori, 10 produk + foto studio + varian warna/ukuran, 2 voucher (`HEMAT20K`, `DISKON10`), 4 transaksi riwayat (7 sub-pesanan), 3 ulasan, 2 wishlist, dan 1 percakapan chat. |
| `seeders/ProductVariantSeeder.php` | 61L | **L12–L60 (`run`):** Seeder idempoten khusus mengisi contoh varian warna & ukuran pada produk demo yang sudah ada tanpa menghapus data lain. |
| `factories/UserFactory.php` | 45L | Factory generator data dummy `User` untuk pengujian. |

### 7.10 Frontend — Stylesheet, JavaScript & Seluruh Blade Views (`resources/`)

#### A. CSS & JavaScript

| File | Baris | Penjelasan Per Bagian / Baris |
| :--- | :-: | :--- |
| `resources/css/app.css` | 186L | **L1–L8:** Import Tailwind CSS v4 & `@source` direktori Blade/JS/PHP. **L17–L32 (`@theme`):** Token font `Plus Jakarta Sans`, palet warna (`#FFFFFF`, `#F7F4EE`, `#2E5A44`, `#1E3F2F`, `#8B5E3C`, `#1C1917`), dan shadow. **L41–L120 (`@layer components`):** Kelas utilitas `.card`, `.auth-card`, `.btn` + shimmer sweep `.btn-primary::after`, `.input` + halo fokus & getar error, `.badge`, `.voucher-ticket`, `.table-base`, `.tab`. **L122–L186:** Pin kustom Leaflet (`.map-pin`), scrollbar tipis, dan seluruh `@keyframes` animasi (`toast-in`, `rise-in`, `float-slow`, `float-reverse`, `orb-drift`, `wave-hand`, `field-shake`, stagger delay, `prefers-reduced-motion`). |
| `resources/js/bootstrap.js` | 4L | **L1–L4:** Mengonfigurasi Axios global dengan header `X-Requested-With: XMLHttpRequest` agar otomatis membawa token CSRF Laravel. |
| `resources/js/app.js` | 585L | **L1–L11:** Import Leaflet CSS/JS, Alpine.js, `qrcode`, dan helper `window.rupiah()`. **L13–L27:** Alpine global store `toast` (notifikasi melayang) & `cart` (counter keranjang). **L28–L222 (`mapPicker`):** Peta Leaflet interaktif, pin draggable, reverse geocoding, auto-fill alamat & kode pos, live autocomplete (debounce 400ms), fallback geolokasi IP, dan sinkronisasi 2-arah dengan dropdown wilayah. **L224–L405 (`regionPicker`):** Dropdown berjenjang Provinsi → Kota/Kab → Kecamatan → Kelurahan dengan pencocokan nama pintar (`normRegion`, `findBestRegion`) untuk sinkron 2-arah bersama peta. **L407–L496 (`cartPage`):** State keranjang (checkbox per toko/semua, tambah/kurang qty via AJAX, hapus item). **L498–L550 (`checkoutPage`):** State checkout (ganti alamat, pilih layanan `hemat`/`reguler`/`express` per toko, apply/hapus voucher, hitung ulang total via AJAX). **L552–L585 (`countdown`, `qrBox`):** Hitung mundur batas waktu bayar 24 jam & render SVG QR Code dari string QRIS Midtrans. |

#### B. Layouts, Partials & Komponen Reusable (`resources/views/components/` & `partials/`)

| File | Baris | Fungsi & Bagian Penting |
| :--- | :-: | :--- |
| `components/layouts/app.blade.php` | 137L | Layout utama Pembeli/Publik: navbar sticky `#FFFFFF` (logo, search bar, tombol wishlist, chat + badge unread, lonceng notifikasi, keranjang + badge count, dropdown akun), slot konten `#F7F4EE`, dan footer. |
| `components/layouts/auth.blade.php` | 121L | Layout split-screen Autentikasi: panel kiri hijau gradien `#1A3929 → #2E5A44` dengan 6 kartu produk melayang + bayangan watermark logo; panel kanan `#F7F4EE` bertekstur + header mini mobile + kartu `auth-card` berpita gradien. |
| `components/layouts/seller.blade.php` | 86L | Layout Dashboard Penjual: sidebar terang `#FFFFFF` (Dashboard, Produk, Pesanan, Laporan, Saldo & Tarik, Pengaturan Toko, Chat) + tombol cepat kembali belanja + notifikasi lonceng. |
| `components/layouts/admin.blade.php` | 99L | Layout Panel Super Admin: sidebar gelap kontras `#1C1917` (Dashboard, Verifikasi Penjual, Kategori, Voucher, Transaksi, Penarikan Saldo, Pengguna, Produk) + notifikasi lonceng. |
| `components/logo.blade.php` | 7L | Menampilkan ikon logo `public/images/logo-icon.png` + teks `PasarKita` (adaptif tema terang/gelap). |
| `components/logo-watermark.blade.php` | 27L | Siluet vektor SVG transparan logo PasarKita untuk bayangan latar halaman Auth & Hero. |
| `components/icon.blade.php` | 67L | Pustaka 40+ ikon SVG Heroicons + logo Google berwarna (termasuk `download`, `cart`, `truck`, `map-pin`, `bell`, `chat`, dll.). |
| `components/product-card.blade.php` | 53L | Kartu produk katalog `#FFFFFF` dengan spring hover lift, tombol wishlist AJAX, badge Terlaris/Sisa stok/Stok habis, harga, rating, kota, dan nama toko. |
| `components/map-picker.blade.php` | 74L | Widget peta Leaflet dengan live autocomplete pencarian, tombol *Lokasi Saya* (GPS + IP fallback), 8 pintasan kota cepat, tampilan koordinat, dan tombol *Isi ke alamat*. |
| `components/region-picker.blade.php` | 81L | Komponen dropdown berjenjang Provinsi → Kota → Kecamatan → Kelurahan + Kode Pos + Patokan opsional, dipakai di alamat pembeli dan form toko penjual. |
| `components/modal.blade.php` | 21L | Dialog modal reusable berbasis Alpine event `open-modal` dengan backdrop blur & tutup `Esc`. |
| `components/notification-bell.blade.php` | 49L | Dropdown lonceng notifikasi in-app + counter belum dibaca + tombol *Tandai semua dibaca*. |
| `components/empty-state.blade.php` | 13L | Tampilan status kosong (empty state) yang rapi untuk keranjang, wishlist, pesanan, dll. |
| `components/status-badge.blade.php` | 5L | Komponen badge status warna otomatis memakai helper `status_badge()`. |
| `partials/head.blade.php` | 11L | Meta charset, viewport, CSRF token, cart-count, title, favicon `logo-icon.png`, font Plus Jakarta Sans, dan directive `@vite`. |
| `partials/toast.blade.php` | 24L | Container notifikasi toast melayang (sukses/error) dari session flash maupun Alpine `$store.toast`. |
| `partials/address-form.blade.php` | 121L | Form tambah/ubah alamat lengkap memakai `<x-region-picker>` & `<x-map-picker>` + penanganan error modal edit (`editing_address_id`). |
| `vendor/pagination/marketplace.blade.php` | 35L | Template paginasi kustom bertema warna primary `#2E5A44`. |
| `emails/otp.blade.php` | 20L | Template HTML email kode OTP 6 digit yang dikirim via Brevo SMTP. |
| `errors/{layout,403,404,419,500}.blade.php` | 39L total | Halaman error kustom bertema PasarKita (akses ditolak, halaman tidak ditemukan, sesi kedaluwarsa, gangguan server). |

#### C. Halaman Auth, Pembeli, Penjual & Super Admin (`resources/views/`)

| Kelompok | File | Baris | Fungsi Halaman |
| :--- | :--- | :-: | :--- |
| **Auth** | `auth/login.blade.php` | 65L | Form login fleksibel (username/email/HP), ikon fokus reaktif, show/hide password, tombol submit spinner, dan tombol **Masuk dengan Google**. |
| **Auth** | `auth/register.blade.php` | 145L | Form daftar dengan sliding pill **Email ↔ Nomor HP**, indikator kekuatan password 4 bar real-time, cek kecocokan password live, dan tombol **Daftar dengan Google**. |
| **Auth** | `auth/verify-otp.blade.php` | 46L | Input 6 digit kode OTP + timer hitung mundur kirim ulang 60 detik. |
| **Auth** | `auth/forgot-password.blade.php` & `reset-password.blade.php` | 12L & 34L | Permintaan OTP reset password & form simpan password baru. |
| **Auth** | `auth/google-sandbox.blade.php` | 56L | Simulasi pemilih akun Google khusus environment lokal/testing. |
| **Pembeli** | `home.blade.php` | 131L | Banner Hero (watermark logo + kartu salin voucher), strip kategori, panel filter lanjutan (harga/kota/stok/sort), dan grid produk. |
| **Pembeli** | `products/show.blade.php` | 423L | **L1–L170:** Galeri multi-foto + **Modal Lightbox Zoom (1.5x)** & navigasi keyboard. **L171–L280:** Info produk, pemilih **Varian Warna & Ukuran** interaktif, deskripsi, dan kartu toko + Chat. **L281–L360:** Kotak beli (qty dinamis, tombol Keranjang/Beli Langsung, estimasi ongkir ke alamat utama). **L361–L423:** Ulasan pembeli & produk terkait. |
| **Pembeli** | `stores/show.blade.php` | 42L | Profil etalase toko penjual + tombol chat & daftar produk toko. |
| **Pembeli** | `profile/index.blade.php` | 171L | 3 tab: Biodata Diri, Buku Alamat (tambah/ubah/hapus/utama dengan modal), dan Keamanan Password. |
| **Pembeli** | `cart/index.blade.php` | 98L | Keranjang dikelompokkan per toko, badge varian warna/ukuran, ubah qty/centang AJAX, dan ringkasan subtotal. |
| **Pembeli** | `checkout/index.blade.php` | 216L | Pilih/tambah/ubah alamat langsung, daftar barang per toko + catatan pembeli + **pilihan layanan Hemat/Reguler/Express**, input/klik voucher, pilih metode bayar, dan ringkasan grand total. |
| **Pembeli** | `payment/show.blade.php` & `invoice-pdf.blade.php` | 231L & 112L | Halaman pembayaran (countdown 24 jam, salin VA Midtrans, QRIS SVG, tombol *Cek Status Pembayaran*, tombol **Unduh Invoice PDF**, rincian sub-pesanan) + template PDF resmi. |
| **Pembeli** | `orders/index.blade.php` & `orders/show.blade.php` | 93L & 205L | Daftar pesanan (tab status) + detail pesanan (timeline 4 tahap, alamat, layanan kirim, salin resi, badge varian, tombol batalkan/terima barang, dan form ulasan bintang 1–5). |
| **Pembeli** | `wishlist/index.blade.php` & `chat/index.blade.php` | 24L & 177L | Daftar produk wishlist & antarmuka chat 2-kolom dengan polling otomatis tiap 4 detik. |
| **Penjual** | `seller/apply.blade.php` | 97L | Form pengajuan buka toko (dengan wilayah & peta 2-arah), tampilan status pending/suspended, dan alasan penolakan jika ditolak. |
| **Penjual** | `seller/dashboard.blade.php` | 144L | 4 kartu KPI toko, grafik batang penjualan 7 hari, pesanan terbaru, dan peringatan stok menipis. |
| **Penjual** | `seller/products/index.blade.php` & `form.blade.php` | 86L & 233L | Tabel produk penjual (filter/toggle/hapus) & form tambah/ubah produk lengkap dengan **Varian Warna & Ukuran**, foto utama, dan galeri maks 5 foto. |
| **Penjual** | `seller/orders/index.blade.php` & `show.blade.php` | 96L & 145L | Antrean pesanan masuk + detail pesanan (privasi pembeli terjaga, badge varian, cetak label, input/ubah resi, dan batalkan pesanan dengan alasan). |
| **Penjual** | `seller/reports/{index,pdf,excel}.blade.php` | 125L / 89L / 34L | Filter laporan penjualan (harian/bulanan/tahunan/kustom) + tombol ekspor PDF & `.xlsx`. |
| **Penjual** | `seller/balance.blade.php` & `settings.blade.php` | 121L & 71L | Saldo escrow + form ajukan withdraw & pengaturan profil/logo/rekening/peta wilayah 2-arah toko. |
| **Admin** | `admin/dashboard.blade.php` | 140L | Monitoring GMV platform, statistik user/toko/withdraw, dan transaksi terbaru. |
| **Admin** | `admin/sellers.blade.php` | 122L | Review pengajuan toko + modal preview peta lokasi + modal alasan penolakan + tombol suspend. |
| **Admin** | `admin/categories.blade.php` & `vouchers.blade.php` | 81L & 163L | CRUD kategori global & CRUD voucher diskon (fixed/percent, kuota, masa berlaku). |
| **Admin** | `admin/transactions/{index,show,pdf}.blade.php` | 79L / 73L / 65L | Monitoring transaksi global, detail order splitting, dan ekspor laporan PDF/Excel. |
| **Admin** | `admin/withdrawals.blade.php`, `users.blade.php`, `products.blade.php` | 86L / 71L / 60L | Approval/penolakan withdraw (auto-refund saldo), moderasi akun pengguna, dan moderasi produk. |

### 7.11 Automated Tests (`tests/`)

| File | Baris | Cakupan Pengujian (14 Test, 216 Assertions) |
| :--- | :-: | :--- |
| `tests/Unit/ExampleTest.php` | 16L | Sanity check unit test dasar. |
| `tests/Feature/ExampleTest.php` | 20L | Memastikan `/` merespons `HTTP 200`. |
| `tests/Feature/MarketplaceTest.php` | 601L | **L28:** Rumus Haversine & pembulatan berat. **L45:** Render seluruh halaman Guest/Buyer/Seller/Admin + guard RBAC. **L104:** Registrasi, OTP, dan login fleksibel via API. **L134:** Proteksi self-purchase. **L146:** Multi-vendor checkout, order splitting, voucher, escrow, withdraw & refund saat ditolak. **L213:** Stock rollback saat transaksi expired via scheduler. **L242:** Approval seller & upgrade role. **L257:** Alur penuh REST API, privasi data pembeli, immutability snapshot, dan validasi signature webhook Midtrans. **L331:** Google OAuth sandbox & endpoint lokasi. **L355:** Hardening OTP (hash + lockout 5x), `buy_now`, voucher 1x/user, seller cancel/tracking, export PDF/XLSX, review, wishlist, chat, filter lanjutan. **L477:** Alamat wilayah Indonesia, normalisasi HP, estimasi ongkir produk, lightbox foto, layanan Hemat/Reguler/Express, dan unduh Invoice PDF. **L538:** Varian warna & ukuran (CRUD penjual, 2 varian berbeda di keranjang, pemotongan & rollback stok per varian). |

---

## 8. Cara Instalasi, Penggunaan & Pengujian

### 8.1 Akses Versi Online (Railway)
- **URL Aplikasi:** `https://pasarkita-marketplace-production.up.railway.app`
- **Isi contoh varian warna & ukuran (sekali di Railway Console):**
  ```bash
  php artisan db:seed --class=ProductVariantSeeder --force
  ```

### 8.2 Menjalankan di Komputer Lokal (Windows / XAMPP)
1. Nyalakan **MySQL** di XAMPP Control Panel dan pastikan database `db_marketplace` serta `db_marketplace_test` sudah dibuat.
2. Masuk ke folder project lalu jalankan instalasi (cukup sekali):
   ```bash
   cd "f:\Tugas Ecom\marketplace"
   composer install
   npm install
   cp .env.example .env
   php artisan key:generate
   php artisan migrate --seed
   php artisan storage:link
   npm run build
   ```
3. Jalankan aplikasi di 2 terminal terpisah:
   ```bash
   # Terminal 1 — Web server lokal (gunakan 127.0.0.1 agar cocok dengan Google OAuth)
   php artisan serve --host=127.0.0.1 --port=8000

   # Terminal 2 — Laravel Scheduler (expired transaksi & auto-complete pesanan)
   php artisan schedule:work
   ```
4. Buka **http://127.0.0.1:8000** di browser.

### 8.3 Akun Demo Bawaan Seeder (Password: `password`)

| Peran | Username | Akses & Kegunaan Demo |
| :--- | :--- | :--- |
| **Super Admin** | `admin` | Panel Super Admin (`/admin/dashboard`) — verifikasi toko, kategori, voucher, transaksi, withdraw |
| **Penjual 1** | `tokojaya` | Dashboard Penjual (`/seller/dashboard`) — Toko Elektronik Jaya (Jakarta) |
| **Penjual 2** | `batiknusantara` | Dashboard Penjual (`/seller/dashboard`) — Rumah Batik & Kopi Nusantara (Bandung) |
| **Penjual Pending** | `siti` | Akun pengajuan toko `pending` untuk demo persetujuan di Admin |
| **Pembeli** | `budi` | Berbelanja, alamat tersimpan, riwayat pesanan, chat, wishlist *(atau daftar akun baru dengan Gmail/Google asli)* |

**Kode Voucher Demo:** `HEMAT20K` (potongan Rp20.000, min. belanja Rp150.000) dan `DISKON10` (diskon 10% maks. Rp50.000, min. belanja Rp100.000).

### 8.4 Panduan Penggunaan Singkat Per Alur
1. **Belanja & Uji Pembayaran Midtrans Sandbox Asli:**
   - Login sebagai pembeli (`budi` atau akun Google/Email Anda) → buka produk (mis. *Kemeja Batik*) → klik foto untuk mencoba **Lightbox Zoom** → pilih **Warna** & **Ukuran** → klik **Tambah ke Keranjang** atau **Beli Langsung**.
   - Di halaman **Checkout**, pilih/tambah alamat (coba geser pin peta → Provinsi hingga Kode Pos terisi otomatis), pilih layanan **Hemat / Reguler / Express**, klik voucher `HEMAT20K`, pilih **BCA Virtual Account**, lalu klik **Bayar Sekarang**.
   - Salin **Nomor VA Midtrans** yang muncul → buka simulator resmi **https://simulator.sandbox.midtrans.com/** → pilih **Virtual Account → BCA** → tempel VA → klik **Inquire → Pay**.
   - Kembali ke halaman pembayaran PasarKita → klik **Cek Status Pembayaran** (atau tunggu webhook otomatis di Railway) → status berubah **Lunas** dan tombol **Unduh Invoice PDF** muncul!
2. **Proses Pengiriman & Pencairan Escrow (Penjual):**
   - Login sebagai penjual (`tokojaya` / `batiknusantara`) → menu **Pesanan Masuk** → buka pesanan berstatus *Diproses* → pilih kurir & masukkan nomor resi (min. 6 karakter) → klik **Tandai Dikirim**.
   - Login kembali sebagai pembeli → buka **Pesanan Saya** → klik **Pesanan Diterima** → tulis ulasan bintang 1–5 → saldo otomatis cair ke menu **Saldo & Tarik** milik penjual.
3. **Pengelolaan Platform (Super Admin):**
   - Login sebagai `admin` → tinjau pengajuan penjual di **Verifikasi Penjual**, setujui/tolak penarikan saldo di **Penarikan Saldo**, atau ekspor seluruh transaksi ke **PDF / Excel (`.xlsx`)** di menu **Transaksi**.

### 8.5 Menjalankan Pengujian & Audit Keamanan
```bash
# 1. Jalankan 14 Automated Tests (PHPUnit)
php artisan test

# 2. Jalankan Security Scan Terintegrasi (Trivy CVE/Secret + Semgrep SAST)
powershell -ExecutionPolicy Bypass -File "C:\Users\H4mm._\.agents\skills\security-scanner\scripts\scan.ps1" -TargetPath "f:\Tugas Ecom\marketplace" -Mode all
```

---

## 9. Daftar Lengkap Endpoint REST API (`/api/*`)

Seluruh endpoint terproteksi menggunakan Header `Authorization: Bearer <sanctum_token>` dan `Accept: application/json`.

| Kelompok | Method | Endpoint | Akses | Fungsi |
| :--- | :-: | :--- | :--- | :--- |
| **Auth** | `POST` | `/api/auth/register` | Publik (`throttle:5,1`) | Registrasi akun baru + kirim OTP |
| **Auth** | `POST` | `/api/auth/google` | Publik (`throttle:10,1`) | Login/Daftar via akun Google |
| **Auth** | `POST` | `/api/auth/verify-otp` | Publik (`throttle:10,1`) | Verifikasi OTP akun + terbitkan token Sanctum |
| **Auth** | `POST` | `/api/auth/login` | Publik (`throttle:10,1`) | Login fleksibel (`username`/`email`/`phone`) |
| **Auth** | `POST` | `/api/auth/forgot-password` | Publik (`throttle:5,1`) | Kirim OTP reset password |
| **Auth** | `POST` | `/api/auth/reset-password` | Publik (`throttle:10,1`) | Verifikasi OTP + ubah password baru |
| **Auth** | `GET` / `POST` | `/api/user`, `/api/auth/logout` | Sanctum | Profil user aktif & cabut token |
| **Katalog** | `GET` | `/api/categories`, `/api/products`, `/api/products/{id}` | Publik | Daftar kategori, katalog produk, & detail produk + varian |
| **Webhook** | `POST` | `/api/payments/webhook` | Midtrans (SHA-512) | Callback status pembayaran otomatis dari Midtrans |
| **Alamat** | `GET`/`POST`/`PUT`/`DELETE` | `/api/addresses`, `/api/addresses/{id}` | Sanctum | CRUD buku alamat pengguna |
| **Pembayaran** | `GET` / `POST` | `/api/payments/methods`, `/api/payments/{invoice}/status`, `/api/payments/simulate` | Sanctum | Daftar metode bayar, sinkronisasi Midtrans, & simulasi lokal |
| **Keranjang** | `GET`/`POST`/`PATCH`/`DELETE` | `/api/cart`, `/api/cart/{id}` | `buyer,seller` | Kelola keranjang grouped per toko + `variant_id` |
| **Checkout & Order** | `POST` / `GET` | `/api/checkout/preview`, `/api/checkout`, `/api/transactions/{invoice}`, `/api/orders`, `/api/orders/{id}/cancel`, `/api/orders/{id}/confirm` | `buyer,seller` | Preview ongkir/voucher, checkout atomik, pantau/batalkan/konfirmasi pesanan |
| **Buka Toko** | `POST` | `/api/stores/apply` | `buyer` | Pengajuan pembukaan toko baru |
| **Penjual** | `GET`/`POST`/`PUT`/`DELETE`/`PATCH` | `/api/seller/products`, `/api/seller/orders`, `/api/seller/orders/{id}/ship`, `/api/seller/reports`, `/api/seller/reports/export`, `/api/seller/withdrawals` | `seller` (`approved`) | Kelola produk, kirim pesanan + resi, laporan & ekspor, penarikan saldo |
| **Super Admin** | `GET`/`POST`/`PUT`/`DELETE`/`PATCH` | `/api/admin/sellers`, `/api/admin/sellers/{id}/review`, `/api/admin/categories`, `/api/admin/vouchers`, `/api/admin/transactions`, `/api/admin/withdrawals/{id}` | `admin` | Approval toko, CRUD kategori & voucher, monitoring transaksi, approval withdraw |

