# Hosting Readiness Checklist

Gunakan dokumen ini sebelum menjalankan migrasi atau deployment pertama. Semua pemeriksaan di bawah harus lulus untuk membuka Gate A.

## Shared cPanel Application Host

- [ ] PHP CLI 8.3 atau lebih baru tersedia untuk akun aplikasi.
- [ ] Composer dapat dijalankan melalui SSH/Terminal cPanel atau deployer yang mendukung `composer install --no-dev --optimize-autoloader`.
- [ ] Cron Jobs tersedia dan mendukung jadwal tiap menit.
- [ ] Domain memakai satu apex domain, misalnya `app.example.go.id` untuk SPA dan `api.example.go.id` untuk API.
- [ ] TLS aktif untuk kedua subdomain.
- [ ] Host dapat membuka koneksi TCP keluar melalui TLS ke endpoint PostgreSQL dan Redis yang dipilih.
- [ ] Penyimpanan `backend/storage/app/imports` dan `backend/storage/app/exports` writable oleh pengguna PHP.
- [ ] Batas execution time dan memory cPanel dicatat; queue worker dibatasi maksimum 50 detik dan 10 job per siklus.

## Managed PostgreSQL/PostGIS

- [ ] PostgreSQL 16 atau lebih baru tersedia melalui endpoint yang dapat diakses dari cPanel.
- [ ] Endpoint tersedia untuk jaringan IPv4 cPanel atau pooler yang kompatibel.
- [ ] Koneksi TLS wajib dan kredensial aplikasi mempunyai hak DDL pada database MVP.
- [ ] `postgis` aktif.
- [ ] `pg_trgm` aktif.
- [ ] Aplikasi dapat menjalankan perintah berikut tanpa error:

```sql
SELECT extname FROM pg_extension WHERE extname IN ('postgis', 'pg_trgm');
SELECT postgis_version();
```

- [ ] Backup terjadwal, retensi, dan prosedur restore disetujui pemilik sistem.

## Managed Redis

- [ ] Endpoint Redis TLS tersedia dari cPanel.
- [ ] Username, password, host, port, dan CA/TLS policy tersedia untuk konfigurasi `.env`.
- [ ] Redis mendukung koneksi yang dibutuhkan `predis/predis`.
- [ ] `PING` dari Laravel Tinker menghasilkan `PONG` tanpa memasukkan kredensial ke Git.

## Approval Record

| Item | Owner | Status | Bukti / tanggal |
|---|---|---|---|
| cPanel runtime |  | Pending |  |
| PostgreSQL/PostGIS |  | Pending |  |
| Redis TLS |  | Pending |  |
| Domain dan TLS |  | Pending |  |
| Backup/restore |  | Pending |  |
