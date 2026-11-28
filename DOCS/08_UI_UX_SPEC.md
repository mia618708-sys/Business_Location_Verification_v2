# UI/UX Specification

## Prinsip
- desktop-first untuk operator, responsive untuk tablet/mobile petugas;
- informasi penting terlihat tanpa membuka banyak modal;
- confidence selalu disertai reason, bukan angka saja;
- flag outside SLS dan duplicate terlihat jelas;
- aksi destructive/merge tidak tersedia tanpa review.

## 1. Dashboard
Cards:
- Total tidak ditemukan
- Belum dicari
- Ada kandidat
- High confidence
- Di luar SLS
- Potential duplicate
- Verified
- Failed jobs

Chart/table:
- progres per kecamatan/kelurahan;
- distribusi confidence;
- top wilayah dengan unresolved record;
- provider success/error.

## 2. Business Records List
Columns:
- checkbox
- nama usaha
- code identity
- wilayah/SLS
- petugas
- search status
- best score
- match flag
- verification
- action

Filter sticky bar dan server-side pagination.

Bulk actions:
- Search selected
- Assign officer (permission)
- Export selected

## 3. Record Detail
Layout dua kolom desktop:
- kiri: source data, history, candidates table;
- kanan: map.

Candidate card:
- name/address
- provider
- score badge
- distance
- reason chips
- Open Maps
- Direction
- Set as primary
- Verify / Reject

## 4. Map Explorer
- marker source/reference SLS bila ada;
- marker candidate berdasarkan filter;
- cluster marker bila padat;
- click marker membuka side panel;
- tidak mengganti data hanya dari interaksi map.

## 5. Search Batch Monitor
- progress bar;
- total/queued/running/success/no-candidate/failed;
- provider errors;
- retry failed;
- cancel queued jobs.

## 6. Duplicate Review
Tampilan side-by-side source records + kandidat/location bersama.
Aksi:
- Confirm same entity
- Not duplicate
- Needs evidence

## 7. Verification Mobile View
Untuk petugas:
- nama usaha besar;
- alamat kandidat;
- map/button direction;
- callout alasan kandidat;
- tombol Verified / Not Found / Wrong Location;
- note textarea;
- optional capture current coordinate jika kebijakan mengizinkan.

## 8. Visual States
Gunakan label teks + ikon, jangan mengandalkan warna saja.
Contoh:
- High Confidence
- Perlu Review
- Di Luar SLS
- Potensi Duplikat
- Terverifikasi
