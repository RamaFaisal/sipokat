# Panduan Pengambilan Bukti Bab IV (B2 + B5)

> Dua pekerjaan dijadikan satu dokumen karena sumbernya sama: tiap skenario *blackbox* yang
> dijalankan sekalian menghasilkan gambar untuk Bab IV. Sekali jalan, dua keluaran.
> Disusun 2026-10-07 dari rute dan isi basis data lokal yang benar-benar ada, bukan perkiraan.
> Keluaran 1: kolom "Hasil aktual" pada Tabel 4.21 (pengujian). Keluaran 2: berkas Gambar 4.11 dst.

---

## 0. Aturan sebelum mulai

1. **Jangan jalankan seeder apa pun lagi** sesudah gambar mulai diambil (R7). Menambah penjualan
   mengubah C2, peringkat SAW, dan stok, sehingga gambar yang sudah diambil tidak lagi cocok
   dengan tabel di naskah.
2. Angka Bab IV adalah snapshot **7 Oktober 2026**, periode permintaan 8 Sep - 7 Okt. Tulis tanggal
   itu di Bab IV, karena C3 (sisa hari ke ED) menyusut sendiri tiap hari dan periode permintaan
   bawaan ikut bergeser, sehingga peringkat bisa berubah besok tanpa ada yang disentuh.

   **Sudah diukur (7 Okt vs 8 Okt):** sepuluh peringkat teratas **tidak berubah sama sekali**, Vi dan
   tingkatnya identik, jadi Tabel 4.19 aman. Tetapi **38 dari 130 obat berubah tingkat** dalam satu
   hari. Dua yang paling jauh bergeser, HUFANOXIL 500MG dan BIDIUM, skor C2-nya jatuh dari 5 ke 1
   (Vi 0,64 ke 0,40 dan 0,625 ke 0,385) karena seluruh permintaannya tercatat pada 8 September, dan
   tanggal itu keluar dari jendela 30 hari ketika periodenya bergeser satu hari.

   Konsekuensinya: kalau tabel 130 baris dilampirkan, beri tanggal snapshot pada lampirannya. Dan
   kalau bisa, ambil seluruh gambar pada hari yang sama dengan tanggal yang dipakai Bab IV.

   Ini juga bahan jawaban kalau penguji bertanya apakah hasilnya stabil: kepekaan itu sebagian
   berasal dari sifat data simulasinya, yang memecah penjualan tiap obat hanya menjadi 1 sampai 3
   transaksi, sehingga permintaan satu obat bisa menumpuk di satu tanggal. Pada pencatatan penjualan
   harian yang sesungguhnya, permintaan tersebar lebih rata dan C2 tidak sepeka ini terhadap batas
   periode.
3. Ukuran jendela **1366 x 768**, zoom peramban **100%**, sidebar Filament dibiarkan terbuka kecuali
   pada tabel lebar (SAW, kartu stok) yang lebih baik sidebar-nya ditutup supaya kolom tidak
   terpotong. Jangan memakai zoom 80% untuk memaksa tabel masuk, hasil cetaknya tidak terbaca.
4. Simpan berkas dengan nama yang sama seperti kolom "Berkas" di bawah, supaya penyisipan ke naskah
   tidak perlu menerka.
5. Ambil gambar **seluruh jendela peramban** (termasuk bilah alamat) hanya untuk Gambar 4.11.
   Sisanya cukup area isi halaman, tanpa bilah alamat.

## 1. Akun

| Peran | Email | Dipakai untuk |
|---|---|---|
| Admin | `admin@sipokat.com` | Seluruh skenario kecuali yang menguji pembatasan akses |
| Petugas Apotek | `sitirahmawati@sipokat.com` | Skenario 1b (akses master hanya baca) |
| Pemilik Apotek | `hendrawijaya@sipokat.com` | Skenario 1c (seluruhnya baca-saja) |

Catatan: ada akun keempat `test12@gmail.com` (nama "Anita", peran petugas) yang kelihatannya sisa
pengujian. Hapus atau ganti namanya sebelum mengambil Gambar 4.x yang memuat daftar pengguna, dan
sebelum deploy.

## 2. Kondisi data per 7 Okt 2026

Yang sudah siap dipakai:

| Kebutuhan gambar | Data yang ada |
|---|---|
| Obat berstok menipis | 2 obat: `OBT0095` NIFEDIPINE (min 200), `OBT0131` VITAMIN C PROMED (min 20) |
| Batch mendekati ED (≤ 90 hari) | 1 batch: `OBT0097` ORSADERM CR, batch 20127, ED 2026-11-01, sisa 12 |
| Obat berlapis banyak (FEFO) | `OBT0003` ALLOPURINOL 100MG NOVA, 3 lapisan bersisa: 904 (ED 2028-06-01), 5 (ED 2028-06-01), 150 (ED 2028-11-01) |
| Kartu stok per batch + HPP | `OBT0095` NIFEDIPINE, 1 lapisan, batch 54C4167, ED 2029-06-01, sisa 136 dari 300, HPP 160 |
| PO belum lengkap | `PO202609160001` (PBF MPI) dan `PO202610020001` (PBF PV), keduanya *partial* |
| RO per faktur | `RO202609300001`, faktur `02022/NPM/5/24`, 2 baris |
| Stok opname | `OPM202610010001` (2 item), `OPM202609300001` (2 item) |
| Peringkat SAW | 130 alternatif (seluruh obat aktif; 0 dikecualikan karena semuanya punya riwayat kartu stok), peringkat 1 NIFEDIPINE Vi 0,84 |

Yang **belum ada** dan perlu diputuskan:

- **0 batch kedaluwarsa yang masih bersisa.** Jalur retur/pemusnahan obat kedaluwarsa lewat opname
  tidak bisa difoto karena tidak ada datanya. Pilihan: tidak memasukkan jalur itu ke Bab IV, atau
  sengaja membuat satu batch ber-ED lampau lewat opname sebelum mengambil gambar.
- **Hanya 1 batch mendekati ED.** Gambar laporan "Akan Kedaluwarsa" akan berisi satu baris saja.
  Masih sah, tapi sadari gambarnya tipis.
- **Tidak ada PO berstatus *pending* maupun *closed*.** Kalau Bab IV mau menampilkan seluruh
  tingkatan status PO, dua status itu harus dibuat lebih dulu.

---

## 3. Tujuh skenario blackbox dan gambar yang dihasilkan

Isi kolom **Hasil aktual** dengan apa yang betul-betul terjadi (bukan menyalin kolom "Diharapkan"),
lalu simpan gambarnya dengan nama di kolom **Berkas**.

### Skenario 1 Login dan autentikasi (F-01) → Gambar 4.11

| Langkah | Diharapkan |
|---|---|
| 1. Buka `/admin/login` | Formulir email dan kata sandi tampil |
| 2. Isi email benar, kata sandi **salah**, tekan Masuk | Gagal, muncul pesan kesalahan, tetap di halaman login |
| 3. **Ambil gambar** saat pesan kesalahan tampil | `gambar-4-11b-login-gagal.png` |
| 4. Isi kredensial admin yang benar | Masuk ke dashboard |
| 5. **Ambil gambar** halaman login bersih (sebelum langkah 2) | `gambar-4-11-login.png` |

Dua gambar: satu formulir bersih untuk Gambar 4.11, satu kondisi gagal sebagai bukti skenario.

Tambahan hak akses (tidak wajib jadi gambar, tapi mengisi Tabel 4.21):

| Langkah | Diharapkan |
|---|---|
| 1b. Masuk sebagai `sitirahmawati@sipokat.com`, buka menu Obat | Daftar tampil, tombol Tambah/Ubah/Hapus tidak ada |
| 1c. Masuk sebagai `hendrawijaya@sipokat.com` | Menu hanya Dasbor, Laporan, Kartu Stok Obat, Kriteria SAW, dan Hitung Prioritas Restock; menu Penjualan, Pembelian, Stok Opname, Master Data, dan Pengaturan tidak ada; tanpa tombol tulis apa pun |
| 1d. Masuk sebagai `sitirahmawati@sipokat.com`, cari menu Laporan | Menu Laporan, Pengaturan, dan Manajemen Pengguna tidak ada (use case "Lihat Laporan Inventory" hanya Admin dan Pemilik) |

### Skenario 2 Kelola data obat (F-02) → Gambar 4.12

| Langkah | Diharapkan |
|---|---|
| 1. Buka `/admin/medicines` | Daftar 131 obat (130 aktif, 1 tidak aktif), data terbaru di atas |
| 2. **Ambil gambar** daftar | `gambar-4-12-daftar-obat.png` |
| 3. Tekan Tambah, perhatikan pratinjau kode | Kode `OBT####` berikutnya tampil otomatis, tidak bisa diketik |
| 4. **Ambil gambar** formulir kosong (5 isian) | `gambar-4-12b-form-obat.png` |
| 5. Isi nama yang sudah ada (mis. `NIFEDIPINE 10MG DEXA`), simpan | Ditolak, pesan nama sudah dipakai |
| 6. Isi obat baru dengan lengkap, simpan | Tersimpan, kode urut berikutnya terpasang |
| 7. Ubah lalu hapus obat uji itu | Perubahan tersimpan, penghapusan berhasil |

Catatan: hapus kembali obat uji dari langkah 6 sesudah selesai, supaya jumlah obat di naskah tetap
131 dan peringkat SAW tidak bertambah satu alternatif.

### Skenario 3 Catat obat masuk (F-03) → Gambar 4.13

| Langkah | Diharapkan |
|---|---|
| 1. Buka `/admin/receive-orders` | Daftar RO, satu baris per faktur |
| 2. Buka `RO202609300001` (faktur `02022/NPM/5/24`) | 2 baris, tiap baris punya batch dan ED |
| 3. **Ambil gambar** | `gambar-4-13-obat-masuk.png` |
| 4. Tekan Tambah, pilih PBF, pilih `PO202610020001` | Item PO bisa dicentang, baris terisi otomatis |
| 5. **Ambil gambar** formulir dengan baris kemasan terisi | `gambar-4-13b-form-ro.png` |
| 6. Isi satu baris tanpa batch, simpan | Ditolak, batch dan ED wajib |
| 7. Isi ED lebih awal dari tanggal terima | Ditolak |
| 8. Batalkan, jangan disimpan | Tidak ada RO baru |

Langkah 4 sampai 8 jangan disimpan. Menyimpan RO baru menambah lapisan stok dan mengubah HPP serta
peringkat SAW.

### Skenario 4 Catat obat keluar, termasuk kasus gagal (F-03) → Gambar 4.14 dan 4.15

| Langkah | Diharapkan |
|---|---|
| 1. Buka `/admin/orders/create` | Formulir penjualan |
| 2. Pilih `OBT0003` ALLOPURINOL 100MG NOVA, isi qty `999999` | Ditolak, pesan jumlah melebihi stok tersedia |
| 3. **Ambil gambar** pesan penolakan | `gambar-4-14b-stok-kurang.png` |
| 4. Ubah qty jadi `910` | Pratinjau alokasi menampilkan pemecahan ke tiga lapisan: 904 + 5 + 1 |
| 5. **Ambil gambar** pratinjau alokasi batch | `gambar-4-15-alokasi-fefo.png` |
| 6. Isi harga di bawah HPP (mis. `100`) | Ditolak, harga jual tidak boleh di bawah HPP |
| 7. Batalkan, **jangan disimpan**; buka `/admin/orders` | Daftar penjualan tampil |
| 8. **Ambil gambar** daftar | `gambar-4-14-obat-keluar.png` |

Langkah 7 penting: kalau penjualan 910 tablet ini disimpan, stok dan C2 ALLOPURINOL berubah dan
seluruh angka Bab IV harus dibuat ulang.

### Skenario 5 Notifikasi stok minimum dan kedaluwarsa (F-04) → Gambar 4.16

| Langkah | Diharapkan |
|---|---|
| 1. Jalankan `php artisan sipokat:check-stock-and-expiry` | Perintah selesai tanpa galat |
| 2. Muat ulang `/admin`, buka ikon lonceng | Notifikasi stok menipis (2 obat) dan batch mendekati ED (1 batch) |
| 3. **Ambil gambar** panel notifikasi terbuka | `gambar-4-16-notifikasi.png` |

Isi notifikasinya bergantung pada keputusan soal 7 penjualan manual. Kalau penjualan itu dihapus,
tidak ada lagi obat di bawah batas minimum dan skenario ini kehilangan isinya.

### Skenario 6 Perhitungan SAW, termasuk bobot tidak sah (F-06) → Gambar 4.18

| Langkah | Diharapkan |
|---|---|
| 1. Buka `/admin/saw-criterias` | Empat kriteria C1-C4, bobot 0,300 / 0,300 / 0,200 / 0,200 |
| 2. **Ambil gambar** | `gambar-4-18-kriteria-saw.png` |
| 3. Ubah bobot C1 jadi `0,500`, simpan | Ditolak, total bobot harus 1,000 |
| 4. **Ambil gambar** pesan penolakan | `gambar-4-18b-bobot-tidak-sah.png` |
| 5. **Kembalikan bobot C1 ke `0,300`** | Total kembali 1,000 |
| 6. Buka salah satu kriteria, lihat skala 1-5 | Skala sesuai Tabel 3.5-3.8 naskah |
| 7. **Ambil gambar** skala satu kriteria | `gambar-4-18c-skala-kriteria.png` |

Langkah 5 wajib. Bobot yang tertinggal salah membuat seluruh peringkat Bab IV tidak sah.

### Skenario 7 Hasil perangkingan (F-07) → Gambar 4.19 dan 4.20

| Langkah | Diharapkan |
|---|---|
| 1. Buka `/admin/saw-calculation` | Periode bawaan 30 hari terakhir, tabel peringkat terisi |
| 2. Periksa urutan | Vi menurun; peringkat 1 NIFEDIPINE 10MG DEXA Vi 0,84 |
| 3. **Ambil gambar** 10 baris teratas | `gambar-4-19-ranking-saw.png` |
| 4. Buka detail hitungan NIFEDIPINE | Nilai mentah, skor, normalisasi, Vi per kriteria |
| 5. **Ambil gambar** detail hitungan | `gambar-4-20-detail-hitungan.png` |
| 6. Perhatikan tingkat 3 dan 5 | Vi kembar bertingkat sama (peringkat padat) |
| 7. Centang 2-3 obat, tekan Buat PO | PO terbentuk per PBF, jumlah bawaan terisi |
| 8. **Ambil gambar** sebelum mengonfirmasi, lalu **batalkan** | `gambar-4-19c-buat-po.png` |

Langkah 8 jangan dikonfirmasi, kecuali Anda memang ingin PO baru ikut masuk data Bab IV.

---

## 4. Gambar yang tidak tercakup skenario

| Gambar | Halaman | Yang harus tampak | Berkas |
|---|---|---|---|
| 4.17 | `/admin/laporan-rekap` | Menu Laporan bertab, enam tab terlihat, ringkasan terisi | `gambar-4-17-laporan.png` |
| 4.21 | `/admin` | Kartu statistik 4 angka, tiga widget sebaris, grafik penjualan | `gambar-4-21-dashboard.png` |
| 4.22 | `/admin/medicine-stock-detail?record=222` (NIFEDIPINE) | Kartu stok per batch: Stok Awal di atas, mutasi urut naik, Stok Akhir di bawah, kolom HPP | `gambar-4-22-kartu-stok.png` |
| 4.23 | `/admin/medicine-stock-opnames` lalu buka `OPM202610010001` | Fisik per lapisan, selisih per batch, urut dari entri terlama | `gambar-4-23-opname.png` |
| 4.24 | `/admin/purchase-orders` | Status diturunkan dari penerimaan (*partial*, *received*) | `gambar-4-24-po.png` |
| 4.25 | `/admin/laporan-kedaluwarsa` | Baris ORSADERM CR, ED 2026-11-01 | `gambar-4-25-akan-kedaluwarsa.png` |

Id obat yang sering dipakai: NIFEDIPINE `222`, ALLOPURINOL NOVA `130`, ORSADERM CR `224`,
VITAMIN C PROMED `258`.

Gambar 4.11 sampai 4.23 sudah punya tempatnya masing-masing di `draft_isi_ta_4-5.md`, lengkap dengan
nomor dan judulnya, jadi tinggal disisipkan. Gambar 4.1 sampai 4.10 bukan tangkapan layar, melainkan
diagram rancangan (use case, activity, ERD) yang diekspor dari `UML-plan.md`. Gambar **4.24 (status PO)** dan **4.25 (laporan akan
kedaluwarsa)** bersifat opsional: keduanya belum dirujuk dari teks naskah, jadi ambil hanya kalau
Anda memang ingin menambahkannya, dan kalau tidak, lewati saja tanpa membuat lubang pada penomoran.

Urutan nomor gambar mengikuti urutan penyebutan di naskah: 4.1 sampai 4.10 diagram rancangan, lalu
4.11 login, 4.12 data obat, 4.13 obat masuk, 4.14 obat keluar, 4.15 alokasi FEFO, 4.16 notifikasi,
4.17 laporan, 4.18 kriteria dan bobot, 4.19 perangkingan SAW, 4.20 rincian perhitungan, 4.21
dashboard, 4.22 kartu stok per batch, 4.23 stok opname per batch.

---

## 5. Tabel 4.21 untuk disalin ke naskah

| No | Fitur | Skenario | Hasil diharapkan | Hasil aktual | Status |
|---|---|---|---|---|:---:|
| 1 | Login | Kredensial benar dan salah | Masuk saat benar, pesan gagal saat salah | | |
| 2 | Kelola Data Obat | Tambah, ubah, hapus, lihat | Data tersimpan dan tampil sesuai | | |
| 3 | Obat Masuk | Penerimaan beserta batch dan ED | Stok bertambah, kedaluwarsa tercatat | | |
| 4 | Obat Keluar | Qty melebihi stok dan dalam batas | Ditolak saat melebihi, tersimpan saat cukup | | |
| 5 | Notifikasi | Ada stok minimum atau mendekati ED | Notifikasi peringatan muncul | | |
| 6 | Perhitungan SAW | Σ bobot = 1 dan ≠ 1 | Jalan saat sah, ditolak saat tidak | | |
| 7 | Hasil Perangkingan | Tampilkan hasil SAW | Terurut Vi tertinggi ke terendah | | |

---

## 6. Sesudah selesai

1. Pastikan bobot kriteria kembali 0,300 / 0,300 / 0,200 / 0,200.
2. Pastikan tidak ada obat uji, RO uji, atau penjualan uji yang tertinggal tersimpan.
3. Buka ulang `/admin/saw-calculation` dan bandingkan peringkat 1 dengan Tabel 4.19 naskah. Kalau
   berbeda, ada langkah yang tersimpan padahal seharusnya dibatalkan.
4. Ambil `mysqldump` kedua sebagai kondisi "demo-ready" (A6/C5).
