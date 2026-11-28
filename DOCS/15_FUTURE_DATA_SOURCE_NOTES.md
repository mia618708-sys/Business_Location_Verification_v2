# Notes Integrasi Sumber Data Tambahan

Status: **Aturan inti telah diterapkan. Integrasi provider tambahan tetap backlog.**

## 1. Integrasi Platform Open Access

- Pertimbangkan penambahan sumber data dari beberapa platform yang menyediakan API atau akses data resmi, misalnya Draiv, platform e-commerce, direktori usaha, dan platform relevan lainnya.
- Sebelum integrasi, pastikan API benar-benar tersedia untuk publik atau telah memperoleh izin, serta patuh terhadap syarat penggunaan, privasi, dan batas pemakaian masing-masing platform.
- Gunakan pola provider/adapter agar setiap platform dapat ditambahkan atau dinonaktifkan secara terpisah.

## 2. Pencarian Nama Orang

- Sebagian data SBR dapat berisi nama pemilik/orang, bukan nama usaha.
- Nama orang perlu dicari melalui sumber yang lebih relevan seperti e-commerce, Draiv, atau platform lain yang dapat menghubungkan nama pemilik dengan nama toko, alamat, profil usaha, atau titik lokasi.
- Hasil pencarian nama orang tidak boleh langsung dianggap sebagai kecocokan usaha tanpa bukti pendukung seperti alamat, nomor telepon, kategori, wilayah, atau atribut identitas lainnya.
- Implementasi saat ini mengklasifikasikan nama secara konservatif sebagai `BUSINESS`, `PERSON`, atau `UNKNOWN`. Nama `PERSON` memperoleh variasi query wilayah dan kata konteks usaha/toko, tetapi tetap melewati aturan bukti koordinat dan scoring yang sama.

## 3. Label dan Asal Data

- Setiap hasil pencarian/scraping wajib menyimpan dan menampilkan sumber platformnya, misalnya `google_maps`, `draiv`, `ecommerce`, atau provider lainnya.
- UI harus menampilkan label sumber pada kandidat, koordinat terpilih, dan riwayat pencarian agar asal data dapat diaudit dengan jelas.
- Simpan provenance minimal berupa nama provider, waktu pencarian, query yang digunakan, URL/ID eksternal, payload mentah yang diizinkan, serta metode pemilihan kandidat.
- Jika beberapa provider mendukung kandidat yang sama, tampilkan informasi konsensus tanpa menghilangkan identitas masing-masing sumber.
- Implementasi saat ini menampilkan label provider, query/tipe keyword, URL/ID eksternal yang aman, waktu, metode pemilihan, jenis bukti koordinat, serta versi scoring. `raw_payload` tidak dikirim ke frontend.

## 4. Aturan Koordinat Tidak Ditemukan

- Jika provider tidak menghasilkan koordinat yang valid, status harus dinyatakan secara eksplisit sebagai `NOT_FOUND` atau status setara.
- Record tanpa koordinat tidak boleh ditandai `FOUND`.
- Jangan mengisi koordinat default, pusat viewport, pusat Kota Palu, titik SLS, atau koordinat sintetis sebagai pengganti.
- Nilai `latitude` dan `longitude` harus tetap `null` sampai ditemukan koordinat valid dari sumber yang dapat ditelusuri.
- UI harus menampilkan pesan seperti **“Koordinat tidak ditemukan”** dan tetap menyediakan antrean untuk pencarian ulang atau verifikasi manual.
- Aturan saat ini: lokasi menggunakan `PENDING/FOUND/NOT_FOUND`; hasil scraping selalu mempertahankan verifikasi `DRAFT`; hanya verifikasi manusia kedua yang dapat menetapkan `VALID/INVALID`.

## 5. Backlog Integrasi Provider Berikutnya

- Inventarisasi platform dan status ketersediaan API resminya.
- Tentukan prioritas provider, rate limit, autentikasi, biaya, dan kepatuhan penggunaan data.
- Daftarkan provider baru melalui registry/adapter yang sama dan beri label akses yang jelas.
- Tambahkan bukti identitas lintas platform tanpa menjadikan nama orang sebagai bukti tunggal.
- Tambahkan fixture kontrak dan acceptance test per provider sebelum provider diaktifkan di production.
