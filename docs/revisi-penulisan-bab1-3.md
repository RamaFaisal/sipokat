# Revisi Penulisan Bab I-III

Checklist aktif. Basis: `draft TA 2 (Bab 1 - 3).pdf` vs `CLAUDE.md`, [[saw-normalization-decision]], `docs/UML-plan.md`.

> **Disusun ulang 2026-10-07** menurut urutan kerja menjelang pendaftaran sidang. Nomor butir lama
> dipertahankan di dalam kurung supaya tidak ada yang tercecer. Butir pada bagian A teks penggantinya
> **sudah tertulis lengkap** di [draft_isi_ta.md](draft_isi_ta.md), jadi pekerjaan yang tersisa hanya
> menyalin ke naskah asli, bukan menyusun ulang kalimatnya.

## A. Teks pengganti sudah siap, tinggal disalin ke naskah

Kerjakan bagian ini lebih dulu: inilah ketidaksesuaian yang paling mudah ditemukan penguji, karena
cukup membandingkan tabel di naskah dengan layar sistem.

**A1 (butir 9) Tabel 3.5 (C1) dan Tabel 3.8 (C4).** Naskah masih memakai skala lama: C1 sebagai
jumlah stok mutlak (≤10 / 11-30 / 31-60 / 61-100 / >100) dan C4 sebagai "harga beli"
(≤10.000 / ... / >100.000). Sistem memakai C1 sebagai rasio stok tersedia ÷ batas minimum
(≤1,00 / 1,01-2,00 / 2,01-3,50 / 3,51-5,00 / ≥5,01) dan C4 sebagai HPP rata-rata bergerak
(≤2.000 / 2.001-10.000 / 10.001-50.000 / 50.001-100.000 / ≥100.001). Tabel 3.6 (C2) juga berubah
ambangnya menjadi ≤10 / 11-30 / 31-65 / 66-100 / ≥101. Hanya Tabel 3.7 (C3) yang tidak berubah.
→ Ganti dengan Tabel 3.4 sampai 3.8 versi `draft_isi_ta.md` subbab 3.4.2, termasuk paragraf
pengantar tiap kriteria (C1 sudah memuat alasan memakai rasio, C4 alasan memakai HPP bukan harga
master, C3 alasan memakai batch terjauh).

**A2 (butir 10) Contoh perhitungan 3.4.4, Tabel 3.9 sampai 3.16.** Contoh lama menghasilkan
V1 = 0,96 dan dibangun di atas skala yang sudah tidak dipakai, sehingga tidak bisa direproduksi dari
sistem. → Ganti dengan contoh lima alternatif versi baru di `draft_isi_ta.md` subbab 3.4.4
(A1 0,90 · A2 0,74 · A4 0,5467 · A5 0,54 · A3 0,42). Angka contoh itu diambil dari skenario yang
sama dengan `tests/Feature/SawCalculationTest.php`, jadi bisa ditunjukkan asalnya kalau ditanya.

**A3 (butir 11) Tabel 3.2 dan paragraf penutup 3.3.1.** Naskah masih membingkai hak akses sebagai
"rancangan" yang "dapat diaktifkan pada tahap konfigurasi lanjutan". Peran `admin`, `petugas`, dan
`pemilik` sudah aktif sejak 2026-09-27 beserta matriks izinnya. → Ganti paragraf penutup 3.3.1
dengan versi `draft_isi_ta.md`. Periksa juga Bab IV 4.4 dan Bab V saran nomor 1, keduanya
kemungkinan menyebut hal yang sama.

**A4 (baru) Batasan Masalah.** Dua hal wajib: hapus pernyataan bahwa stok tidak dilacak per batch
(sudah tidak benar, sistem mencatat per batch beserta HPP), dan **tambahkan pengakuan bahwa data
penjualan Bab IV adalah simulasi** yang metodologinya disetujui pembimbing. Pengakuan itu hanya ada
di dua tempat, Batasan Masalah dan Bab IV, jadi tidak boleh hilang dari keduanya. Sekalian
ditambahkan: keluaran SAW berupa urutan prioritas bukan jumlah pesanan, skala C2 dan C4 satu set
untuk seluruh satuan jual, dan penanganan obat kedaluwarsa lewat Stok Opname.
→ Ganti seluruh daftar dengan 9 butir versi `draft_isi_ta.md` subbab 1.3.
Catatan: di `draft_isi_ta.md` bagian ini bernomor **1.3**, sedangkan catatan rencana lama menyebut
**1.4**. Pastikan dulu nomor yang dipakai naskah asli sebelum menyalin.

**A5 (baru) Perumusan model SAW 3.4.3.** Tiga aturan yang dipakai sistem belum tertulis di naskah:
alternatif dibatasi pada obat aktif yang punya minimal satu baris kartu stok (beserta jumlah obat
yang dikecualikan), skor 0 menghasilkan normalisasi 0, dan perangkingan memakai peringkat padat
("Tingkat") dengan tie-breaker rasio lalu permintaan lalu sisa ED. Langkah 2 juga masih menyebut
"jumlah stok" dan "harga beli" sebagai nama kriteria. → Ganti langkah 1, 2, 5, dan 7 dengan versi
`draft_isi_ta.md` subbab 3.4.3.

## B. Hanya bisa dikerjakan di naskah, tidak ada yang bisa disiapkan lebih dulu

**Diganti 2026-12-03:** atas masukan pembimbing, keenam diagram pindah dari Bab III ke Bab IV 4.1
(Gambar 4.1 sampai 4.10, kini sepuluh diagram). Di Bab III 3.4.1 hapus seluruh gambar diagram dan
teksnya, ganti dengan paragraf ringkas di `draft_isi_ta.md`. B1 dan B5 di bawah tidak berlaku lagi.

~~**B1 (butir 3) Nomor gambar hilang** (Bab III). Enam gambar (Use Case, 4x Activity, ERD) tanpa nomor
caption dan tidak ada di Daftar Gambar, padahal teks 3.4.1 sudah menyebut "Gambar 3.3" sampai
"3.6". → Tambahkan caption "Gambar 3.2" sampai "Gambar 3.7" sesuai `UML-plan.md`, lalu perbarui
Daftar Gambar.~~

**B2 (butir 4) Daftar Isi Bab III belum sinkron dengan body.** Body 3.2 sudah benar (3.2.1-3.2.5)
dan body 3.3 sudah benar (3.3.1-3.3.5), tetapi Daftar Isi masih memakai nomor lama (3.3.1-3.3.5
untuk 3.2, dan angka polos "1." sampai "5." untuk 3.3). → Perbarui Daftar Isi mengikuti body.

**B3 (butir 5) Penomoran sub-bab 2.2 geser satu nomor.** Daftar Isi: 2.2.1 Sistem, 2.2.2 Sistem
Inventory, sampai 2.2.7 Decision Support System (DSS). Body: langsung "2.2.1 Sistem Inventory"
(gabungan), lalu bergeser menjadi "2.2.6 Sistem Pendukung Keputusan (SPK)", judulnya pun berbeda
(SPK vs DSS). → Pilih salah satu: tambahkan sub-bab "Sistem" terpisah di body, atau perbarui Daftar
Isi sekalian menyamakan judul SPK/DSS.

**B4 (butir 6) Typo "4. 4. Construction."** (Bab 3.1), angkanya dobel. → Jadikan "4. Construction."

~~**B5 (baru) Ekspor enam gambar diagram.** Kode Mermaid-nya ada di `UML-plan.md` (Gambar 3.2 sampai
3.7). ERD dan Activity Diagram SAW **sudah diperbarui 2026-10-03** mengikuti skema sekarang, jadi
gambar lama yang sudah disisipkan ke naskah perlu diganti: tidak ada lagi tabel rak obat maupun
tabel riwayat SAW, dan langkah "Menyimpan Hasil Perhitungan" sudah hilang dari alur. → Render di
mermaid.live, ekspor PNG, ganti gambar di naskah.~~ Lihat catatan B1: ekspor sekarang mengikuti
Gambar 4.1 sampai 4.10 di `UML-plan.md`.

## C. Menunggu data atau keputusan di luar kendali penulisan

**C1 (butir 7) Tahun sitasi Lubis & Rosnelly tidak konsisten**: dua kutipan dalam teks Bab I memakai
2026, Tabel 2.1 memakai 2024, Daftar Pustaka memakai 2024. → Cek tahun asli di jurnalnya, samakan di
empat lokasi. (Ejaan "Oktavia" sudah konsisten, tidak perlu diubah.)

**C2 (butir 8, opsional) Sitasi Navia Rani (2022)** dipakai untuk definisi umum "sistem", padahal
sumbernya tentang TOPSIS pemilihan kedelai. → Ganti rujukan yang lebih relevan, atau biarkan kalau
dianggap cukup.

**C3 (baru) Placeholder data lapangan masih kosong.** Empat tempat di `draft_isi_ta.md` masih
bertanda `【...】` dan tidak boleh dikarang: Bab I 1.1 (jumlah jenis obat, cara pencatatan),
Bab 2.3 (alamat, tahun berdiri, cakupan layanan, jam buka, jumlah pemasok, jumlah pengelola),
Bab 3.2.2 (temuan observasi), dan Bab 3.2.3 (temuan wawancara). → Isi dari kunjungan ke apotek
memakai `instrumen_pengumpulan_data.md`.

**C4 (baru) Nama narasumber belum dikonfirmasi** untuk dicantumkan di 3.2.3 dan daftar lampiran.

## Sudah sesuai, tidak perlu diubah

- Rumus normalisasi SAW (2.2.8, 3.4.3) cost `Min/X`, benefit `X/max`, konsisten dengan kode.
- Tabel skala 3.7 (C3, sisa ED) arah natural, cocok `SawCriteriaSeeder.php`.
- Teori Filament + versi stack (PHP 8.2, Laravel 12, Filament 4, Tailwind 4) di 2.2.5 & 3.5.
- Ejaan "Anugrah Husada" konsisten.
- Diagram Use Case: aktor Admin/Petugas/Pemilik + 7 use case cocok Tabel 3.2/3.3 (butir 1 lama).
- Urutan Tujuan Penelitian sudah SAW → Inventory → Monitoring, sejalan Rumusan Masalah (butir 2 lama).
- Batasan Masalah poin penjualan konsisten dengan cakupan sistem.
- Rumusan Masalah dan Tujuan Penelitian sengaja **tidak** diubah ke istilah teknis ("rasio stok",
  "HPP"). Keduanya tetap memakai istilah umum "jumlah stok" dan "harga beli" sebagai kriteria
  konseptual, lalu Batasan Masalah butir 1 yang menjelaskan bentuk operasionalnya. Mengubah teks
  yang sudah terdaftar menimbulkan risiko lebih besar daripada manfaatnya.

## Catatan

Berkas ini adalah checklist aktif untuk Bab I-III. Alasan di balik tiap keputusan teknis yang
tercermin di bagian A ada di [rencana-revisi-2026-09.md](rencana-revisi-2026-09.md) (revisi
September) dan [analisa-tambahan-2026-09.md](analisa-tambahan-2026-09.md) §18 (revisi 1-3 Oktober).

Catatan 2026-10-07: versi sebelumnya merujuk `docs/perbaikan_skripsi.md` sebagai arsip keputusan
lama. Berkas itu tidak ada di repo dan tidak pernah tercatat di riwayat git, jadi rujukannya
dihapus. Kalau berkas itu memang ada di luar repo, simpan di `docs/` supaya rujukannya hidup lagi.
