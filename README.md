# LAFIÀ Beauty Clinic — Sistem Informasi Manajemen Pelayanan Klinik Berbasis Web

Aplikasi web manajemen pelayanan klinik kecantikan **LAFIÀ Beauty Clinic** yang dibangun menggunakan stack **Laravel + React (Inertia.js) + PostgreSQL**, mengikuti skema database [`lafia_database.sql`](database/sql/lafia_database.sql), [`lafia_seed.sql`](database/sql/lafia_seed.sql), diagram UML, serta prototipe UI/UX Desktop & Mobile.

---

## 1. Mengapa Stack Ini Dipilih?
Sesuai ketentuan proyek RPL (`Kasus Kelompok 6`):
- **Backend**: **Laravel (PHP 8.3)** — dipilih karena catatan implementasi pada `lafia_database.sql` secara eksplisit merujuk pada transaksi dan service di Laravel.
- **Frontend**: **React + Inertia.js + Vite (Vanilla CSS)** — memungkinkan komponen UI interaktif berbasis React tanpa perlu membangun REST API terpisah yang rumit, serta menjaga sistem desain LAFIÀ (`#F9F6F0`, `#6F7464`, `#7E6553`, *Playfair Display* & *Inter*) responsif untuk Desktop maupun Mobile.
- **Database**: **PostgreSQL 16** — menjalankan seluruh **17 tabel, 83 atribut, 19 relasi FK, partial unique index, check constraints, dan PL/pgSQL triggers** secara native.

---

## 2. Arsitektur & Fitur Utama

### A. Pengendalian Akses Berbasis Peran (RBAC — 5 Peran)
| Peran | Akses & Modul Utama |
|---|---|
| **Admin** | Dashboard operasional, Manajemen seluruh pengguna & hak akses (`Admin`, `Petugas Klinik`, `Dokter`, `Terapis`, `Pelanggan`), CRUD Treatment, Manajemen Jadwal Praktik, Reservasi & Antrean, Produk & Stok, Pesanan & Pengiriman, Verifikasi & Refund Pembayaran. |
| **Petugas Klinik** | Dashboard operasional, Manajemen data Pelanggan, Reservasi & Pemanggilan Antrean (`menunggu → dipanggil → dilayani → selesai / lewati`), Proses Pesanan & Pengiriman, Verifikasi Pembayaran. |
| **Dokter** | `Jadwal Saya` (khusus pasien milik dokter bersangkutan), `Rekam Medis` (mengisi keluhan, diagnosis, catatan & melihat riwayat medis pasien sebelumnya). |
| **Terapis** | `Jadwal Saya` (khusus pelanggan milik terapis bersangkutan), `Catatan Tindakan` (mengisi jalannya tindakan, alat, reaksi kulit & melihat riwayat sebelumnya). |
| **Pelanggan** | Katalog Treatment, Pemilihan Slot Jadwal real-time, Pembayaran Sandbox (`QRIS`, `Transfer bank`, `Kartu debit`, `Tunai`), Pantau Nomor Antrean & Riwayat Kunjungan, Katalog Produk Skincare, Keranjang & Checkout (`Dikirim` / `Ambil di klinik`), Profil Saya. |

### B. Keamanan, Privasi & Keandalan Data
1. **Proteksi Double-Booking**: Kombinasi `lockForUpdate()` pada `ReservationService` dan partial unique index PostgreSQL `uq_reservations_active_schedule` memastikan 1 slot hanya dapat dipesan oleh 1 reservasi aktif; pembatalan otomatis melepaskan slot menjadi `tersedia`.
2. **Verifikasi Pembayaran di Backend (`PaymentGatewayService`)**: Status pembayaran tidak pernah dipercaya dari frontend. Nomor antrean (`A-001`, `A-002`, ...) dibuat secara atomik menggunakan `pg_advisory_xact_lock`, dan stok produk hanya dikurangi setelah backend memastikan pembayaran `lunas`.
3. **Konsistensi Profil PostgreSQL Trigger**: Trigger `trg_*_validate_profile` dan `trg_users_validate_role_change` melindungi integritas peran vs tabel profil (`customers`, `doctors`, `therapists`).
4. **Isolasi Data Klinis**: Dokter hanya dapat mengakses rekam medis pasien pada jadwalnya sendiri (`403 Forbidden` jika mencoba mengakses jadwal dokter lain), begitu pula Terapis dan Pelanggan.

---

## 3. Cara Menjalankan di Komputer Lokal (Panduan Langkah demi Langkah)

### Prasyarat
- **PHP 8.2+** beserta ekstensi `pdo_pgsql`, `pgsql`, `mbstring`, `xml`, `zip`, `curl`
- **Composer**
- **Node.js 20+** & **npm**
- **PostgreSQL 14+**

### Langkah Instalasi
```bash
# 1. Masuk ke direktori proyek
cd lafia-clinic

# 2. Salin konfigurasi environment dan sesuaikan kredensial PostgreSQL jika perlu
cp .env.example .env

# 3. Instal dependensi PHP & JavaScript
composer install
npm install

# 4. Generate application key
php artisan key:generate

# 5. Buat database PostgreSQL: lafia_clinic dan lafia_clinic_test
#    (pastikan user & password sesuai .env, default: user=lafia, password=lafia_secret)

# 6. Jalankan migrasi skema (dari database/sql/lafia_database.sql) + seeder data simulasi
php artisan migrate:fresh --seed

# 7. Build aset frontend React (atau gunakan `npm run dev` saat development)
npm run build

# 8. Jalankan server lokal
php artisan serve
```
Buka browser ke `http://127.0.0.1:8000`.

---

## 4. Akun Simulasi Demo (Data Sintetis)
Semua akun simulasi menggunakan kata sandi **`password123`** (di halaman Login tersedia tombol isi cepat untuk tiap peran):

| Peran | Nama | Email | Halaman Tujuan |
|---|---|---|---|
| **Pelanggan** | Nadia Putri | `nadia@email.com` | `/treatments` |
| **Admin** | Admin LAFIÀ | `admin@lafia.id` | `/admin/dashboard` |
| **Petugas Klinik** | Putri Handayani | `petugas@lafia.id` | `/admin/dashboard` |
| **Dokter** | dr. Amara Dewi | `amara@lafia.id` | `/dokter/jadwal` |
| **Dokter** | dr. Bima Pratama | `bima@lafia.id` | `/dokter/jadwal` |
| **Terapis** | Sinta Lestari | `sinta@lafia.id` | `/terapis/jadwal` |

---

## 5. Menjalankan Pengujian Otomatis (PHPUnit + PostgreSQL)
Pastikan database uji `lafia_clinic_test` sudah dibuat di PostgreSQL (sesuai `phpunit.xml`), lalu jalankan:
```bash
php artisan test --testdox
```
Seluruh test suite menguji:
- Registrasi, login & redirect per peran, serta proteksi RBAC `403` untuk semua 5 peran (`AuthAndRbacTest`).
- Alur reservasi treatment, pencegahan double-booking, simulasi Payment Gateway Sandbox berhasil/gagal, pembatalan, dan transisi antrean (`ReservationQueuePaymentFlowTest`).
- Validasi keranjang, aturan pengiriman kondisional `shipments`, pengurangan stok pasca-pembayaran lunas, serta pemulihan stok saat refund (`OrderInventoryAndShipmentFlowTest`).
- Penyimpanan rekam medis dokter, catatan tindakan terapis, serta pengujian langsung trigger & constraint PostgreSQL (`ClinicalRecordsAndDatabaseConstraintsTest`).
- Render seluruh halaman React/Inertia di 5 peran (`InertiaPagesRenderTest`).
