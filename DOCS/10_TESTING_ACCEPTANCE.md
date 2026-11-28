# Testing & Acceptance Plan

## 1. Unit Tests
- name normalizer;
- query generator;
- scoring functions;
- status transitions;
- duplicate rule;
- SLS resolver;
- Excel row validator.

## 2. Integration Tests
- provider adapter mocked fixture;
- queue job retry/idempotency;
- PostGIS distance query;
- import commit transaction;
- export formatting;
- auth/permissions.

## 3. API Tests
Untuk setiap endpoint:
- happy path;
- validation;
- unauthorized/forbidden;
- not found;
- concurrency/state conflict.

## 4. Frontend Tests
- filters dan pagination;
- candidate selection;
- batch progress state;
- verification forms;
- permission-based controls;
- error/loading/empty states.

## 5. E2E Critical Flow
1. Login operator.
2. Upload file contoh.
3. Preview mendeteksi 28 record valid.
4. Commit import.
5. Jalankan search batch.
6. Mock provider menghasilkan candidates.
7. Kandidat muncul pada detail/map.
8. Set primary.
9. Verify.
10. Export dan validasi output.

## 6. Data Quality Checks
- tidak membuat record dari 255 baris kosong terformat pada workbook contoh;
- tidak merge `TK AL-MISBAH MELATI` hanya berdasarkan nama;
- source identity berbeda tetap dipertahankan;
- duplicate flag hanya case review;
- coordinate valid dalam range lat/lng.

## 7. Acceptance: Lokasi, Provenance, dan Confidence

- pasangan koordinat parsial, `0,0`, non-finite, di luar range, atau tanpa provider yang dikenal ditolak;
- koordinat viewport Google Maps (`@lat,lng`) tidak boleh dipakai sebagai pin lokasi; hanya bukti Place yang presisi dapat dipilih;
- record tanpa bukti koordinat valid berstatus `NOT_FOUND`, bernilai `latitude/longitude = null`, dan UI menampilkan “Koordinat tidak ditemukan”;
- scraping yang menemukan kandidat menetapkan lokasi `FOUND`, tetapi verifikasi tetap `DRAFT`;
- hanya endpoint verifikasi manusia yang menerima `DRAFT/VALID/INVALID`; status lama seperti `MATCH` ditolak;
- kandidat verifikasi harus milik business yang sama;
- edit manual dan koordinat verifikasi lapangan melewati validator, mencatat provenance `manual`, dan tidak meninggalkan kandidat lama sebagai sumber terpilih;
- list, dashboard, detail, dan export menggunakan skala confidence backend yang sama (0–100), tanpa fallback 50/80;
- confidence kosong tampil “Belum dinilai”; penjelasan confidence menampilkan komponen, alasan, provider, dan versi scoring;
- response frontend memuat provenance aman dan tidak memuat `raw_payload`;
- reconciliation dry-run tidak mengubah data; mode apply membersihkan lokasi invalid dan idempotent pada pengulangan.

## 8. Definition of Done
Feature selesai jika:
- code review;
- test relevan lulus;
- authorization diverifikasi;
- loading/error/empty state tersedia;
- audit event tersedia bila aksi sensitif;
- API contract diperbarui;
- migration rollback aman;
- tidak mengubah business rule yang disepakati secara diam-diam.

## 9. Acceptance: Alamat Usaha Terverifikasi

- `businesses.address` tetap merepresentasikan alamat sumber SBR/CSV dan tidak ditimpa hasil scraping;
- alamat kandidat hasil scraping tampil terpisah dengan label provider;
- status `DRAFT` dan `INVALID` menampilkan alamat utama sebagai “Belum diverifikasi” meskipun kandidat memiliki alamat;
- status `VALID` tanpa alamat lengkap ditolak dengan HTTP 422;
- status `VALID` menyimpan snapshot alamat lengkap, nama jalan, nama lorong/gang, sumber, candidate ID, waktu, dan petugas;
- alamat yang sama dengan kandidat mempertahankan provider kandidat sebagai sumber, sedangkan koreksi petugas diberi sumber `manual`;
- perubahan dari `VALID` ke `DRAFT` atau `INVALID` membersihkan snapshot aktif tanpa menghapus riwayat verification;
- parser hanya melakukan prefill untuk segmen berawalan `Jalan/Jl.`, `Lorong/Lrg.`, atau `Gang/Gg.` dan tidak menebak komponen yang tidak tersedia;
- nama jalan dan lorong bersifat opsional serta dapat dikoreksi petugas sebelum menyimpan;
- koordinat, peta, provenance lokasi, confidence, serta tombol Google Maps tetap menggunakan perilaku sebelumnya.
