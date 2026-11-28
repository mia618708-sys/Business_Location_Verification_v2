# Panduan Instalasi & Setup Lokal — Business Location Verification v2

Dokumen ini berisi langkah lengkap untuk menjalankan project **Business Location Recovery & Field Verification System (v2)** di komputer lokal (Windows / macOS / Linux).

---

## 1. Prasyarat Sistem (Prerequisites)

Pastikan perangkat sudah terpasang software berikut:
1. **PHP >= 8.3** (direkomendasikan PHP 8.3 atau 8.4) dengan ekstensi aktif:
   - `pdo_sqlite` / `sqlite3` (untuk database SQLite default) atau `pdo_mysql` (jika pakai MySQL/MariaDB)
   - `zip` (wajib untuk fitur unduh Chrome Extension `.zip` dari dashboard)
   - `gd` / `mbstring` / `xml` / `fileinfo` / `openssl` (wajib untuk Laravel & Maatwebsite Excel)
2. **Composer** (`composer --version`)
3. **Node.js >= 18** dan **npm** (`node -v`, `npm -v`)
4. **Google Chrome / Chromium** (jika ingin menguji Chrome Extension *Palu Maps Scraper*)

---

## 2. Langkah Instalasi Cepat (Menggunakan SQLite — Direkomendasikan untuk Lokal)

Buka terminal / PowerShell di dalam folder root project (`Business_Location_Verification_v2`), lalu jalankan perintah berikut secara berurutan:

### Step 1: Install Dependency Backend & Frontend
```bash
composer install
npm install
```

### Step 2: Konfigurasi File Environment (`.env`)
- **Linux / macOS / Git Bash:**
  ```bash
  cp .env.example .env
  ```
- **Windows PowerShell:**
  ```powershell
  Copy-Item .env.example .env
  ```

Lalu generate application key:
```bash
php artisan key:generate
```

### Step 3: Siapkan File Database SQLite
Secara default `.env.example` menggunakan `DB_CONNECTION=sqlite`. Buat file kosong `database/database.sqlite`:
- **Linux / macOS / Git Bash:**
  ```bash
  touch database/database.sqlite
  ```
- **Windows PowerShell:**
  ```powershell
  New-Item -ItemType File -Path database/database.sqlite -Force
  ```

### Step 4: Jalankan Migrasi & Seeder Data Awal
```bash
php artisan migrate --seed
```
> **Opsional (Master Wilayah SLS Kota Palu Lengkap):**
> `DatabaseSeeder` menjalankan `AdminUserSeeder` (4 akun demo) dan `SampleBusinessDataSeeder` (impor contoh `DOCS/DRAFT_EXCEL_CONTOH.xlsx`).
> Untuk mengisi master data 8 Kecamatan & 46 Kelurahan Kota Palu ke tabel `sls`, jalankan juga:
> ```bash
> php artisan db:seed --class=PaluSlsMasterSeeder
> ```

### Step 5: Build Asset Frontend atau Jalankan Dev Server
Jalankan **2 terminal terpisah**:
- **Terminal 1 (Backend Laravel API + SPA):**
  ```bash
  php artisan serve
  ```
- **Terminal 2 (Frontend Vite HMR):**
  ```bash
  npm run dev
  ```
*(Atau jika hanya ingin menjalankan tanpa mode HMR, cukup jalankan `npm run build` sekali lalu `php artisan serve`.)*

### Step 6: Akses Aplikasi
Buka browser ke: **http://127.0.0.1:8000** (atau `http://localhost:8000`).

---

## 3. Opsi Menggunakan MySQL / Laragon / XAMPP

Jika ingin menggunakan MySQL alih-alih SQLite, ubah bagian database pada file `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=business_location_v2
DB_USERNAME=root
DB_PASSWORD=
```
Buat database `business_location_v2` terlebih dahulu di phpMyAdmin/MySQL, kemudian jalankan:
```bash
php artisan migrate --seed
php artisan db:seed --class=PaluSlsMasterSeeder
```

---

## 4. Akun Demo Default (Hasil Seeder)

Semua akun hasil `AdminUserSeeder` (atau perintah `php artisan users:reset-demo`) menggunakan password: **`password`**

| Role | Email | Password | Hak Akses Utama |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@palu.local` | `password` | Akses penuh seluruh modul + Manajemen User & Audit |
| **Supervisor** | `supervisor@palu.local` | `password` | View/Update usaha, Verifikasi, Duplikasi/Merge, Audit Log |
| **Operator** | `operator@palu.local` | `password` | View/Update usaha, Import Excel, Jalankan Scraper Bridge |
| **Field Officer** | `petugas@palu.local` | `password` | View usaha & Submit Verifikasi Lapangan |

---

## 5. Cara Pasang & Hubungkan Chrome Extension Lokal

1. Pastikan server lokal berjalan di `http://localhost:8000` atau `http://127.0.0.1:8000`.
2. Login ke web app sebagai **Admin** atau **Operator** (`operator@palu.local`).
3. Buka menu **Scraper Bridge** (`/scraper-assistant`):
   - Klik **Unduh Chrome Extension (.ZIP)** lalu ekstrak, **ATAU** langsung gunakan folder `extension/palu-maps-extension/`.
   - *(Catatan: Mengunduh dari menu Scraper Bridge otomatis mengganti placeholder URL server ke URL aplikasi yang sedang diakses).*
4. Buka Google Chrome -> kunjungi `chrome://extensions` -> aktifkan **Developer mode** (pojok kanan atas) -> klik **Load unpacked** -> pilih folder `palu-maps-extension`.
5. Kembali ke web menu **Scraper Bridge**, klik **Hubungkan Extension** untuk menghasilkan **Kode Pairing 8 karakter** (berlaku 5 menit, sekali pakai).
6. Klik ikon extension di toolbar Chrome:
   - Pastikan **Server URL** diisi `http://127.0.0.1:8000` (sesuai URL `php artisan serve`).
   - Masukkan **Nama Perangkat** dan **Kode Pairing**, lalu klik hubungkan.
7. Klik **Buka Google Maps** (`https://www.google.com/maps`). Widget **BPS Palu Scraper** akan muncul di pojok kanan bawah halaman Google Maps.

> **Catatan Teknis Penting (Hasil Audit Kode):**
> Pada file `extension/palu-maps-extension/content.js` baris 1380 saat ini tertulis `title_source: 'GOOGLE_MAPS_DOM'`, sedangkan backend `app/Http/Requests/SearchAssistant/IngestSearchObservationRequest.php` baris 34 memvalidasi `Rule::in(['google_maps_dom'])` (huruf kecil). Jika ingin menguji pengiriman hasil scraping langsung dari ekstensi ke `/api/v1/search-assistant/ingest`, ubah `'GOOGLE_MAPS_DOM'` menjadi `'google_maps_dom'` (atau buat validasi backend case-insensitive).

---

## 6. Perintah Artisan & Testing yang Berguna

- **Reset 4 akun demo:** `php artisan users:reset-demo`
- **Scan duplikat via CLI:** `php artisan duplicates:scan --threshold=40.0`
- **Hitung ulang skor duplikat:** `php artisan duplicates:rescore`
- **Rekonsiliasi data lokasi (dry-run / apply):** `php artisan locations:reconcile` atau `php artisan locations:reconcile --apply`
- **Perbaiki koordinat scraper ke pin Place:** `php artisan scraper:repair-coordinates --dry-run`
- **Jalankan test PHPUnit:** `php artisan test`
- **Jalankan test JavaScript (Extension & Frontend):** `node --test tests/js/*.test.mjs`
