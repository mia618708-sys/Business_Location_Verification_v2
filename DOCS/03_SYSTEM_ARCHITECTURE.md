# System Architecture

## 1. High-Level Architecture
```mermaid
flowchart LR
    U[User Browser] --> V[Vue 3 SPA]
    V -->|REST/JSON| API[Laravel 13 API]
    API --> DB[(PostgreSQL + PostGIS)]
    API --> R[(Redis)]
    API --> Q[Queue Jobs]
    Q --> P[Search Provider Adapters]
    P --> G[Google Places/Maps]
    P --> O[OSM / Geocoder Provider]
    P --> W[Other Allowed Web Sources]
    Q --> M[Matching & Scoring Engine]
    M --> DB
    API --> S[Object/File Storage]
```

## 2. Backend Modules
- Auth & RBAC
- Import Module
- Business Record Module
- SLS/Region Module
- Officer Module
- Search Orchestrator
- Provider Adapters
- Candidate Normalizer
- Matching & Scoring Engine
- Duplicate Detection
- Verification Module
- Export Module
- Audit Module
- Dashboard/Reporting

## 3. Laravel Layering
```text
app/
  Domain/
    Business/
    Search/
    Geography/
    Verification/
    Duplicate/
  Application/
    Actions/
    DTOs/
    Services/
  Infrastructure/
    SearchProviders/
    Persistence/
    Geospatial/
  Http/
    Controllers/Api/V1/
    Requests/
    Resources/
  Jobs/
  Policies/
```

Rule: Controller tipis. Business logic ada di Action/Service/Domain layer.

## 4. Search Pipeline
```mermaid
sequenceDiagram
    participant UI as Vue UI
    participant API as Laravel API
    participant Q as Redis Queue
    participant S as Search Orchestrator
    participant P as Provider
    participant M as Matcher
    participant DB as PostgreSQL

    UI->>API: POST /search-batches
    API->>DB: create batch
    API->>Q: dispatch record jobs
    API-->>UI: 202 Accepted + batch_id
    Q->>S: process record
    S->>DB: load record + SLS context
    S->>S: normalize + generate queries
    S->>P: search(query variants)
    P-->>S: raw candidates
    S->>M: normalized candidates
    M->>M: score + classify
    M->>DB: persist candidates/results
    UI->>API: GET batch progress
    API-->>UI: status/counts
```

## 5. Provider Adapter Contract
Setiap provider minimal menerapkan:
```text
SearchProviderInterface
- key(): string
- search(SearchContext): ProviderSearchResult
- normalize(raw): LocationCandidateDTO[]
- supportsNearbySearch(): bool
- health(): ProviderHealth
```

## 6. Geospatial Strategy
- bila polygon SLS tersedia: gunakan `ST_Contains`/`ST_DWithin`.
- bila hanya centroid tersedia: gunakan distance ring sebagai approximation.
- simpan `geography(Point, 4326)` untuk kandidat.
- simpan geometry/polygon SLS jika tersedia.
- gunakan GiST index.

## 7. Queue Strategy
- satu batch memiliki N business-record jobs.
- job memiliki dedupe key `(business_record_id, search_run_version)`.
- gunakan exponential backoff per provider.
- failed job tidak menghapus hasil provider lain.
- concurrency dikontrol sesuai quota provider.

## 8. Frontend Architecture
```text
src/
  api/
  components/
  composables/
  features/
    auth/
    dashboard/
    imports/
    businesses/
    candidates/
    duplicates/
    verification/
    masters/
  router/
  stores/
  types/
  utils/
```
Gunakan feature-based structure agar skala project tetap terjaga.
