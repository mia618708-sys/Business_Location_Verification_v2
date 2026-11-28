# Audit Data Awal - DRAFT_EXCEL_CONTOH.xlsx

## Ringkasan
File contoh memiliki header:

| Kolom | Fungsi awal |
|---|---|
| `nama_usaha` | nama entitas/usaha yang dicari |
| `code_identity(sls_sementara)` | identitas record/kode SLS sementara |
| `status` | status awal pendataan |
| `nama_petugas` | akan diisi/join dari master petugas |
| `lokasi_hasil_temuan(gmaps_coordinate)` | target hasil lokasi |

## Temuan aktual
- 28 baris berisi data aktual dengan status `tidak_ditemukan`.
- 23 nama unik.
- Kelompok nama berulang yang terlihat pada sampel: `TK AL-MISBAH MELATI`, `smpn`, dan `SDN 8 LAKEA`.
- `nama_petugas` belum terisi pada record aktual.
- `lokasi_hasil_temuan(gmaps_coordinate)` belum terisi pada record aktual.
- Workbook memiliki baris kosong terformat setelah data; importer tidak boleh menganggap `max_row` sebagai jumlah record valid.

## Implikasi desain
1. Importer harus mengabaikan baris kosong dan melakukan validasi per baris.
2. `nama_usaha` tidak dapat digunakan sebagai unique key.
3. `code_identity` harus disimpan apa adanya sebagai source identity, lalu bila format kode SLS dapat diparsing, hasil parsing disimpan di kolom terpisah.
4. Satu record dapat memiliki banyak `location_candidates`.
5. Kandidat yang sama dapat mengarah ke lebih dari satu record dan harus memicu `potential_duplicate`, bukan auto-merge.
6. Kolom koordinat hasil perlu dipecah menjadi data terstruktur: latitude, longitude, alamat, URL, provider, external place ID, score, status verifikasi.
