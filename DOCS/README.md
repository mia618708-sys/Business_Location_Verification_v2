# Business Location Recovery System - Documentation Pack

## Tujuan
Paket ini adalah acuan produk, desain sistem, dan implementasi website untuk melacak ulang usaha yang sebelumnya berstatus **tidak ditemukan** dengan memanfaatkan nama usaha, kode SLS/wilayah, Google Maps/Places dan sumber daring lain yang sah, lalu menghasilkan kandidat lokasi yang dapat diverifikasi petugas.

## Stack baseline
- Backend: Laravel 13, REST API, Queue/Jobs
- Frontend: Vue 3 + TypeScript + Vite + Pinia + Vue Router
- Database: PostgreSQL + PostGIS (direkomendasikan untuk query geospasial)
- Cache/Queue: Redis
- Map UI: Google Maps JavaScript API atau Leaflet/MapLibre sesuai provider
- Auth: Laravel Sanctum
- Deployment: Nginx + PHP-FPM + Supervisor/Horizon; frontend static build atau satu origin

## Isi paket
1. `00_DATA_AUDIT.md` - audit file contoh dan implikasi desain.
2. `01_PRD.md` - Product Requirements Document utama.
3. `02_SRS.md` - kebutuhan fungsional dan nonfungsional.
4. `03_SYSTEM_ARCHITECTURE.md` - arsitektur aplikasi dan alur data.
5. `04_DATABASE_DESIGN.md` - model data dan relasi.
6. `05_API_SPEC.md` - rancangan REST API.
7. `06_SEARCH_MATCHING_SCORING.md` - algoritma pencarian kandidat dan scoring.
8. `07_DATA_IMPORT_EXPORT.md` - spesifikasi import/export Excel.
9. `08_UI_UX_SPEC.md` - spesifikasi halaman dan state UI.
10. `09_SECURITY_PRIVACY_AUDIT.md` - keamanan, privasi, audit trail.
11. `10_TESTING_ACCEPTANCE.md` - strategi QA dan acceptance criteria.
12. `11_IMPLEMENTATION_PLAN.md` - tahapan implementasi.
13. `12_DEPLOYMENT_OPERATIONS.md` - environment, deployment, queue, backup, monitoring.
14. `13_RISK_REGISTER.md` - risiko dan mitigasi.
15. `14_MASTER_IMPLEMENTATION_PROMPT.md` - prompt master untuk coding agent.
16. `assets/database_schema.sql` - baseline schema PostgreSQL/PostGIS.
17. `assets/openapi.yaml` - kontrak API awal.
18. `PRD_Business_Location_Recovery.docx` - versi Word formal PRD.

## Prinsip implementasi
- Kandidat hasil pencarian **bukan fakta final** sampai diverifikasi.
- Kode SLS adalah konteks/ranking signal, bukan hard geofence.
- Sistem menyimpan beberapa kandidat, bukan hanya hasil pertama.
- Duplikasi ditandai sebagai potensi dan tidak dihapus otomatis.
- Integrasi pencarian dibangun sebagai provider adapter agar dapat mengganti/menambah sumber.
- Gunakan API resmi atau sumber yang mengizinkan akses otomatis; hindari scraping agresif yang rapuh atau melanggar ketentuan layanan.
