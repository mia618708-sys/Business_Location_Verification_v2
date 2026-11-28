# Risk Register

| Risiko | Dampak | Probabilitas | Mitigasi |
|---|---|---:|---|
| Provider rate limit | batch terhenti/lambat | Tinggi | queue throttling, retry, multi-provider |
| Biaya API membesar | biaya operasional | Sedang | quota, budget alert, cache/dedupe |
| Hasil nama generik salah | false positive | Tinggi | generic-name penalty, human review |
| Usaha pindah jauh | kandidat dibuang bila geofence ketat | Sedang | SLS sebagai signal, bukan hard filter |
| Nama sama dianggap duplicate | data salah merge | Tinggi | external ID + geospatial + review |
| Master SLS tidak punya polygon | akurasi spatial turun | Tinggi | centroid/radius approximation + flag |
| Format code identity tidak konsisten | gagal resolve SLS | Sedang | raw preservation + resolver + manual mapping |
| Scraping rapuh/ToS | downtime/compliance | Tinggi | API resmi/provider adapter |
| Queue retry membuat duplicate candidate | data kotor | Sedang | idempotency + unique hash/external ID |
| API key bocor | keamanan/biaya | Sedang | server-side secret + key restrictions |
| Dataset lebih besar dari perkiraan | performance | Sedang | pagination, index, async batch |
| Operator terlalu percaya score | keputusan salah | Sedang | reason codes + human verification mandatory |
