# Software Requirements Specification (SRS)

## 1. Kebutuhan Fungsional
### AUTH
- SRS-AUTH-001: login dengan email/username dan password.
- SRS-AUTH-002: role dan permission berbasis policy Laravel.
- SRS-AUTH-003: session/token dapat dicabut.

### IMPORT
- SRS-IMP-001: upload XLSX maksimal sesuai konfigurasi.
- SRS-IMP-002: preview header dan mapping kolom.
- SRS-IMP-003: validasi required `nama_usaha`, `code_identity`.
- SRS-IMP-004: baris kosong diabaikan.
- SRS-IMP-005: setiap baris memiliki import-row result: valid/warning/error.
- SRS-IMP-006: import dapat dibatalkan sebelum commit.
- SRS-IMP-007: source file dan checksum disimpan sebagai metadata.

### BUSINESS RECORD
- SRS-BIZ-001: CRUD terbatas sesuai permission.
- SRS-BIZ-002: nama sama boleh muncul lebih dari sekali.
- SRS-BIZ-003: source identity tidak diubah tanpa audit.
- SRS-BIZ-004: detail menampilkan riwayat search dan verification.

### MASTER SLS
- SRS-SLS-001: import/sync master wilayah.
- SRS-SLS-002: dukung hierarchy wilayah.
- SRS-SLS-003: optional centroid/polygon.
- SRS-SLS-004: resolve source code ke internal sls_id dengan confidence/notes bila format tidak baku.

### PETUGAS
- SRS-OFF-001: master petugas.
- SRS-OFF-002: many-to-many petugas-SLS dengan periode aktif.
- SRS-OFF-003: join petugas aktif ke record.

### SEARCH
- SRS-SRCH-001: search single record.
- SRS-SRCH-002: search batch berdasarkan filter.
- SRS-SRCH-003: queue retry dengan backoff.
- SRS-SRCH-004: provider limit/circuit breaker.
- SRS-SRCH-005: query variants disimpan untuk audit.
- SRS-SRCH-006: raw provider payload disimpan terbatas atau dinormalisasi sesuai kebutuhan dan kebijakan provider.

### CANDIDATE
- SRS-CAN-001: simpan beberapa kandidat.
- SRS-CAN-002: candidate dedupe per provider/external_id.
- SRS-CAN-003: score breakdown tersedia.
- SRS-CAN-004: manual candidate dapat ditambahkan operator dengan source `manual`.
- SRS-CAN-005: kandidat utama dapat dipilih tanpa menghapus kandidat lain.

### DUPLICATE
- SRS-DUP-001: detect same external place ID.
- SRS-DUP-002: detect near coordinate + high name similarity.
- SRS-DUP-003: case harus direview sebelum merge/resolve.

### VERIFICATION
- SRS-VER-001: catat status, note, user, timestamp.
- SRS-VER-002: optionally catat coordinate hasil lapangan.
- SRS-VER-003: verifikasi tidak menghapus kandidat lama.

### EXPORT
- SRS-EXP-001: export selected/all filtered records ke XLSX.
- SRS-EXP-002: field export dapat dikonfigurasi.
- SRS-EXP-003: export menyertakan chosen candidate + verification.

## 2. Kebutuhan Nonfungsional
### Performance
- daftar 10k record menggunakan server-side pagination.
- query filter umum p95 target <2 detik pada environment produksi wajar.
- batch tidak memblokir HTTP request; request hanya membuat job.

### Reliability
- queue job idempotent.
- retry maksimal configurable.
- dead-letter/failed job dapat di-retry manual.
- provider error tidak membuat batch keseluruhan gagal.

### Security
- CSRF/session protection sesuai mode auth.
- validation dan authorization di server-side.
- rate limiting endpoint sensitif.
- secret provider tidak pernah dikirim ke browser kecuali key publik yang memang diperuntukkan client.

### Observability
- structured logs dengan correlation id batch/job.
- dashboard failed jobs.
- metrics jumlah request provider, error, latency, dan perkiraan biaya bila tersedia.

### Maintainability
- provider logic diisolasi lewat interface.
- scoring engine memiliki unit tests.
- business rules tidak ditempatkan di Vue component.
- DTO/API Resource digunakan untuk kontrak response.
