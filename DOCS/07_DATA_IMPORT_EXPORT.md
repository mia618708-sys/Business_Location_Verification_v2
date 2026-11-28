# Data Import & Export Specification

## 1. Import Excel
Format awal yang sudah ditemukan:
- `nama_usaha`
- `code_identity(sls_sementara)`
- `status`
- `nama_petugas`
- `lokasi_hasil_temuan(gmaps_coordinate)`

## 2. Import Wizard
### Step 1 - Upload
Validasi extension, MIME, size, checksum.

### Step 2 - Sheet
Pilih sheet bila file memiliki lebih dari satu.

### Step 3 - Header Mapping
User dapat memetakan:
- business_name
- source_identity/raw_sls_code
- original_status
- officer_name optional
- original_address optional
- existing_location optional

### Step 4 - Preview
Tampilkan 20-50 baris awal, warning dan error.

### Step 5 - Commit
Insert/update sesuai import strategy.

## 3. Import Strategy
Default aman: **append as source records**, bukan upsert berdasarkan nama.

Dedupe import hanya jika terdapat source identity yang benar-benar sama dan user memilih policy:
- skip existing;
- update allowed fields;
- create new version.

## 4. Blank Row Handling
Row dianggap kosong bila semua mapped field kosong. Baris seperti ini diabaikan dan dihitung pada import summary.

## 5. Export Default Columns
- source_identity
- nama_usaha
- raw_sls_code
- wilayah resolved
- nama_petugas
- original_status
- search_status
- candidate_name
- candidate_address
- latitude
- longitude
- maps_url
- provider
- score
- match_status
- distance_to_sls
- potential_duplicate
- verification_status
- verification_note
- verified_by
- verified_at

## 6. Compatibility Export
Sediakan opsi export yang mempertahankan kolom asal dan mengisi:
`lokasi_hasil_temuan(gmaps_coordinate)` sebagai string `lat,lng`, plus kolom tambahan detail agar tetap kompatibel dengan workflow lama.
