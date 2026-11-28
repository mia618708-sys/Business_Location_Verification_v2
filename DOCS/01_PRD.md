# Product Requirements Document (PRD)
## Business Location Recovery System

**Status:** Draft v1.0  
**Platform:** Web Application  
**Backend:** Laravel 13  
**Frontend:** Vue 3 + TypeScript  
**Target pengguna:** Admin, Supervisor/Ketua, Operator Data, Petugas Lapangan/Viewer

---

## 1. Latar Belakang
Dalam proses pendataan usaha terdapat record yang berstatus **tidak ditemukan** oleh petugas. Status tersebut belum menjawab apakah usaha benar-benar sudah tidak ada, berpindah, berada di luar SLS asal, salah tercatat, atau sebenarnya masih ada tetapi tidak ditemukan saat kunjungan.

Sistem ini dibuat untuk membantu penelusuran ulang secara digital dengan menggunakan nama usaha, kode SLS, informasi wilayah, alamat historis, dan informasi lain yang tersedia. Sistem mencari kandidat lokasi pada Google Maps/Places dan provider daring lain, melakukan normalisasi serta pemeringkatan kandidat, lalu menampilkan hasil dalam tabel dan peta untuk verifikasi manusia.

## 2. Problem Statement
Saat ini proses pencarian ulang memiliki masalah:
- pencarian manual memakan waktu untuk ratusan/ribuan usaha;
- nama usaha sering tidak unik atau tidak konsisten;
- kode SLS hanya menunjukkan konteks awal dan usaha bisa berada di luar SLS tersebut;
- hasil pencarian daring dapat menghasilkan banyak kandidat;
- belum ada pencatatan confidence, alasan pemilihan kandidat, atau audit trail;
- potensi duplikasi antar-record sulit diketahui;
- petugas belum memiliki satu tampilan yang menghubungkan record, kandidat lokasi, peta, dan penanggung jawab wilayah.

## 3. Tujuan Produk
### 3.1 Tujuan utama
Meningkatkan kemampuan tim menemukan **kandidat lokasi aktual** untuk usaha yang sebelumnya `tidak_ditemukan`, sehingga petugas dapat melakukan verifikasi lapangan secara lebih terarah.

### 3.2 Outcome yang diharapkan
- menurunkan jumlah record tanpa petunjuk lokasi;
- mempercepat proses penelusuran dibanding pencarian manual satu per satu;
- menyediakan kandidat lokasi terurut berdasarkan tingkat keyakinan;
- mengidentifikasi usaha yang kemungkinan berada di luar SLS asal;
- menandai potensi record duplikat;
- menyediakan link navigasi langsung untuk petugas;
- mempertahankan jejak audit setiap keputusan/verifikasi.

## 4. Non-Goals / Out of Scope MVP
- tracking GPS realtime petugas;
- optimasi rute kunjungan multi-petugas;
- aplikasi mobile native;
- menghapus/merge record otomatis karena dugaan duplikat;
- menyatakan kandidat daring sebagai lokasi resmi tanpa verifikasi;
- scraping agresif terhadap layanan yang tidak mengizinkan otomatisasi;
- mengganti sistem pendataan utama.

## 5. Persona dan Role
### Admin
Mengelola user, master wilayah/SLS, master petugas, provider, konfigurasi, dan seluruh data.

### Supervisor/Ketua
Melihat dashboard, progress pencarian, kandidat, anomali, duplikat, serta hasil verifikasi.

### Operator Data
Import data, menjalankan batch search, meninjau kandidat, memperbaiki data, dan export hasil.

### Petugas Lapangan
Melihat record yang ditugaskan, membuka Maps/Direction, lalu mengisi hasil verifikasi.

## 6. User Journey Utama
1. Operator mengimport Excel record `tidak_ditemukan`.
2. Sistem memvalidasi dan membuat batch import.
3. Kode SLS di-resolve terhadap master wilayah.
4. Operator menjalankan pencarian untuk semua atau subset record.
5. Queue mengolah masing-masing record secara asynchronous.
6. Search engine menghasilkan beberapa query dari nama + wilayah.
7. Provider mengembalikan beberapa kandidat lokasi.
8. Matching engine menghitung score setiap kandidat.
9. Sistem menyimpan seluruh kandidat relevan dan memilih rekomendasi teratas.
10. UI menampilkan kandidat, alamat, jarak, confidence, alasan score, dan peta.
11. Kandidat di luar SLS tetap disimpan dan ditandai `OUTSIDE_SLS` bila relevan.
12. Jika beberapa source record mengarah ke external place yang sama, sistem menandai `POTENTIAL_DUPLICATE`.
13. Petugas membuka direction dan melakukan pengecekan lapangan.
14. Petugas/operator menetapkan `VERIFIED`, `REJECTED`, atau `NEEDS_REVIEW` dengan catatan.
15. Supervisor melihat rekap dan mengekspor hasil.

## 7. Scope MVP
### P0 - wajib
- login dan role-based access;
- import Excel;
- master wilayah/SLS;
- master petugas dan mapping petugas-SLS;
- daftar usaha tidak ditemukan;
- detail record;
- batch search berbasis queue;
- provider adapter untuk pencarian lokasi;
- penyimpanan multi-candidate;
- confidence score dan reason codes;
- map dan marker kandidat;
- link Google Maps/direction;
- status verifikasi;
- potential duplicate detection;
- filter/search/sort/pagination;
- export Excel hasil;
- audit log;
- dashboard progress.

### P1 - setelah MVP stabil
- multiple provider consensus;
- bulk verification workflow;
- dashboard heatmap anomali;
- retry policy cerdas;
- provider cost dashboard;
- notifikasi batch selesai/gagal;
- assignment per petugas;
- history perubahan lokasi.

### P2 - future
- assisted query generation berbasis model NLP/LLM dengan guardrails;
- clustering lokasi dan prioritas kunjungan;
- offline-friendly field verification;
- route planning;
- analytics kualitas pendataan per wilayah.

## 8. Functional Requirements Ringkas
### FR-01 Import
Sistem harus menerima `.xlsx`, melakukan mapping kolom, validasi preview, mendeteksi baris kosong, dan menghasilkan import report.

### FR-02 Record Management
Setiap record memiliki source identity, nama usaha, SLS, status awal, alamat awal jika ada, petugas, dan state pencarian.

### FR-03 SLS Resolution
Kode SLS dihubungkan ke master provinsi/kabupaten-kota/kecamatan/kelurahan/SLS/RT dan reference geometry/coordinate bila tersedia.

### FR-04 Search Query Generation
Sistem menghasilkan 3-8 query kandidat per record, mulai dari nama exact sampai variasi yang memasukkan wilayah administratif.

### FR-05 Provider Search
Pencarian berjalan melalui interface provider. Implementasi provider dapat berupa Google Places/Maps, mesin pencarian, OSM/provider geocoding, atau sumber publik lain yang legal.

### FR-06 Candidate Ranking
Kandidat diberi score 0-100 berdasarkan nama, wilayah, alamat, kategori, jarak, consensus provider, dan external identifier.

### FR-07 Geospatial Classification
Sistem menghitung jarak dari reference SLS dan memberi flag apakah kandidat berada di area asal, sekitar area, atau di luar area yang diharapkan.

### FR-08 Duplicate Detection
Bila beberapa source record mengarah ke external place ID/koordinat yang sama atau sangat dekat dengan nama sangat mirip, sistem membuat duplicate case untuk review.

### FR-09 Verification
Pengguna berwenang dapat menandai kandidat sebagai `VERIFIED`, `REJECTED`, `NEEDS_REVIEW`, atau `NOT_FOUND_AFTER_REVIEW`.

### FR-10 Map Interaction
Detail record menampilkan marker kandidat dan reference SLS bila tersedia. Tombol Direction membuka rute pada aplikasi peta.

### FR-11 Export
Export harus dapat menyertakan source data, hasil kandidat terpilih, koordinat, alamat, score, status, petugas, dan catatan verifikasi.

### FR-12 Audit Trail
Import, search, perubahan kandidat utama, verifikasi, dan edit data harus dicatat dengan user dan timestamp.

## 9. Model Status
### Search status
`NOT_SEARCHED`, `QUEUED`, `SEARCHING`, `COMPLETED`, `FAILED`, `NO_CANDIDATE`.

### Match status
`LOW_CONFIDENCE`, `POTENTIAL_MATCH`, `HIGH_CONFIDENCE`, `MULTIPLE_CANDIDATES`, `OUTSIDE_SLS`, `POTENTIAL_DUPLICATE`.

### Verification status
`UNVERIFIED`, `NEEDS_REVIEW`, `VERIFIED`, `REJECTED`, `NOT_FOUND_AFTER_REVIEW`.

## 10. Aturan Confidence Awal
Baseline yang dapat dikalibrasi:
- Name similarity: 35%
- Administrative area match: 20%
- Distance/proximity: 15%
- Address similarity: 10%
- Business/category compatibility: 10%
- Provider/external-ID consensus: 10%

Threshold awal:
- 85-100: High Confidence
- 65-84: Potential Match
- 40-64: Needs Review
- <40: Low Confidence

Score tidak boleh dijadikan keputusan final tanpa verifikasi manusia.

## 11. Dashboard
KPI minimum:
- total record;
- belum dicari;
- sedang diproses;
- ada kandidat;
- high confidence;
- outside SLS;
- potential duplicate;
- verified;
- rejected/not found;
- error provider/job.

## 12. Halaman
1. Login
2. Dashboard
3. Import Data
4. Business Records
5. Business Record Detail
6. Map Explorer
7. Search Batches / Job Monitor
8. Duplicate Review
9. Verification Queue
10. Master SLS
11. Master Petugas
12. Users & Roles
13. Audit Logs
14. Settings / Search Providers

## 13. Nonfunctional Requirements
- batch harus asynchronous melalui queue;
- idempotent job untuk mencegah kandidat ganda akibat retry;
- API pagination untuk dataset besar;
- indeks full-text/fuzzy dan geospatial;
- target halaman daftar <2 detik untuk query normal pada dataset ribuan record;
- seluruh secret disimpan di environment/secret manager;
- audit log immutable dari UI biasa;
- database backup rutin;
- provider rate limit dan cost limit dikontrol;
- fallback saat provider gagal;
- frontend responsive untuk desktop dan tablet, usable di mobile untuk petugas.

## 14. Success Metrics
### Operasional
- % record yang berhasil memperoleh >=1 kandidat;
- % kandidat high confidence yang akhirnya verified;
- median waktu pemrosesan per 100 record;
- provider failure rate;
- jumlah potential duplicate yang dikonfirmasi.

### Produk
- waktu operator mencari satu record menurun;
- petugas dapat membuka target lokasi <=2 klik dari detail record;
- seluruh keputusan verifikasi memiliki actor, timestamp, dan catatan.

## 15. Acceptance Criteria MVP
MVP diterima jika:
1. Excel contoh dapat diimport tanpa membuat record dari baris kosong.
2. 28 record aktual pada file contoh dikenali secara benar.
3. nama sama dengan `code_identity` berbeda tetap menjadi record terpisah.
4. pencarian dapat dijalankan batch dan diproses queue.
5. satu record dapat menyimpan >=5 kandidat bila provider mengembalikannya.
6. kandidat memiliki source, external ID bila ada, alamat, lat/lng, URL, score, dan reason.
7. kandidat di luar SLS tidak dibuang otomatis.
8. kemungkinan duplicate dapat ditampilkan untuk review.
9. operator dapat memilih kandidat utama dan petugas dapat memverifikasi.
10. hasil dapat diekspor kembali ke Excel.
11. seluruh tindakan sensitif tercatat di audit log.

## 16. Keputusan Arsitektur Awal
- REST API terpisah dari Vue SPA agar frontend/backend mudah dikembangkan independen.
- PostgreSQL + PostGIS dipilih untuk distance query dan geospatial index.
- Redis queue untuk batch pencarian.
- Provider Adapter Pattern agar Google/OSM/provider lain interchangeable.
- Search job disimpan agar retry, monitoring, dan biaya dapat dilacak.
- Human-in-the-loop wajib untuk keputusan lokasi final.

## 17. Open Questions untuk fase implementasi
- format final master SLS dan apakah tersedia polygon atau hanya kode/centroid;
- sumber resmi mapping petugas ke SLS;
- provider pencarian mana yang sudah memiliki API key/anggaran;
- apakah data mengandung alamat/nomor telepon tambahan pada dataset asli;
- definisi jarak "di luar SLS" bila polygon SLS tidak tersedia;
- role final yang diinginkan organisasi;
- hosting akhir: VPS/hosting internal/Laravel Cloud/alternatif.
