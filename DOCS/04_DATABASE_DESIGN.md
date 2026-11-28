# Database Design

## Prinsip
- source record dan real-world candidate dipisahkan.
- satu business record memiliki banyak search runs dan candidates.
- external place yang sama dapat direferensikan oleh beberapa record.
- verification adalah event/decision, bukan overwrite data mentah.

## Entitas Utama
### users
Akun dan role.

### business_records
Data sumber usaha yang dicari.

### regions / sls
Master hierarchy dan geometri referensi.

### officers + officer_sls_assignments
Petugas dan tanggung jawab wilayah.

### imports + import_rows
Batch import dan status setiap baris.

### search_batches + search_runs
Batch user-level dan eksekusi per record.

### search_queries
Query yang digunakan per run.

### location_candidates
Hasil provider yang dinormalisasi.

### candidate_scores
Breakdown score agar explainable.

### duplicate_cases + duplicate_case_items
Kasus potensi duplikat.

### verifications
Keputusan human-in-the-loop.

### audit_logs
Jejak perubahan.

## Relasi Ringkas
```mermaid
erDiagram
    BUSINESS_RECORDS ||--o{ SEARCH_RUNS : has
    SEARCH_RUNS ||--o{ SEARCH_QUERIES : uses
    SEARCH_RUNS ||--o{ LOCATION_CANDIDATES : produces
    LOCATION_CANDIDATES ||--o{ CANDIDATE_SCORES : scored_by
    BUSINESS_RECORDS }o--|| SLS : belongs_to
    OFFICERS ||--o{ OFFICER_SLS_ASSIGNMENTS : assigned
    SLS ||--o{ OFFICER_SLS_ASSIGNMENTS : has
    BUSINESS_RECORDS ||--o{ VERIFICATIONS : verified
    LOCATION_CANDIDATES ||--o{ VERIFICATIONS : candidate
    DUPLICATE_CASES ||--o{ DUPLICATE_CASE_ITEMS : contains
    BUSINESS_RECORDS ||--o{ DUPLICATE_CASE_ITEMS : referenced
```

## Kolom Penting
### business_records
- id UUID/bigint
- source_identity string indexed
- business_name string
- normalized_name string indexed
- original_address nullable
- sls_id nullable FK
- raw_sls_code string nullable
- original_status string
- search_status enum/string
- primary_candidate_id nullable
- metadata jsonb
- created_at/updated_at

### location_candidates
- id
- search_run_id
- provider
- external_place_id nullable
- name
- normalized_name
- formatted_address nullable
- latitude decimal
- longitude decimal
- location geography(Point,4326)
- maps_url nullable
- category nullable
- phone nullable (jika kebijakan mengizinkan)
- website nullable
- distance_to_sls_m nullable
- match_status
- total_score numeric
- is_primary bool
- raw_hash untuk dedupe

### candidate_scores
- candidate_id
- name_score
- admin_area_score
- distance_score
- address_score
- category_score
- consensus_score
- reason_codes jsonb
- scoring_version

### verifications
- business_record_id
- candidate_id nullable
- status
- note
- field_latitude/longitude nullable
- verified_by
- verified_at

## Index Minimum
- `business_records(normalized_name)` trigram index.
- `business_records(raw_sls_code)` btree.
- `location_candidates(provider, external_place_id)` unique partial bila external ID ada.
- `location_candidates(location)` GiST.
- `location_candidates(total_score)` btree.
- `search_runs(business_record_id, created_at)`.
- `audit_logs(subject_type, subject_id, created_at)`.
