# Revisi Penulisan Bab I-III

Checklist aktif. Basis: `draft TA 2 (Bab 1 - 3).pdf` vs `CLAUDE.md`, [[saw-normalization-decision]], `docs/UML-plan.md`.

## Selesai ✅
1. Diagram Use Case aktor Admin/Petugas/Pemilik + 7 use case sudah cocok Tabel 3.2/3.3.
2. Urutan Tujuan Penelitian sudah SAW → Inventory → Monitoring, sejalan Rumusan Masalah.

## Belum formatting

3. **Nomor gambar hilang** (Bab III). 6 gambar (Use Case, 4× Activity, ERD) tanpa nomor caption, tidak ada di Daftar Gambar, padahal teks 3.4.1 sudah menyebut "Gambar 3.3"–"3.6". → Tambahkan caption "Gambar 3.2"–"3.7" sesuai `UML-plan.md`, update Daftar Gambar.

4. **Daftar Isi Bab III belum sinkron dengan body**. Body 3.2 sudah benar (3.2.1–3.2.5), body 3.3 sudah benar (3.3.1–3.3.5), tapi Daftar Isi masih pakai nomor lama (3.3.1–3.3.5 untuk 3.2, angka polos "1."–"5." untuk 3.3). → Update Daftar Isi ikut body.

5. **Penomoran sub-bab 2.2 geser satu nomor**. Daftar Isi: 2.2.1 Sistem, 2.2.2 Sistem Inventory, ..., 2.2.7 Decision Support System (DSS). Body: langsung "2.2.1 Sistem Inventory" (gabungan), lalu geser jadi "2.2.6 Sistem Pendukung Keputusan (SPK)" judul beda juga (SPK vs DSS). → Pilih: tambah sub-bab "Sistem" terpisah di body, atau update Daftar Isi + samakan judul SPK/DSS.

6. **Typo "4. 4. Construction."** (Bab 3.1) dobel angka. → Jadi "4. Construction."

## Belum kode sudah berubah sejak checklist ini dibuat (ditambahkan 2026-10-03)

Tiga butir berikut sebelumnya ada di "Sudah sesuai, tidak perlu diubah". Dicek ulang ke kode sekarang
dan ternyata tidak lagi cocok, dipindah ke sini supaya tidak dianggap selesai.

9. **Tabel skala 3.5 (C1) dan 3.8 (C4) tidak cocok `SawCriteriaSeeder.php`.** Hanya Tabel 3.7 (C3)
   yang masih cocok. C1 di naskah stok absolut (≤10/11–30/31–60/61–100/>100), kode memakai rasio stok
   tersedia ÷ batas minimum (≤1,00/1,01–2,00/2,01–3,50/3,51–5,00/≥5,01). C4 di naskah "harga beli"
   dengan skala ≤10.000/10.001–25.000/25.001–50.000/50.001–100.000/>100.000, kode memakai HPP
   rata-rata bergerak dengan skala ≤2.000/2.001–10.000/10.001–50.000/50.001–100.000/≥100.001. →
   Tulis ulang kedua tabel memakai angka dari `CLAUDE.md` §4.
10. **Worked example 3.4.4 (Tabel 3.9–3.16) tidak bisa direproduksi dari sistem sekarang.** Dibangun
    di atas skala C1 dan C4 pada butir 9, dan kolom Stok tanpa batas minimum (tidak bisa jadi rasio).
    → Tulis ulang contoh dari obat sungguhan, bisa pakai 5 alternatif di `SawCalculationTest.php`
    (A1 0,90 · A2 0,74 · A4 0,5467 · A5 0,54 · A3 0,42) sebagai kerangka.
11. **Tabel 3.2 tidak lagi "rancangan", role sudah aktif.** `RoleSeeder` membuat `admin`/`petugas`/
    `pemilik` dengan matriks izin sejak 2026-09-27, dan tiap halaman Filament sudah memakai trait
    Shield. Framing "rancangan hak akses, role belum aktif" di Tabel 3.2 dan Bab 3.3.1 sekarang
    salah arah: yang perlu ditulis adalah peran yang sudah berjalan, bukan rencana. Bab IV 4.4
    (keterbatasan) dan Bab V saran #1 kemungkinan menyebut hal yang sama, periksa juga keduanya.

## Belum butuh verifikasi/keputusan konten

7. **Tahun sitasi Lubis & Rosnelly tidak konsisten**: 2 in-text Bab I = 2026, Tabel 2.1 = 2024, Daftar Pustaka = 2024. → Cek tahun asli di jurnal, samakan ke satu tahun di 4 lokasi. (Ejaan "Oktavia" sudah konsisten, tidak perlu diubah.)

8. **(Opsional) Sitasi Navia Rani (2022)** dipakai untuk definisi umum "sistem", tapi sumbernya tentang TOPSIS pemilihan kedelai. → Ganti rujukan yang lebih relevan, atau biarkan kalau dianggap cukup.

## Sudah sesuai, tidak perlu diubah
- Rumus normalisasi SAW (2.2.7, 3.4.3) cost `Min/X`, benefit `X/max`, konsisten kode.
- Tabel skala 3.7 (C3, sisa ED) arah natural, cocok `SawCriteriaSeeder.php`. (3.5 dan 3.8 pindah ke
  "Belum" di atas, lihat butir 9.)
- Teori Filament + versi stack (PHP 8.2, Laravel 12, Filament 4, Tailwind 4) di 2.2.5 & 3.5.
- Ejaan "Anugrah Husada" konsisten.
- Placeholder data lapangan (`【...】`) dipertahankan, belum mengarang data primer.
- Batasan Masalah poin 2 (penjualan) konsisten dengan cakupan sistem.

## Catatan
`docs/perbaikan_skripsi.md` = arsip keputusan lama (sudah dieksekusi semua). File ini = checklist aktif.
