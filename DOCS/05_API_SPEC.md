# REST API Specification - v1

Base path: `/api/v1`

## Auth
- `POST /auth/login`
- `POST /auth/logout`
- `GET /auth/me`

## Imports
- `POST /imports` upload file
- `GET /imports/{id}` status/summary
- `GET /imports/{id}/rows` validation rows
- `POST /imports/{id}/commit`
- `POST /imports/{id}/cancel`

## Business Records
- `GET /business-records`
- `GET /business-records/{id}`
- `PATCH /business-records/{id}`
- `POST /business-records/{id}/search`
- `GET /business-records/{id}/search-runs`
- `GET /business-records/{id}/candidates`
- `POST /business-records/{id}/primary-candidate`
- `POST /business-records/{id}/verifications`

Filter daftar:
`q`, `sls_id`, `officer_id`, `search_status`, `match_status`, `verification_status`, `min_score`, `outside_sls`, `duplicate`, `page`, `per_page`, `sort`.

## Search Batches
- `POST /search-batches`
- `GET /search-batches`
- `GET /search-batches/{id}`
- `POST /search-batches/{id}/retry-failed`
- `POST /search-batches/{id}/cancel`

Example create:
```json
{
  "filters": {
    "original_status": "tidak_ditemukan",
    "sls_ids": [12, 13]
  },
  "providers": ["google_places", "osm"],
  "max_candidates_per_provider": 5
}
```

## Candidates
- `GET /candidates/{id}`
- `PATCH /candidates/{id}` for permitted manual annotations
- `POST /candidates/manual`

## Duplicates
- `GET /duplicate-cases`
- `GET /duplicate-cases/{id}`
- `POST /duplicate-cases/{id}/resolve`

Resolve actions:
- `confirmed_same_entity`
- `not_duplicate`
- `needs_more_evidence`

## Masters
- `GET/POST/PATCH /sls`
- `POST /sls/import`
- `GET/POST/PATCH /officers`
- `POST /officers/{id}/assign-sls`

## Dashboard
- `GET /dashboard/summary`
- `GET /dashboard/by-region`
- `GET /dashboard/search-performance`

## Export
- `POST /exports`
- `GET /exports/{id}`
- `GET /exports/{id}/download`

## Audit
- `GET /audit-logs`

## Response Envelope
```json
{
  "data": {},
  "meta": {},
  "errors": []
}
```

## Error Codes
- `VALIDATION_ERROR`
- `FORBIDDEN`
- `NOT_FOUND`
- `IMPORT_MAPPING_ERROR`
- `PROVIDER_RATE_LIMITED`
- `PROVIDER_UNAVAILABLE`
- `SEARCH_JOB_FAILED`
- `INVALID_STATE_TRANSITION`
