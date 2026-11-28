# Security, Privacy, dan Audit

## 1. Access Control
- principle of least privilege;
- Laravel Policies/Gates;
- role tidak cukup hanya disembunyikan di frontend;
- endpoint export dan setting provider hanya untuk role berwenang.

## 2. Secrets
- API key server-side di `.env`/secret manager;
- key client-side harus dibatasi referrer/domain dan scope;
- rotasi credential terdokumentasi.

## 3. Input Security
- file type/size validation;
- formula injection prevention saat export Excel untuk value yang dimulai `=`, `+`, `-`, `@`;
- sanitasi output HTML;
- prepared query/Eloquent binding;
- rate limit login dan search trigger.

## 4. Audit Trail
Catat:
- login penting;
- import/commit;
- edit source data;
- start/retry/cancel search;
- set primary candidate;
- verification;
- duplicate resolution;
- export;
- perubahan provider/config.

Audit event minimal:
`actor_id`, `action`, `subject`, `before`, `after`, `ip`, `user_agent`, `timestamp`, `correlation_id`.

## 5. Provider Compliance
- prioritaskan API resmi atau provider yang mengizinkan automated access;
- hormati rate limit dan retention terms;
- jangan menyimpan raw response lebih lama dari yang dibutuhkan bila terms membatasi;
- pisahkan data internal dari cache provider.
- catat nama provider, mode akses, versi scoring, waktu pencarian, query, dan ID/URL bukti yang diizinkan;
- jangan tampilkan `raw_payload` provider ke browser atau export umum;
- provider fixture/palsu wajib tidak dapat dipilih sebagai sumber lokasi di production;
- hentikan atau jeda otomatis saat koneksi/rate limit bermasalah; retry harus terbatas, dapat diaudit, dan tidak menggandakan hasil;
- lakukan penilaian terms of service, dasar pemrosesan data, batas retensi, autentikasi, biaya, dan rate limit sebelum mengaktifkan provider baru.

## 6. Privacy
Data petugas dan data identitas tambahan hanya ditampilkan sesuai kebutuhan role. Hindari menggunakan data personal yang tidak diperlukan untuk location recovery.

Nama orang hanya dipakai sebagai petunjuk pencarian terarah. Nama tersebut tidak boleh menjadi bukti tunggal kecocokan usaha, dan atribut pribadi tambahan tidak boleh dikoleksi tanpa kebutuhan, izin, serta kebijakan retensi yang jelas.

## 7. Backup
- backup database terjadwal;
- encryption at rest bila tersedia;
- periodic restore test;
- file import/export memiliki retention policy.
