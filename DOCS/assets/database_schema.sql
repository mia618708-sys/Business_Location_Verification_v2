CREATE EXTENSION IF NOT EXISTS postgis;
CREATE EXTENSION IF NOT EXISTS pg_trgm;

CREATE TABLE sls (
    id BIGSERIAL PRIMARY KEY,
    code VARCHAR(120) UNIQUE NOT NULL,
    province_name VARCHAR(160),
    city_name VARCHAR(160),
    district_name VARCHAR(160),
    village_name VARCHAR(160),
    rt VARCHAR(30),
    centroid geography(Point,4326),
    boundary geometry(MultiPolygon,4326),
    metadata JSONB NOT NULL DEFAULT '{}'::jsonb,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
CREATE INDEX sls_centroid_gix ON sls USING GIST (centroid);
CREATE INDEX sls_boundary_gix ON sls USING GIST (boundary);

CREATE TABLE business_records (
    id BIGSERIAL PRIMARY KEY,
    source_identity VARCHAR(255),
    business_name VARCHAR(255) NOT NULL,
    normalized_name VARCHAR(255),
    original_address TEXT,
    raw_sls_code VARCHAR(255),
    sls_id BIGINT REFERENCES sls(id),
    original_status VARCHAR(80),
    search_status VARCHAR(50) NOT NULL DEFAULT 'NOT_SEARCHED',
    primary_candidate_id BIGINT NULL,
    metadata JSONB NOT NULL DEFAULT '{}'::jsonb,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
CREATE INDEX business_records_sls_idx ON business_records(sls_id);
CREATE INDEX business_records_source_idx ON business_records(source_identity);
CREATE INDEX business_records_name_trgm_idx ON business_records USING GIN (normalized_name gin_trgm_ops);

CREATE TABLE search_batches (
    id BIGSERIAL PRIMARY KEY,
    created_by BIGINT NOT NULL,
    status VARCHAR(50) NOT NULL,
    filters JSONB NOT NULL DEFAULT '{}'::jsonb,
    providers JSONB NOT NULL DEFAULT '[]'::jsonb,
    total_count INTEGER NOT NULL DEFAULT 0,
    completed_count INTEGER NOT NULL DEFAULT 0,
    failed_count INTEGER NOT NULL DEFAULT 0,
    started_at TIMESTAMP,
    finished_at TIMESTAMP,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);

CREATE TABLE search_runs (
    id BIGSERIAL PRIMARY KEY,
    search_batch_id BIGINT REFERENCES search_batches(id),
    business_record_id BIGINT NOT NULL REFERENCES business_records(id),
    status VARCHAR(50) NOT NULL,
    scoring_version VARCHAR(30) NOT NULL,
    error_code VARCHAR(100),
    error_message TEXT,
    started_at TIMESTAMP,
    finished_at TIMESTAMP,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
CREATE INDEX search_runs_business_idx ON search_runs(business_record_id, created_at DESC);

CREATE TABLE search_queries (
    id BIGSERIAL PRIMARY KEY,
    search_run_id BIGINT NOT NULL REFERENCES search_runs(id) ON DELETE CASCADE,
    provider VARCHAR(80) NOT NULL,
    query_text TEXT NOT NULL,
    sequence_no INTEGER NOT NULL,
    created_at TIMESTAMP
);

CREATE TABLE location_candidates (
    id BIGSERIAL PRIMARY KEY,
    search_run_id BIGINT NOT NULL REFERENCES search_runs(id) ON DELETE CASCADE,
    provider VARCHAR(80) NOT NULL,
    external_place_id VARCHAR(255),
    name VARCHAR(255) NOT NULL,
    normalized_name VARCHAR(255),
    formatted_address TEXT,
    latitude NUMERIC(10,7) NOT NULL,
    longitude NUMERIC(10,7) NOT NULL,
    location geography(Point,4326) NOT NULL,
    maps_url TEXT,
    category VARCHAR(160),
    phone VARCHAR(80),
    website TEXT,
    distance_to_sls_m NUMERIC(14,2),
    match_status VARCHAR(60),
    total_score NUMERIC(5,2) NOT NULL DEFAULT 0,
    is_primary BOOLEAN NOT NULL DEFAULT FALSE,
    raw_hash VARCHAR(64),
    metadata JSONB NOT NULL DEFAULT '{}'::jsonb,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
CREATE INDEX location_candidates_location_gix ON location_candidates USING GIST(location);
CREATE INDEX location_candidates_score_idx ON location_candidates(total_score DESC);
CREATE UNIQUE INDEX location_candidates_provider_place_uidx
ON location_candidates(search_run_id, provider, external_place_id)
WHERE external_place_id IS NOT NULL;

ALTER TABLE business_records
ADD CONSTRAINT business_records_primary_candidate_fk
FOREIGN KEY (primary_candidate_id) REFERENCES location_candidates(id);

CREATE TABLE candidate_scores (
    id BIGSERIAL PRIMARY KEY,
    candidate_id BIGINT NOT NULL REFERENCES location_candidates(id) ON DELETE CASCADE,
    name_score NUMERIC(5,2) NOT NULL DEFAULT 0,
    admin_area_score NUMERIC(5,2) NOT NULL DEFAULT 0,
    distance_score NUMERIC(5,2) NOT NULL DEFAULT 0,
    address_score NUMERIC(5,2) NOT NULL DEFAULT 0,
    category_score NUMERIC(5,2) NOT NULL DEFAULT 0,
    consensus_score NUMERIC(5,2) NOT NULL DEFAULT 0,
    reason_codes JSONB NOT NULL DEFAULT '[]'::jsonb,
    scoring_version VARCHAR(30) NOT NULL,
    created_at TIMESTAMP
);

CREATE TABLE verifications (
    id BIGSERIAL PRIMARY KEY,
    business_record_id BIGINT NOT NULL REFERENCES business_records(id),
    candidate_id BIGINT REFERENCES location_candidates(id),
    status VARCHAR(60) NOT NULL,
    note TEXT,
    field_latitude NUMERIC(10,7),
    field_longitude NUMERIC(10,7),
    verified_by BIGINT NOT NULL,
    verified_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
