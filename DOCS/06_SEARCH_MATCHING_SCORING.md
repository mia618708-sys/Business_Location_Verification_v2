# Search, Matching, dan Scoring Engine

## 1. Tujuan
Menghasilkan daftar kandidat lokasi yang terurut dan explainable, tanpa menganggap kandidat pertama sebagai kebenaran.

## 2. Normalisasi Nama
Contoh proses:
1. Unicode normalization.
2. lowercase.
3. trim/multiple spaces.
4. standardisasi singkatan yang aman: `SMPN` -> variasi `SMP Negeri`, bukan mengganti source.
5. legal/business prefix dapat dihapus hanya pada query alternatif, bukan pada data asli.
6. token penting seperti nama unik tetap dipertahankan.

## 3. Query Generation
Per record hasilkan variasi seperti:
- exact name;
- exact name + kelurahan/desa;
- exact name + kecamatan;
- exact name + kab/kota;
- normalized name + wilayah;
- expansion singkatan bila confidence cukup.

Simpan seluruh query dan hasil provider agar dapat diaudit.

## 4. Search Radius Strategy
Tidak menggunakan SLS sebagai hard boundary.

Urutan pencarian yang disarankan:
1. nama + wilayah SLS;
2. nearby search sekitar centroid/polygon;
3. perluas radius bertahap;
4. pencarian kota/kabupaten;
5. bila masih kosong, pencarian lebih luas dan tandai uncertainty.

## 5. Feature Scoring
### Name similarity - 0..35
Gabungan Jaro-Winkler/token-set/trigram atau metode deterministic lain.

### Administrative match - 0..20
- sama desa/kelurahan: tinggi;
- sama kecamatan: sedang-tinggi;
- sama kab/kota: sedang;
- luar wilayah: tidak otomatis 0 karena perpindahan adalah use case valid.

### Distance - 0..15
Kurva tidak linear. Kandidat dekat mendapat bonus, kandidat jauh tetap dapat score bila nama sangat kuat.

### Address similarity - 0..10
Gunakan token alamat bila source memiliki alamat.

### Category - 0..10
Contoh `SDN` seharusnya cocok dengan sekolah, bukan toko.

### Provider consensus - 0..10
Bonus bila dua provider independen mengarah pada lokasi/entitas sama.

## 6. Reason Codes
Setiap kandidat harus mempunyai alasan seperti:
- `EXACT_NAME`
- `HIGH_NAME_SIMILARITY`
- `SAME_VILLAGE`
- `SAME_DISTRICT`
- `SAME_CITY`
- `NEAR_SLS_REFERENCE`
- `OUTSIDE_SLS`
- `CATEGORY_MATCH`
- `EXTERNAL_ID_MATCH`
- `MULTI_PROVIDER_CONSENSUS`
- `AMBIGUOUS_GENERIC_NAME`

## 7. Generic Name Penalty
Nama seperti `smpn`, `kios`, `toko`, `warung` tanpa token unik harus diberi penalty besar dan tidak boleh menjadi high confidence hanya karena jarak.

## 8. Duplicate Detection
### Strong signal
- same provider + same external_place_id.

### Medium signal
- distance <= configurable threshold, mis. 30-50 meter;
- normalized name similarity sangat tinggi;
- kategori kompatibel.

### Weak signal
- nama sama saja tidak cukup.

Duplicate detection membuat case review. Tidak menghapus record.

## 9. Scoring Versioning
Simpan `scoring_version`, mis. `v1.0`, agar perubahan bobot tidak merusak audit lama. Re-score dapat dijalankan sebagai job terpisah.

## 10. Pseudocode
```text
for record in batch:
  context = resolve_sls(record)
  queries = generate_queries(record, context)
  all_candidates = []

  for provider in enabled_providers:
    results = provider.search(queries, context)
    all_candidates += normalize(results)

  candidates = dedupe_candidates(all_candidates)

  for candidate in candidates:
    features = extract_features(record, context, candidate)
    candidate.score = scoring_engine(features)
    candidate.flags = classify(features, candidate.score)

  persist(candidates)
  detect_duplicate_cases(record, candidates)
  select_recommended_candidate(candidates)
```
