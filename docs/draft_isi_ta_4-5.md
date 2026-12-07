# Draft Isi TA Bab IV & V

> File isi Bab IV dan V. Pendamping: `draft_isi_ta.md` (Bab I–III), `instrumen_pengumpulan_data.md`, `CLAUDE.md` (status sistem).
> Bagian bertanda `【...】` diisi dari data nyata / screenshot sistem. Jangan dikarang.
> **Diperbarui 2026-12-03.** Bab IV kini dibuka dengan 4.1 Perancangan Sistem (use case, activity
> diagram, ERD, struktur tabel) yang dipindahkan dari Bab III 3.4.1 atas masukan pembimbing, sehingga
> implementasi bergeser menjadi 4.2 dan nomor gambar serta tabel sesudahnya bertambah.
> Angka SAW pada 4.3 sudah terisi dari snapshot sistem 7 Oktober 2026
> (sumber: `storage/app/exports/bab4-saw-2026-10-07.csv`). Yang masih placeholder hanya dua jenis:
> **penyisipan gambar** (`【Gambar 4.x: ...】`: 10 diagram rancangan yang diekspor dari `UML-plan.md`, lalu 13 tangkapan layar, masing-masing menyebut menu, rute, isi yang harus tampak, dan nama berkas) dan **kolom hasil aktual pengujian
> blackbox** pada Tabel 4.21. Keduanya menuntut sesi di peramban, panduannya di
> [bukti-bab4.md](bukti-bab4.md).
> Penomoran Gambar 4.1 sampai 4.23 dan Tabel 4.1 sampai 4.21 sudah urut sesuai urutan penyebutan,
> jadi jangan digeser lagi kecuali ada gambar yang ditambah atau dibuang.
> Catatan kerja lengkap (dependensi, urutan pengerjaan) ada di bagian bawah file.

---

# BAB IV HASIL DAN PEMBAHASAN

Bab ini memaparkan hasil perancangan dan pembangunan sistem inventory obat berbasis web yang terintegrasi dengan Sistem Pendukung Keputusan metode SAW, hasil perhitungan SAW dengan data aktual Apotek Anugrah Husada, hasil pengujian sistem, serta pembahasan yang menjawab rumusan masalah penelitian.

## 4.1 Perancangan Sistem

Perancangan sistem merupakan hasil tahap *modeling* pada metode *Prototyping* yang diuraikan pada subbab 3.4. Rancangan disusun dari kebutuhan pengguna pada Tabel 3.2 dan kebutuhan fungsional F-01 sampai F-07 pada Tabel 3.3, lalu dituangkan dalam tiga bentuk: *use case diagram* untuk menggambarkan siapa melakukan apa terhadap sistem, *activity diagram* untuk menggambarkan alur setiap proses utama, serta perancangan basis data berupa *Entity Relationship Diagram* (ERD) dan struktur tabel. Rancangan inilah yang menjadi acuan pembangunan sistem pada subbab 4.2.

### 4.1.1 Use Case Diagram

Sistem memiliki tiga aktor sesuai pembagian peran pada Tabel 3.2. Definisi tiap aktor disajikan pada Tabel 4.1.

**Tabel 4.1. Definisi Aktor**

| No | Aktor | Deskripsi |
|---|---|---|
| 1 | Admin | Apoteker penanggung jawab. Memiliki akses penuh, termasuk mengelola pengguna dan hak akses, data master, serta kriteria dan bobot SAW. |
| 2 | Petugas Apotek | Staf yang menjalankan transaksi harian: pesanan pembelian, penerimaan obat, penjualan, dan stok opname. Data master hanya dapat dilihat. |
| 3 | Pemilik atau Manajer | Pihak yang memantau kondisi persediaan dan hasil rekomendasi restock. Seluruh aksesnya bersifat baca-saja. |

Interaksi ketiga aktor dengan sistem digambarkan pada Gambar 4.1.

【Gambar 4.1: ekspor diagram Mermaid dari `docs/UML-plan.md` bagian "Gambar 4.1 Use Case Diagram Sistem" (tiga aktor, 15 use case, satu relasi include dan satu relasi extend)】

**Gambar 4. 1. Use Case Diagram Sistem**

Gambar 4.1 memuat 15 use case yang masing-masing diturunkan dari satu kebutuhan fungsional. Use case "Lihat Hasil Perangkingan" mencakup (*include*) "Hitung Prioritas Restock" karena perangkingan selalu dihitung ulang atas kondisi data terkini setiap kali halamannya dibuka. Use case "Buat PO dari Hasil Perangkingan" merupakan perluasan (*extend*) dari "Lihat Hasil Perangkingan", karena pengguna dapat langsung memesan obat yang berada di peringkat atas tanpa berpindah menu. Deskripsi setiap use case disajikan pada Tabel 4.2.

**Tabel 4.2. Definisi Use Case**

| Kode | Use Case | Aktor | Deskripsi | Kebutuhan |
|---|---|---|---|---|
| UC-01 | Login | Admin, Petugas, Pemilik | Masuk ke sistem dengan email dan kata sandi, lalu diarahkan ke dashboard sesuai hak akses. | F-01 |
| UC-02 | Kelola Pengguna dan Hak Akses | Admin | Menambah, mengubah, dan menghapus akun pengguna serta menetapkan perannya. | F-01 |
| UC-03 | Kelola Data Obat | Admin | Menambah, mengubah, menghapus, melihat, dan mengimpor data obat dari berkas Excel. Kode obat dibuat otomatis. | F-02 |
| UC-04 | Kelola Data PBF dan Satuan | Admin | Mengelola data pedagang besar farmasi dan satuan yang dipakai pada data obat dan transaksi. | F-02 |
| UC-05 | Kelola Pesanan Pembelian | Admin, Petugas | Mencatat pesanan pembelian (PO) per PBF setelah pesanan dikonfirmasi ke PBF. | F-03 |
| UC-06 | Catat Penerimaan Obat | Admin, Petugas | Mencatat obat masuk per faktur PBF beserta nomor batch dan tanggal kedaluwarsa, dengan atau tanpa PO. | F-03 |
| UC-07 | Catat Penjualan | Admin, Petugas | Mencatat obat keluar. Stok dikurangi otomatis dari batch dengan kedaluwarsa terdekat (FEFO). | F-03 |
| UC-08 | Kelola Stok Opname | Admin, Petugas | Mencocokkan jumlah fisik per batch dengan catatan sistem dan mencatat selisihnya sebagai penyesuaian. | F-03 |
| UC-09 | Lihat Kartu Stok | Admin, Petugas, Pemilik | Melihat mutasi masuk dan keluar setiap obat per batch beserta harga pokoknya. | F-05 |
| UC-10 | Terima Notifikasi Stok Minimum dan Kedaluwarsa | Admin, Petugas, Pemilik | Menerima peringatan harian atas obat di bawah batas minimum dan batch yang mendekati kedaluwarsa. | F-04 |
| UC-11 | Lihat Laporan Inventory | Admin, Petugas, Pemilik | Melihat dan mengekspor laporan rekap, *fast/slow moving*, obat akan kedaluwarsa, stok per obat, pembelian per PBF, dan hasil stok opname. | F-05 |
| UC-12 | Kelola Kriteria dan Bobot SAW | Admin | Mengatur kriteria, jenis (*cost/benefit*), bobot, dan skala penilaian SAW. | F-06 |
| UC-13 | Hitung Prioritas Restock | Admin, Petugas, Pemilik | Sistem menghitung nilai preferensi SAW seluruh obat yang memenuhi syarat sebagai alternatif. | F-06 |
| UC-14 | Lihat Hasil Perangkingan | Admin, Petugas, Pemilik | Melihat urutan prioritas restock beserta rincian perhitungan setiap obat. | F-07 |
| UC-15 | Buat PO dari Hasil Perangkingan | Admin, Petugas | Memilih obat pada tabel perangkingan lalu membuat pesanan pembelian untuk satu PBF. | F-06, F-03 |

### 4.1.2 Activity Diagram

*Activity diagram* menggambarkan urutan aktivitas pada setiap proses utama, termasuk titik keputusan tempat sistem melakukan validasi. Rancangan disusun untuk delapan proses, yaitu login, pengelolaan data obat, pesanan pembelian, penerimaan obat, penjualan, stok opname, notifikasi, dan perhitungan prioritas restock.

**1. Activity Diagram Login**

Pengguna memasukkan email dan kata sandi. Sistem memeriksa kredensial; bila tidak cocok, pesan kesalahan ditampilkan dan pengguna kembali ke formulir. Bila cocok, sistem memuat peran pengguna dan menampilkan dashboard beserta menu sesuai hak aksesnya. Alur ini ditunjukkan pada Gambar 4.2.

【Gambar 4.2: ekspor diagram Mermaid dari `docs/UML-plan.md` bagian "Gambar 4.2 Activity Diagram Login"】

**Gambar 4. 2. Activity Diagram Login**

**2. Activity Diagram Pengelolaan Data Obat**

Admin mengisi lima isian obat, yaitu nama, kategori, satuan jual, kemasan beli beserta isinya, dan batas minimum. Sistem menolak nama yang sudah dipakai obat lain. Untuk obat baru, sistem membuat kode `OBT####` secara berurutan sebelum data disimpan. Selain lewat formulir, data obat dapat dimasukkan sekaligus melalui impor berkas Excel yang divalidasi baris demi baris. Alur ini ditunjukkan pada Gambar 4.3.

【Gambar 4.3: ekspor diagram Mermaid dari `docs/UML-plan.md` bagian "Gambar 4.3 Activity Diagram Pengelolaan Data Obat"】

**Gambar 4. 3. Activity Diagram Pengelolaan Data Obat**

**3. Activity Diagram Pesanan Pembelian**

Pesanan pembelian dibuat setelah pesanan dikonfirmasi ke PBF. Pengguna memilih PBF, lalu menambahkan obat beserta jumlah dan harga dalam kemasan beli. Sistem mengonversi jumlah tersebut ke satuan jual, membuat nomor PO, dan menetapkan status *pending*. Status kemudian berubah dengan sendirinya mengikuti penerimaan yang merujuk PO tersebut. Alur ini ditunjukkan pada Gambar 4.4.

【Gambar 4.4: ekspor diagram Mermaid dari `docs/UML-plan.md` bagian "Gambar 4.4 Activity Diagram Pesanan Pembelian"】

**Gambar 4. 4. Activity Diagram Pesanan Pembelian**

**4. Activity Diagram Penerimaan Obat (Obat Masuk)**

Satu penerimaan mewakili satu faktur PBF. Pengguna memilih PBF dan mengisi nomor faktur, lalu memilih apakah penerimaan merujuk PO. Bila ya, item PO yang datang dicentang sehingga baris terisi otomatis; bila tidak, baris diisi manual. Setiap baris wajib memiliki nomor batch dan bulan-tahun kedaluwarsa yang lebih lama dari tanggal terima. Setelah lolos validasi, sistem mengonversi jumlah ke satuan jual, mencatat setiap baris sebagai lapisan stok baru, menghitung ulang harga pokok rata-rata bergerak, lalu memperbarui status PO dan status stok obat. Alur ini ditunjukkan pada Gambar 4.5.

【Gambar 4.5: ekspor diagram Mermaid dari `docs/UML-plan.md` bagian "Gambar 4.5 Activity Diagram Penerimaan Obat"】

**Gambar 4. 5. Activity Diagram Penerimaan Obat**

**5. Activity Diagram Penjualan (Obat Keluar)**

Pengguna memilih obat dan jumlahnya. Sistem menampilkan stok tersedia dan pratinjau alokasi batch. Dua validasi dijalankan: jumlah tidak boleh melebihi stok tersedia, dan harga jual tidak boleh di bawah harga pokok. Setelah keduanya terpenuhi, sistem menyimpan penjualan dan mengurangi stok dari batch dengan tanggal kedaluwarsa terdekat lebih dahulu (FEFO), dengan memecah pengeluaran ke beberapa batch bila satu batch tidak mencukupi. Alur ini ditunjukkan pada Gambar 4.6.

【Gambar 4.6: ekspor diagram Mermaid dari `docs/UML-plan.md` bagian "Gambar 4.6 Activity Diagram Penjualan"】

**Gambar 4. 6. Activity Diagram Penjualan**

**6. Activity Diagram Stok Opname**

Pengguna memilih obat, lalu sistem menampilkan setiap batch yang masih bersisa beserta sisa menurut catatan. Pengguna mengisi jumlah fisik per batch. Batch yang ditemukan secara fisik tetapi belum tercatat dapat ditambahkan sebagai batch baru. Untuk setiap batch yang jumlahnya berbeda, sistem mencatat penyesuaian keluar (bila fisik kurang) atau masuk (bila fisik lebih) pada batch tersebut, lalu menghitung ulang harga pokok. Jalur ini juga dipakai untuk mencatat retur atau pemusnahan obat kedaluwarsa. Alur ini ditunjukkan pada Gambar 4.7.

【Gambar 4.7: ekspor diagram Mermaid dari `docs/UML-plan.md` bagian "Gambar 4.7 Activity Diagram Stok Opname"】

**Gambar 4. 7. Activity Diagram Stok Opname**

**7. Activity Diagram Notifikasi Stok Minimum dan Kedaluwarsa**

Proses ini dijalankan penjadwal sistem setiap hari pukul 08.00 tanpa tindakan pengguna. Sistem menghitung ulang status stok seluruh obat aktif, lalu memeriksa dua kondisi: obat dengan stok tersedia di bawah batas minimum, dan batch bersisa yang kedaluwarsa dalam 90 hari ke depan. Bila salah satu kondisi ditemukan, sistem mengirim notifikasi ke seluruh pengguna. Alur ini ditunjukkan pada Gambar 4.8.

【Gambar 4.8: ekspor diagram Mermaid dari `docs/UML-plan.md` bagian "Gambar 4.8 Activity Diagram Notifikasi"】

**Gambar 4. 8. Activity Diagram Notifikasi Stok Minimum dan Kedaluwarsa**

**8. Activity Diagram Perhitungan Prioritas Restock (SAW)**

Saat halaman atau dashboard prioritas restock dibuka, sistem mengambil kriteria aktif dan memeriksa bahwa total bobotnya sama dengan 1. Bila tidak, perhitungan dihentikan dan peringatan ditampilkan. Bila valid, sistem mengambil obat aktif yang memiliki kartu stok, menghitung nilai mentah C1 sampai C4, mengonversinya ke skala 1 sampai 5, menormalisasi matriks, menghitung nilai preferensi, lalu mengurutkan hasilnya dengan peringkat padat. Hasil perhitungan dipakai ulang selama kartu stok, data obat, dan kriteria belum berubah. Alur ini ditunjukkan pada Gambar 4.9.

【Gambar 4.9: ekspor diagram Mermaid dari `docs/UML-plan.md` bagian "Gambar 4.9 Activity Diagram Perhitungan Prioritas Restock (SAW)"】

**Gambar 4. 9. Activity Diagram Perhitungan Prioritas Restock**

### 4.1.3 Perancangan Basis Data

Basis data dirancang agar setiap mutasi stok tercatat per batch, karena kriteria C1, C3, dan C4 bergantung pada sisa stok, tanggal kedaluwarsa, dan harga pokok per batch. Rancangan data digambarkan dalam ERD notasi Chen pada Gambar 4.10, dengan simbol sesuai Tabel 2.x pada subbab 2.2.6.

【Gambar 4.10: `docs/gambar/gambar-4-10-erd-chen.png` (sumber dapat diedit: `gambar-4-10-erd-chen.drawio`), ERD notasi Chen mengikuti `docs/UML-plan.md` bagian "Rancangan Teks ERD Notasi Chen" (11 entitas, 19 relasi, 4 relasi M:N beratribut). Ekspor PNG beresolusi tinggi agar nama atribut terbaca saat dicetak】

**Gambar 4. 10. Entity Relationship Diagram (ERD)**

ERD pada Gambar 4.10 terdiri atas sebelas entitas yang namanya mengikuti nama tabel pada basis data, yaitu `users` (pengguna), `medicine_categories` (kategori), `units` (satuan), `suppliers` (PBF), `medicines` (obat), `purchase_orders` (pesanan pembelian), `receive_orders` (penerimaan), `orders` (penjualan), `medicine_stock_opnames` (stok opname), `medicine_stocks` (kartu stok), dan `saw_criteria` (kriteria SAW). Entitas `medicines` berada di pusat diagram karena setiap transaksi bermuara padanya. Empat transaksi, yaitu Pesanan Pembelian, Penerimaan, Penjualan, dan Stok Opname, masing-masing berelasi banyak ke banyak (M:N) dengan `medicines`, karena satu transaksi dapat memuat banyak obat dan satu obat dapat muncul pada banyak transaksi. Atribut pada keempat relasi tersebut, seperti jumlah, harga, nomor batch, dan tanggal kedaluwarsa, disimpan sebagai tabel detail tersendiri. Relasi lainnya bersifat satu ke banyak (1:N), misalnya satu kategori mengelompokkan banyak obat dan satu PBF menerima banyak pesanan pembelian. Entitas `users` digambar dua kali agar garis relasinya tidak saling memotong.

Pusat pencatatan stok adalah entitas Kartu Stok (tabel `medicine_stocks`). Setiap baris masuk (D) dari penerimaan atau stok opname membentuk satu lapisan stok yang membawa nomor batch, tanggal kedaluwarsa, dan harga beli per satuan jual. Setiap baris keluar (C) dari penjualan atau stok opname menunjuk lapisan asalnya melalui kolom `layer_stock_id`, sehingga sisa setiap batch dapat dihitung. Tabel `saw_criteria` berdiri sendiri karena hanya dibaca saat perhitungan SAW, sedangkan hasil perhitungannya tidak disimpan. Tabel bawaan kerangka kerja (sesi, *cache*, antrean, notifikasi, impor/ekspor) serta tabel peran dan hak akses dari pustaka Spatie Permission tidak diuraikan karena bukan bagian dari rancangan data bisnis. Sebelas entitas dan empat relasi M:N tersebut menghasilkan lima belas tabel, yang strukturnya disajikan pada Tabel 4.3 sampai Tabel 4.17.

**Tabel 4.3. Struktur Tabel `users`**

| No | Kolom | Tipe Data | Keterangan |
|---|---|---|---|
| 1 | id | bigint unsigned | Primary key |
| 2 | name | varchar(255) | Nama pengguna |
| 3 | email | varchar(255) | Email untuk login, unik |
| 4 | email_verified_at | timestamp | Waktu verifikasi email, boleh kosong |
| 5 | password | varchar(255) | Kata sandi dalam bentuk hash |
| 6 | remember_token | varchar(100) | Token sesi "ingat saya" |
| 7 | created_at, updated_at | timestamp | Waktu dibuat dan diubah |

**Tabel 4.4. Struktur Tabel `units`**

| No | Kolom | Tipe Data | Keterangan |
|---|---|---|---|
| 1 | id | bigint unsigned | Primary key |
| 2 | name | varchar(255) | Nama satuan, mis. Tablet, Strip, Box |
| 3 | alias | varchar(255) | Singkatan satuan |
| 4 | created_at, updated_at | timestamp | Waktu dibuat dan diubah |
| 5 | deleted_at | timestamp | Penanda hapus lunak (*soft delete*) |

**Tabel 4.5. Struktur Tabel `medicine_categories`**

| No | Kolom | Tipe Data | Keterangan |
|---|---|---|---|
| 1 | id | bigint unsigned | Primary key |
| 2 | name | varchar(255) | Nama golongan: Obat Bebas, Obat Keras, Alat Kesehatan |
| 3 | alias | varchar(255) | Singkatan golongan, boleh kosong |
| 4 | description | varchar(255) | Keterangan, boleh kosong |
| 5 | created_at, updated_at | timestamp | Waktu dibuat dan diubah |
| 6 | deleted_at | timestamp | Penanda hapus lunak |

**Tabel 4.6. Struktur Tabel `suppliers`**

| No | Kolom | Tipe Data | Keterangan |
|---|---|---|---|
| 1 | id | bigint unsigned | Primary key |
| 2 | code | varchar(255) | Kode PBF dari inisial nama, unik, dibuat otomatis |
| 3 | name | varchar(255) | Nama PBF |
| 4 | address | varchar(255) | Alamat, boleh kosong |
| 5 | phone | varchar(255) | Nomor telepon, boleh kosong |
| 6 | fax | varchar(255) | Nomor faks, boleh kosong |
| 7 | status | enum('active','inactive') | Status PBF |
| 8 | created_at, updated_at | timestamp | Waktu dibuat dan diubah |
| 9 | deleted_at | timestamp | Penanda hapus lunak |

**Tabel 4.7. Struktur Tabel `medicines`**

| No | Kolom | Tipe Data | Keterangan |
|---|---|---|---|
| 1 | id | bigint unsigned | Primary key |
| 2 | code | varchar(255) | Kode obat `OBT####`, unik, dibuat otomatis |
| 3 | name | varchar(255) | Nama obat |
| 4 | category_id | bigint unsigned | Foreign key ke `medicine_categories` |
| 5 | unit_id | bigint unsigned | Foreign key ke `units`, satuan jual sekaligus satuan kartu stok |
| 6 | pack_unit_id | bigint unsigned | Foreign key ke `units`, satuan kemasan beli dari PBF |
| 7 | pack_size | int unsigned | Isi satu kemasan beli dalam satuan jual |
| 8 | min_stock | int | Batas stok minimum dalam satuan jual |
| 9 | stock_status | enum('available','almost_empty','empty') | Status stok hasil perhitungan sistem |
| 10 | status | enum('active','inactive') | Status obat; hanya obat aktif yang dihitung SAW |
| 11 | created_at, updated_at | timestamp | Waktu dibuat dan diubah |
| 12 | deleted_at | timestamp | Penanda hapus lunak |

**Tabel 4.8. Struktur Tabel `purchase_orders`**

| No | Kolom | Tipe Data | Keterangan |
|---|---|---|---|
| 1 | id | bigint unsigned | Primary key |
| 2 | po_number | varchar(255) | Nomor PO, unik, dibuat otomatis |
| 3 | supplier_id | bigint unsigned | Foreign key ke `suppliers` |
| 4 | po_date | date | Tanggal pesanan |
| 5 | status_receive_order | enum('pending','partial','received','closed') | Status penerimaan, diturunkan dari penerimaan yang merujuk PO |
| 6 | created_by | bigint unsigned | Foreign key ke `users`, pembuat PO |
| 7 | created_at, updated_at | timestamp | Waktu dibuat dan diubah |
| 8 | deleted_at | timestamp | Penanda hapus lunak |

**Tabel 4.9. Struktur Tabel `purchase_order_items`**

| No | Kolom | Tipe Data | Keterangan |
|---|---|---|---|
| 1 | id | bigint unsigned | Primary key |
| 2 | purchase_order_id | bigint unsigned | Foreign key ke `purchase_orders` |
| 3 | medicine_id | bigint unsigned | Foreign key ke `medicines` |
| 4 | pack_unit_id | bigint unsigned | Foreign key ke `units`, kemasan saat dipesan |
| 5 | pack_size | int unsigned | Isi kemasan saat dipesan |
| 6 | pack_qty | int unsigned | Jumlah dalam kemasan |
| 7 | qty | int | Jumlah dalam satuan jual (pack_qty × pack_size) |
| 8 | price | decimal(15,2) | Harga per satuan jual |
| 9 | pack_price | decimal(15,2) | Harga per kemasan |
| 10 | created_at, updated_at | timestamp | Waktu dibuat dan diubah |
| 11 | deleted_at | timestamp | Penanda hapus lunak |

**Tabel 4.10. Struktur Tabel `receive_orders`**

| No | Kolom | Tipe Data | Keterangan |
|---|---|---|---|
| 1 | id | bigint unsigned | Primary key |
| 2 | receive_order_number | varchar(255) | Nomor penerimaan, unik, dibuat otomatis |
| 3 | invoice_number | varchar(255) | Nomor faktur PBF, unik per PBF |
| 4 | purchase_order_id | bigint unsigned | Foreign key ke `purchase_orders`, boleh kosong bila tanpa PO |
| 5 | supplier_id | bigint unsigned | Foreign key ke `suppliers` |
| 6 | receive_date | date | Tanggal terima |
| 7 | received_by | bigint unsigned | Foreign key ke `users`, penerima barang |
| 8 | created_at, updated_at | timestamp | Waktu dibuat dan diubah |
| 9 | deleted_at | timestamp | Penanda hapus lunak |

**Tabel 4.11. Struktur Tabel `receive_order_items`**

| No | Kolom | Tipe Data | Keterangan |
|---|---|---|---|
| 1 | id | bigint unsigned | Primary key |
| 2 | receive_order_id | bigint unsigned | Foreign key ke `receive_orders` |
| 3 | medicine_id | bigint unsigned | Foreign key ke `medicines` |
| 4 | pack_unit_id | bigint unsigned | Foreign key ke `units`, kemasan pada faktur |
| 5 | pack_size | int unsigned | Isi kemasan pada faktur |
| 6 | pack_qty | int unsigned | Jumlah dalam kemasan |
| 7 | medicine_name | varchar(255) | Nama obat saat diterima |
| 8 | qty | int | Jumlah dalam satuan jual |
| 9 | price | decimal(15,2) | Harga beli per satuan jual |
| 10 | pack_price | decimal(15,2) | Harga beli per kemasan |
| 11 | batch_number | varchar(255) | Nomor batch |
| 12 | expired_date | date | Tanggal kedaluwarsa (tanggal 1 pada bulan ED) |
| 13 | created_at, updated_at | timestamp | Waktu dibuat dan diubah |
| 14 | deleted_at | timestamp | Penanda hapus lunak |

**Tabel 4.12. Struktur Tabel `orders`**

| No | Kolom | Tipe Data | Keterangan |
|---|---|---|---|
| 1 | id | bigint unsigned | Primary key |
| 2 | order_code | varchar(255) | Nomor penjualan, unik, dibuat otomatis |
| 3 | order_date | date | Tanggal penjualan |
| 4 | grand_total | decimal(15,2) | Total nilai penjualan |
| 5 | note | varchar(255) | Catatan, boleh kosong |
| 6 | created_by | bigint unsigned | Foreign key ke `users`, pencatat penjualan |
| 7 | created_at, updated_at | timestamp | Waktu dibuat dan diubah |
| 8 | deleted_at | timestamp | Penanda hapus lunak |

**Tabel 4.13. Struktur Tabel `order_items`**

| No | Kolom | Tipe Data | Keterangan |
|---|---|---|---|
| 1 | id | bigint unsigned | Primary key |
| 2 | order_id | bigint unsigned | Foreign key ke `orders` |
| 3 | medicine_id | bigint unsigned | Foreign key ke `medicines` |
| 4 | medicine_name | varchar(255) | Nama obat saat dijual |
| 5 | qty | int | Jumlah dalam satuan jual |
| 6 | price | decimal(15,2) | Harga jual per satuan jual |
| 7 | created_at, updated_at | timestamp | Waktu dibuat dan diubah |
| 8 | deleted_at | timestamp | Penanda hapus lunak |

**Tabel 4.14. Struktur Tabel `medicine_stocks` (Kartu Stok)**

| No | Kolom | Tipe Data | Keterangan |
|---|---|---|---|
| 1 | id | bigint unsigned | Primary key |
| 2 | medicine_id | bigint unsigned | Foreign key ke `medicines` |
| 3 | qty | int | Jumlah mutasi dalam satuan jual |
| 4 | type_account | enum('D','C') | D = masuk (membentuk lapisan), C = keluar |
| 5 | batch_number | varchar(255) | Nomor batch, terisi pada baris D |
| 6 | expired_date | date | Tanggal kedaluwarsa, terisi pada baris D |
| 7 | date | date | Tanggal mutasi |
| 8 | receive_order_id | bigint unsigned | Foreign key ke `receive_orders`, sumber baris D dari penerimaan |
| 9 | receive_order_item_id | bigint unsigned | Foreign key ke `receive_order_items` |
| 10 | layer_stock_id | bigint unsigned | Foreign key ke `medicine_stocks`, lapisan asal baris C |
| 11 | medicine_stock_opname_id | bigint unsigned | Foreign key ke `medicine_stock_opnames`, sumber penyesuaian |
| 12 | order_id | bigint unsigned | Foreign key ke `orders`, sumber baris C dari penjualan |
| 13 | hpp | decimal(15,2) | Harga beli per satuan jual pada lapisan |
| 14 | hpp_avg | int unsigned | Harga pokok rata-rata bergerak setelah baris ini |
| 15 | description | varchar(255) | Keterangan mutasi |
| 16 | created_by | bigint unsigned | Foreign key ke `users` |
| 17 | created_at, updated_at | timestamp | Waktu dibuat dan diubah |

**Tabel 4.15. Struktur Tabel `medicine_stock_opnames`**

| No | Kolom | Tipe Data | Keterangan |
|---|---|---|---|
| 1 | id | bigint unsigned | Primary key |
| 2 | opname_number | varchar(255) | Nomor opname, unik, dibuat otomatis |
| 3 | opname_date | date | Tanggal opname |
| 4 | status | enum('in_stock','not_in_stock') | Status hasil opname |
| 5 | description | text | Keterangan, boleh kosong |
| 6 | created_by | bigint unsigned | Foreign key ke `users` |
| 7 | created_at, updated_at | timestamp | Waktu dibuat dan diubah |
| 8 | deleted_at | timestamp | Penanda hapus lunak |

**Tabel 4.16. Struktur Tabel `medicine_stock_opname_items`**

| No | Kolom | Tipe Data | Keterangan |
|---|---|---|---|
| 1 | id | bigint unsigned | Primary key |
| 2 | medicine_stock_opname_id | bigint unsigned | Foreign key ke `medicine_stock_opnames` |
| 3 | medicine_id | bigint unsigned | Foreign key ke `medicines` |
| 4 | layer_stock_id | bigint unsigned | Foreign key ke `medicine_stocks`, batch yang disesuaikan; kosong bila batch baru |
| 5 | batch_number | varchar(255) | Nomor batch |
| 6 | expired_date | date | Tanggal kedaluwarsa |
| 7 | qty | int | Jumlah selisih dalam satuan jual |
| 8 | hpp | decimal(15,2) | Harga pokok untuk penyesuaian |
| 9 | note | varchar(200) | Catatan, mis. retur atau pemusnahan |
| 10 | type_account | enum('D','C') | D = fisik lebih, C = fisik kurang |
| 11 | created_at, updated_at | timestamp | Waktu dibuat dan diubah |
| 12 | deleted_at | timestamp | Penanda hapus lunak |

**Tabel 4.17. Struktur Tabel `saw_criteria`**

| No | Kolom | Tipe Data | Keterangan |
|---|---|---|---|
| 1 | id | bigint unsigned | Primary key |
| 2 | code | varchar(10) | Kode kriteria C1 sampai C4, unik |
| 3 | name | varchar(255) | Nama kriteria |
| 4 | type | enum('cost','benefit') | Jenis kriteria |
| 5 | weight | decimal(4,3) | Bobot kriteria; total bobot kriteria aktif harus 1,000 |
| 6 | scale_rules | json | Aturan konversi nilai mentah ke skor 1 sampai 5 |
| 7 | description | text | Keterangan, boleh kosong |
| 8 | sort_order | smallint unsigned | Urutan tampil |
| 9 | is_active | tinyint(1) | Penanda kriteria aktif |
| 10 | created_at, updated_at | timestamp | Waktu dibuat dan diubah |

## 4.2 Implementasi Sistem

Implementasi sistem dilakukan pada tahap *construction* menggunakan bahasa pemrograman PHP dengan framework Laravel 12, kerangka kerja panel administrasi Filament 4, basis data MySQL, dan Tailwind CSS 4. Setiap modul dibangun mengikuti rancangan pada subbab 4.1: alur prosesnya mengikuti activity diagram, sedangkan datanya disimpan pada tabel yang dirancang di subbab 4.1.3. Hasil implementasi tiap modul beserta tampilan antarmukanya dipetakan pada kebutuhan fungsional F-01 hingga F-07.

### 4.2.1 Login dan Autentikasi (F-01)

Modul login digunakan pengguna untuk masuk ke sistem sesuai hak aksesnya. Tampilan halaman login ditunjukkan pada Gambar 4.11.

【Gambar 4.11: halaman login `/admin/login`, formulir email dan kata sandi masih kosong. Ambil seluruh jendela peramban termasuk bilah alamat. Berkas `gambar-4-11-login.png`】

**Gambar 4. 11. Halaman Login**

Halaman login menampilkan formulir autentikasi berupa isian email dan kata sandi. Pengguna memasukkan kredensial, kemudian sistem memvalidasinya terhadap data pengguna. Apabila valid, pengguna diarahkan ke dashboard sesuai hak aksesnya, sedangkan bila tidak valid sistem menampilkan pesan kesalahan. Sesi pengguna dikelola oleh sistem dan dapat diakhiri melalui menu logout pada bagian header panel.

### 4.2.2 Pengelolaan Data Master (F-02)

Modul ini digunakan untuk mengelola data obat serta data pendukung berupa pedagang besar farmasi (PBF) dan satuan. Tampilan pengelolaan data obat ditunjukkan pada Gambar 4.12.

【Gambar 4.12: menu Master Data > Obat (`/admin/medicines`), daftar obat dengan kolom kode OBT####, nama, kategori, satuan jual, kemasan beli, dan batas minimum. Berkas `gambar-4-12-daftar-obat.png`】

**Gambar 4. 12. Halaman Pengelolaan Data Obat**

Halaman pengelolaan data obat menyediakan fungsi tambah, ubah, hapus, dan lihat data obat. Setiap obat memiliki kode yang dibuat otomatis oleh sistem (format `OBT####`) serta lima isian utama, yaitu nama, kategori, satuan jual (satuan yang dipakai pada kartu stok), kemasan beli dari PBF beserta isinya (mis. 1 Box berisi 100 satuan jual), dan batas stok minimum. Kategori dikunci pada tiga golongan sesuai data apotek, yaitu Obat Bebas, Obat Keras, dan Alat Kesehatan, tanpa fitur tambah/ubah/hapus kategori. Selain data obat, modul ini juga mengelola data pendukung berupa PBF dan satuan. Sistem menyediakan fitur impor data obat melalui berkas Excel untuk mempercepat pemasukan data dalam jumlah banyak.

### 4.2.3 Pencatatan Obat Masuk (F-03)

Modul pencatatan obat masuk digunakan untuk mencatat penerimaan obat dari pemasok beserta nomor batch dan tanggal kedaluwarsa. Tampilan modul ditunjukkan pada Gambar 4.13.

【Gambar 4.13: menu Pembelian > Receive Order (`/admin/receive-orders`), buka `RO202609300001` faktur `02022/NPM/5/24` sehingga dua barisnya terlihat lengkap dengan kemasan, batch, dan ED. Berkas `gambar-4-13-obat-masuk.png`】

**Gambar 4. 13. Halaman Pencatatan Obat Masuk**

Gambar 4.13 menunjukkan tampilan modul pencatatan obat masuk. Pencatatan obat masuk dilakukan melalui dua proses, yaitu pesanan pembelian (*Purchase Order*) dan penerimaan barang (*Receive Order*). Pesanan pembelian dibuat per PBF, sedangkan satu penerimaan barang merepresentasikan satu faktur dari PBF. Petugas wajib mengisi nomor faktur, yang harus unik untuk setiap PBF. Penerimaan barang dapat dibuat berdasarkan pesanan pembelian, yaitu dengan memilih item pesanan yang datang sehingga data obat, jumlah, dan harganya terisi otomatis, atau dibuat secara manual tanpa pesanan pembelian. Satu pesanan pembelian dapat diterima secara bertahap melalui beberapa penerimaan, dan nomor setiap penerimaan dihasilkan secara otomatis oleh sistem.

Pada setiap item penerimaan, petugas memasukkan jumlah dan harga dalam kemasan pembelian sesuai faktur (misalnya Box), nomor batch, serta bulan dan tahun kedaluwarsa yang harus lebih lama daripada tanggal terima. Sistem kemudian mengonversi jumlah dan harga tersebut ke dalam satuan jual sesuai isi kemasan obat. Setelah data penerimaan disimpan, setiap item dicatat sebagai satu lapisan stok baru beserta nomor batch, tanggal kedaluwarsa, dan harga belinya. Selanjutnya, sistem menghitung ulang harga pokok rata-rata bergerak obat tersebut.

### 4.2.4 Pencatatan Obat Keluar (F-03)

Modul pencatatan obat keluar digunakan untuk mencatat penjualan obat sekaligus mengurangi stok secara otomatis dengan validasi ketersediaan. Tampilan modul ditunjukkan pada Gambar 4.14.

【Gambar 4.14: menu Penjualan > Penjualan (`/admin/orders`), daftar transaksi penjualan. Berkas `gambar-4-14-obat-keluar.png`】

**Gambar 4. 14. Halaman Pencatatan Obat Keluar**

Pencatatan obat keluar digunakan untuk mencatat penjualan obat kepada pelanggan. Saat menambahkan item, sistem memeriksa ketersediaan stok. Apabila jumlah yang dimasukkan melebihi stok yang tersedia, sistem menolak dan menampilkan pesan bahwa stok tidak mencukupi, sedangkan bila mencukupi transaksi disimpan dan stok obat berkurang secara otomatis. Sistem juga menolak harga jual yang berada di bawah harga pokok persediaan obat tersebut. Nomor transaksi dibuat otomatis dan setiap perubahan transaksi diproses secara transaksional agar data stok tetap konsisten.

Pengurangan stok tidak dilakukan pada satu angka stok tunggal, melainkan dialokasikan ke lapisan batch mengikuti prinsip *First Expired First Out* (FEFO), yaitu batch dengan tanggal kedaluwarsa terdekat dipakai lebih dahulu. Apabila jumlah yang dijual melebihi sisa batch terdepan, sistem memecah pengeluaran itu ke beberapa batch sekaligus. Alokasi tersebut ditampilkan sebagai pratinjau pada formulir sebelum transaksi disimpan, sebagaimana ditunjukkan pada Gambar 4.15.

【Gambar 4.15: menu Penjualan > Penjualan > tombol Tambah (`/admin/orders/create`), pilih `OBT0003` ALLOPURINOL 100MG NOVA dengan jumlah 910 sehingga pratinjau alokasi memecah ke tiga batch (904 + 5 + 1). Jangan disimpan. Berkas `gambar-4-15-alokasi-fefo.png`】

**Gambar 4. 15. Pratinjau Alokasi FEFO pada Formulir Penjualan**

### 4.2.5 Notifikasi Stok Minimum dan Kedaluwarsa (F-04)

Modul notifikasi memberikan peringatan dini terhadap obat yang stoknya menipis maupun mendekati masa kedaluwarsa. Tampilan notifikasi ditunjukkan pada Gambar 4.16.

【Gambar 4.16: ikon lonceng di header panel dalam keadaan terbuka, setelah menjalankan `php artisan sipokat:check-stock-and-expiry`; tampak notifikasi stok menipis (2 obat) dan batch mendekati kedaluwarsa (1 batch). Berkas `gambar-4-16-notifikasi.png`】

**Gambar 4. 16. Notifikasi Stok Minimum dan Kedaluwarsa**

Modul notifikasi berjalan melalui pemeriksaan terjadwal harian yang memindai kondisi stok dan masa kedaluwarsa obat. Obat yang stoknya mencapai batas minimum serta batch yang mendekati kedaluwarsa, yaitu kurang dari atau sama dengan 90 hari, akan memicu notifikasi. Notifikasi ditampilkan pada ikon lonceng di bagian header panel sehingga pengguna memperoleh peringatan dini untuk melakukan restock maupun penanganan obat yang mendekati kedaluwarsa.

### 4.2.6 Laporan Inventory (F-05)

Modul laporan menyajikan rekap data inventory secara otomatis. Tampilan laporan ditunjukkan pada Gambar 4.17.

【Gambar 4.17: menu Laporan (`/admin/laporan-rekap`), keenam tab terlihat, ringkasan terisi, tombol ekspor Excel dan PDF tampak. Berkas `gambar-4-17-laporan.png`】

**Gambar 4. 17. Halaman Laporan Inventory**

Modul laporan menyajikan enam jenis laporan dalam satu menu bertab, yaitu rekap penjualan/pembelian, obat cepat laku dan lambat laku (fast/slow moving), obat akan kedaluwarsa, rekap stok per obat, pembelian per PBF, dan hasil stok opname. Setiap laporan bisa dicari dan berhalaman, serta dapat diekspor ke berkas Excel atau PDF untuk keperluan dokumentasi maupun pelaporan kepada pemilik apotek. Kartu stok per obat (per batch beserta HPP-nya) ditempatkan pada menu Inventory, terpisah dari menu Laporan, karena lebih sering diakses untuk operasional harian.

### 4.2.7 Pengelolaan Kriteria dan Bobot SAW (F-06)

Modul ini digunakan admin untuk mengatur kriteria, bobot, dan skala penilaian SAW. Tampilan modul ditunjukkan pada Gambar 4.18.

【Gambar 4.18: menu SPK Restock > Kriteria SAW (`/admin/saw-criterias`), empat kriteria C1 sampai C4 dengan jenis dan bobot 0,300 / 0,300 / 0,200 / 0,200. Berkas `gambar-4-18-kriteria-saw.png`】

**Gambar 4. 18. Halaman Pengelolaan Kriteria dan Bobot SAW**

Halaman pengelolaan kriteria dan bobot SAW digunakan admin untuk mengatur empat kriteria penilaian beserta jenisnya (cost atau benefit), bobot, dan skala konversi nilainya. Sistem melakukan validasi agar total bobot seluruh kriteria yang aktif sama dengan 1 sehingga perhitungan SAW tetap sahih. Kriteria dapat diaktifkan atau dinonaktifkan, dan skala konversi 1 sampai 5 dapat disesuaikan dengan kebijakan apotek tanpa perlu mengubah kode program.

### 4.2.8 Perhitungan Prioritas Restock SAW (F-06 dan F-07)

Modul perhitungan menjalankan proses SAW dan menampilkan hasil perangkingan prioritas restock. Tampilan modul ditunjukkan pada Gambar 4.19, sedangkan rincian perhitungan per obat ditunjukkan pada Gambar 4.20.

【Gambar 4.19: menu SPK Restock > Hitung Prioritas Restock (`/admin/saw-calculation`), periode bawaan 30 hari, sepuluh baris teratas dengan kolom Tingkat, C1 sampai C4, dan Vi; tingkat 1 NIFEDIPINE 10MG DEXA Vi 0,84. Tutup sidebar agar kolom tidak terpotong. Berkas `gambar-4-19-ranking-saw.png`】

**Gambar 4. 19. Halaman Perhitungan dan Hasil Perangkingan SAW**

【Gambar 4.20: halaman yang sama dengan Gambar 4.19, buka detail hitungan NIFEDIPINE 10MG DEXA sehingga nilai mentah, skor, normalisasi, dan Vi per kriteria terlihat. Berkas `gambar-4-20-detail-hitungan.png`】

**Gambar 4. 20. Rincian Perhitungan SAW untuk Satu Obat**

Halaman perhitungan prioritas restock digunakan untuk menjalankan proses SAW. Pengguna menentukan periode perhitungan kemudian menekan tombol "Muat Ulang", dan sebelum diproses sistem memeriksa bahwa total bobot kriteria sama dengan 1. Sistem selanjutnya memproses seluruh obat dan menampilkan hasil perangkingan padat yang diurutkan berdasarkan nilai preferensi (Vi) dari tertinggi ke terendah, lengkap dengan tanda obat yang sudah ada di pesanan pembelian terbuka. Setiap baris dilengkapi fitur detail perhitungan yang menampilkan langkah konversi, normalisasi, dan penjumlahan terbobot per obat. Perhitungan dijalankan langsung atas kondisi stok, penjualan, dan HPP terkini setiap kali halaman dibuka, tanpa disimpan sebagai riwayat; hasilnya memakai ulang cache aplikasi selama data masukannya belum berubah, sehingga tidak dihitung ulang dari awal pada setiap tampilan.

### 4.2.9 Dashboard

Dashboard menyajikan ringkasan informasi penting dalam bentuk widget. Tampilan dashboard ditunjukkan pada Gambar 4.21.

【Gambar 4.21: Dashboard (`/admin`), kartu statistik empat angka, tiga widget sebaris (stok menipis, batch mendekati kedaluwarsa, prioritas restock), dan grafik penjualan di bawah. Berkas `gambar-4-21-dashboard.png`】

**Gambar 4. 21. Halaman Dashboard**

Dashboard menampilkan satu kartu statistik berisi empat angka ringkasan, diikuti tiga widget sebaris dengan tinggi yang sama, yaitu obat dengan stok menipis, batch obat yang mendekati kedaluwarsa, dan prioritas restock teratas berdasarkan hasil SAW. Ketiga widget menampilkan 6 baris paling mendesak tanpa kotak pencarian, judulnya tertaut ke menu terkait, dan tiap baris tertaut ke kartu stok obat yang bersangkutan. Grafik penjualan ditampilkan di bagian bawah dashboard. Dashboard memberikan gambaran cepat mengenai kondisi inventory sebagai dasar pengambilan keputusan.

### 4.2.10 Kartu Stok per Batch dan Stok Opname

Kartu stok merupakan catatan mutasi setiap obat yang menjadi sumber nilai kriteria C1, C3, dan C4 pada perhitungan SAW. Tampilan kartu stok ditunjukkan pada Gambar 4.22, sedangkan stok opname per batch ditunjukkan pada Gambar 4.23.

【Gambar 4.22: menu Inventory > Kartu Stok Obat, pilih NIFEDIPINE 10MG DEXA (`/admin/medicine-stock-detail?record=222`); tampak Stok Awal di atas, mutasi urut naik, Stok Akhir di bawah, kolom batch, ED, dan HPP. Tutup sidebar. Berkas `gambar-4-22-kartu-stok.png`】

**Gambar 4. 22. Kartu Stok Obat per Batch beserta Harga Pokok**

Setiap penerimaan obat tercatat sebagai satu lapisan tersendiri yang membawa nomor batch, tanggal kedaluwarsa, dan harga beli per satuan jual, sedangkan setiap pengeluaran menunjuk lapisan mana yang dikurangi. Kartu stok menampilkan mutasi secara berurutan dari yang paling lama, dimulai dari stok awal periode dan ditutup stok akhir periode, disertai kolom harga pokok rata-rata bergerak yang dihitung ulang setiap kali ada penerimaan baru dengan rumus (saldo dikali harga pokok lama ditambah jumlah masuk dikali harga beli baru) dibagi (saldo ditambah jumlah masuk), lalu dibulatkan ke atas ke rupiah bulat karena apotek tidak memakai pecahan sen. Dari catatan inilah sistem membedakan stok fisik, yaitu jumlah seluruh lapisan, dengan stok tersedia, yaitu jumlah lapisan yang belum kedaluwarsa, dan stok tersedia itulah yang dipakai sebagai pembilang kriteria C1.

【Gambar 4.23: menu Inventory > Stok Opname (`/admin/medicine-stock-opnames`), buka `OPM202610010001`; tampak sisa sistem, jumlah fisik, dan selisih per batch. Berkas `gambar-4-23-opname.png`】

**Gambar 4. 23. Stok Opname per Batch**

Stok opname digunakan untuk menyelaraskan catatan sistem dengan hasil hitung fisik. Berbeda dengan opname yang hanya mencatat satu angka per obat, sistem menampilkan daftar lapisan yang masih bersisa beserta sisa menurut sistem, kemudian petugas mengisi jumlah fisik tiap lapisan. Selisih antara keduanya dicatat sebagai penyesuaian pada lapisan yang bersangkutan, bukan pada stok obat secara keseluruhan, sehingga nomor batch dan tanggal kedaluwarsa tetap terjaga. Menu ini sekaligus menjadi jalur penanganan obat kedaluwarsa maupun obat rusak, dengan kolom keterangan untuk mencatat alasan selisihnya.

## 4.3 Hasil Perhitungan SAW dengan Data Aktual

Subbab ini menyajikan hasil perhitungan SAW menggunakan data aktual obat di Apotek Anugrah Husada. Berbeda dengan contoh ilustrasi pada subbab 3.4.4 yang bertujuan mendemonstrasikan langkah metode, perhitungan berikut menggunakan data nyata sehingga hasil perangkingannya dapat digunakan sebagai rekomendasi restock yang sesungguhnya. Metode, kriteria, dan bobot yang digunakan tetap sama dengan yang ditetapkan pada Bab III.

### 4.3.1 Data Obat Aktual dan Sumbernya

Data obat, data pemasok, dan data penerimaan barang yang dipakai pada perhitungan ini berasal dari dokumen asli Apotek Anugrah Husada, yaitu daftar obat beserta satuan dan kemasan belinya, serta faktur pembelian dari pedagang besar farmasi. Dari dokumen tersebut terbentuk 131 data obat dan 144 baris penerimaan yang menjadi lapisan stok beserta nomor batch, tanggal kedaluwarsa, dan harga belinya.

Khusus untuk data penjualan, perlu dinyatakan secara terbuka bahwa **data yang dipakai merupakan data simulasi**, bukan catatan penjualan historis apotek. Apotek belum memiliki pencatatan penjualan secara digital, sehingga tidak tersedia riwayat transaksi yang dapat diimpor. Simulasi dibangkitkan dengan metodologi yang disetujui dosen pembimbing, yaitu setiap obat dijual sebesar 15 sampai 45 persen dari stok yang tersedia, dipecah menjadi satu sampai tiga transaksi yang tersebar antara tanggal penerimaan pertama dan tanggal perhitungan, dengan harga jual sebesar harga pokok ditambah margin tetap 25 persen yang dibulatkan ke ratusan terdekat. Pengurangan stoknya tidak ditulis langsung ke basis data, melainkan melewati mekanisme yang sama dengan penjualan yang diinput melalui formulir, sehingga alokasi FEFO dan pembaruan harga pokok tetap konsisten. Pembangkitan memakai bilangan acak dengan nilai awal tetap sehingga hasilnya dapat diulang. Konsekuensinya, kriteria C2 (tingkat permintaan) pada subbab ini mencerminkan pola permintaan hasil simulasi, bukan permintaan historis yang sesungguhnya, sedangkan ketiga kriteria lainnya (C1, C3, dan C4) tetap bersumber dari dokumen asli apotek.

Seluruh perhitungan pada subbab ini merupakan **snapshot per 7 Oktober 2026** dengan periode permintaan 8 September sampai 7 Oktober 2026. Tanggal ini perlu dicantumkan karena kriteria C3 berupa sisa hari menuju kedaluwarsa menyusut setiap hari, dan periode permintaan bawaan sistem ikut bergeser mengikuti tanggal akses, sehingga hasil perangkingan pada tanggal lain dapat berbeda tanpa ada data yang diubah.

Dari 131 obat, sebanyak 130 obat berstatus aktif dan seluruhnya memiliki riwayat kartu stok sehingga memenuhi syarat sebagai alternatif. Tidak ada obat yang dikecualikan dari perhitungan. Nilai mentah keempat kriteria untuk sepuluh obat prioritas teratas disajikan pada Tabel 4.18, sedangkan seluruh 130 alternatif diproses oleh sistem dan tabel lengkapnya disertakan sebagai lampiran.

**Tabel 4.18. Nilai Mentah Kriteria Sepuluh Obat Prioritas Teratas (per 7 Oktober 2026)**

| Kode | Nama Obat | C1 Rasio Stok (tersedia/minimum) | C2 Permintaan per Bulan | C3 Sisa ED Terjauh (hari) | C4 HPP (Rp) |
|---|---|:---:|:---:|:---:|:---:|
| OBT0095 | NIFEDIPINE 10MG DEXA | 0,68 (136/200) | 164 | 968 | 160 |
| OBT0131 | VITAMIN C PROMED 500MG | 0,25 (5/20) | 40 | 848 | 890 |
| OBT0077 | IFARSYL KAPLET | 1,53 (305/200) | 195 | 968 | 340 |
| OBT0065 | GRAFALIN 4MG | 1,90 (380/200) | 120 | 786 | 175 |
| OBT0028 | COLPICA | 3,20 (640/200) | 360 | 359 | 405 |
| OBT0033 | DANASONE 0,5MG | 2,75 (1.100/400) | 900 | 695 | 97 |
| OBT0014 | BINTAMOX 500MG | 2,75 (550/200) | 450 | 695 | 520 |
| OBT0021 | CARBIDU 0.5MG | 2,80 (1.120/400) | 880 | 482 | 129 |
| OBT0094 | MOLACORT 0,75MG | 2,80 (1.120/400) | 880 | 572 | 134 |
| OBT0079 | INAMID 2MG | 2,80 (560/200) | 440 | 603 | 195 |

### 4.3.2 Hasil Perangkingan oleh Sistem

Setelah data dimasukkan, sistem memproses seluruh obat secara otomatis melalui tahapan konversi nilai mentah ke skala 1 sampai 5, normalisasi menurut jenis kriteria, perhitungan nilai preferensi, lalu pengurutan dengan peringkat padat. Hasil perangkingan sepuluh obat prioritas teratas disajikan pada Tabel 4.19.

**Tabel 4.19. Hasil Perangkingan Prioritas Restock oleh Sistem (per 7 Oktober 2026)**

| Tingkat | Kode | Nama Obat | C1 | C2 | C3 | C4 | Nilai Vi |
|:---:|:---:|---|:---:|:---:|:---:|:---:|:---:|
| 1 | OBT0095 | NIFEDIPINE 10MG DEXA | 1 | 5 | 5 | 1 | 0,8400 |
| 2 | OBT0131 | VITAMIN C PROMED 500MG | 1 | 3 | 5 | 1 | 0,7200 |
| 3 | OBT0077 | IFARSYL KAPLET | 2 | 5 | 5 | 1 | 0,6900 |
| 3 | OBT0065 | GRAFALIN 4MG | 2 | 5 | 5 | 1 | 0,6900 |
| 4 | OBT0028 | COLPICA | 3 | 5 | 3 | 1 | 0,6667 |
| 5 | OBT0033 | DANASONE 0,5MG | 3 | 5 | 4 | 1 | 0,6500 |
| 5 | OBT0014 | BINTAMOX 500MG | 3 | 5 | 4 | 1 | 0,6500 |
| 5 | OBT0021 | CARBIDU 0.5MG | 3 | 5 | 4 | 1 | 0,6500 |
| 5 | OBT0094 | MOLACORT 0,75MG | 3 | 5 | 4 | 1 | 0,6500 |
| 5 | OBT0079 | INAMID 2MG | 3 | 5 | 4 | 1 | 0,6500 |

Kolom C1 sampai C4 pada Tabel 4.19 berisi skor hasil konversi, bukan nilai mentah; nilai mentahnya dapat dilihat pada Tabel 4.18.

NIFEDIPINE 10MG DEXA menempati tingkat pertama dengan nilai preferensi 0,8400. Kombinasi kondisinya memang yang paling mendesak: stok tersedianya 136 tablet terhadap batas minimum 200 tablet, artinya rasionya 0,68 atau sudah di bawah batas kewaspadaan, permintaannya tergolong tinggi yaitu 164 tablet per bulan, dan harga pokoknya paling murah di antara sepuluh teratas yaitu Rp160 per tablet sehingga pengadaannya tidak membebani kas apotek. Satu-satunya kriteria yang menahan nilainya adalah sisa masa kedaluwarsa yang masih panjang, 968 hari, sehingga obat ini tidak mendesak dari sisi risiko kedaluwarsa.

Tabel 4.19 juga memperlihatkan dua ciri khas penerapan yang dirumuskan pada Bab III. Pertama, **peringkat padat benar-benar terpakai**: IFARSYL KAPLET dan GRAFALIN 4MG sama-sama memperoleh Vi 0,6900 sehingga keduanya menempati tingkat 3, dan lima obat berikutnya sama-sama memperoleh Vi 0,6500 sehingga semuanya menempati tingkat 5. Pada keseluruhan 130 alternatif, nilai Vi hanya membentuk 34 tingkat, dengan tingkat 5 saja berisi 18 obat yang pola skornya identik. Penomoran urut 1 sampai 130 akan memberi kesan adanya perbedaan prioritas yang sebenarnya tidak ada. Kedua, **kriteria yang jenuh tidak merusak perangkingan**: 86 dari 130 obat sama-sama memperoleh skor 5 pada C2 dan 92 obat sama-sama memperoleh skor 1 pada C4, karena ambang hasil wawancara ternyata berada di bawah volume penjualan dan di atas harga satuan yang berlaku di apotek ini. Karena normalisasi membuat kriteria yang nilainya seragam menyumbang angka yang sama bagi semua alternatif, pembeda peringkat akhirnya datang dari C1 dan C3, yaitu kriteria yang justru paling bervariasi antar obat.

### 4.3.3 Verifikasi Perhitungan Sistem

Untuk memastikan sistem menerapkan metode SAW dengan benar, nilai preferensi salah satu obat dihitung ulang secara manual lalu dibandingkan dengan keluaran sistem. Obat yang dipilih adalah **IFARSYL KAPLET (OBT0077)** pada tingkat 3, dengan pertimbangan nilai normalisasinya tidak seluruhnya bernilai 1 sehingga langkah normalisasi untuk kriteria *cost* maupun *benefit* keduanya terlihat bekerja.

**Langkah 1. Nilai mentah.** Dari kartu stok dan riwayat penjualan diperoleh stok tersedia 305 kaplet dengan batas minimum 200 kaplet, permintaan 195 kaplet per bulan, sisa masa kedaluwarsa batch terjauh 968 hari, dan harga pokok rata-rata bergerak Rp340 per kaplet. Obat ini dibeli dalam kemasan Box berisi 100 kaplet, sehingga harga pokok Rp340 per kaplet setara Rp34.000 per Box.

**Langkah 2. Konversi ke skala penilaian.** Mengikuti Tabel 3.5 sampai Tabel 3.8, konversi nilai mentah IFARSYL KAPLET disajikan pada Tabel 4.20.

**Tabel 4.20. Konversi Nilai Mentah ke Skala Penilaian untuk IFARSYL KAPLET**

| Kriteria | Nilai mentah | Rentang skala yang memuatnya | Skor |
|---|---|---|:---:|
| C1 Rasio stok | 305 ÷ 200 = 1,53 | 1,01 sampai 2,00 | 2 |
| C2 Permintaan | 195 per bulan | ≥ 101 | 5 |
| C3 Sisa kedaluwarsa | 968 hari | > 730 | 5 |
| C4 Harga pokok | Rp340 | ≤ 2.000 | 1 |

**Langkah 3. Nilai acuan normalisasi.** Dari skor seluruh 130 alternatif diperoleh nilai minimum C1 sebesar 1, nilai maksimum C2 sebesar 5, nilai minimum C3 sebesar 1, dan nilai minimum C4 sebesar 1.

**Langkah 4. Normalisasi.** Kriteria C2 bersifat *benefit* sehingga memakai rumus Xij dibagi nilai maksimum, sedangkan C1, C3, dan C4 bersifat *cost* sehingga memakai rumus nilai minimum dibagi Xij.

R(C1) = 1 / 2 = 0,500000

R(C2) = 5 / 5 = 1,000000

R(C3) = 1 / 5 = 0,200000

R(C4) = 1 / 1 = 1,000000

**Langkah 5. Nilai preferensi.** Dengan bobot C1 sebesar 0,30, C2 sebesar 0,30, C3 sebesar 0,20, dan C4 sebesar 0,20:

Vi = (0,30 × 0,500000) + (0,30 × 1,000000) + (0,20 × 0,200000) + (0,20 × 1,000000)

Vi = 0,150000 + 0,300000 + 0,040000 + 0,200000 = **0,690000**

**Langkah 6. Perbandingan dengan keluaran sistem.** Sistem menampilkan nilai preferensi 0,6900 untuk IFARSYL KAPLET pada tingkat 3, sama dengan hasil perhitungan manual di atas. Kesesuaian ini menunjukkan bahwa implementasi metode SAW pada sistem telah sesuai dengan rumusan pada Bab III, mulai dari konversi skala, pemilihan rumus normalisasi menurut jenis kriteria, hingga penjumlahan terbobot.

Keluaran lengkap untuk seluruh 130 alternatif, memuat nilai mentah, skor, nilai normalisasi, nilai preferensi, dan tingkat setiap obat, disimpan sebagai berkas hasil ekspor sistem dan disertakan pada lampiran sebagai bukti perhitungan.

## 4.4 Hasil Pengujian Sistem

Pengujian dilakukan dengan metode *blackbox testing* terhadap skenario yang telah direncanakan pada Tabel 3.17. Setiap skenario dijalankan langsung pada sistem melalui peramban mengikuti protokol langkah demi langkah, meliputi kondisi data awal, urutan tindakan, dan hasil yang diharapkan, termasuk dua skenario yang sengaja diuji dengan masukan tidak sah, yaitu penjualan melebihi stok tersedia dan total bobot kriteria yang tidak sama dengan satu. Hasil pelaksanaan pengujian disajikan pada Tabel 4.21.

**Tabel 4.21. Hasil Pengujian Sistem (Blackbox Testing)**

| No | Fitur | Skenario Pengujian | Hasil yang Diharapkan | Hasil Aktual | Status |
|---|---|---|---|---|:---:|
| 1 | Login | Memasukkan kredensial benar dan salah | Masuk saat benar, pesan gagal saat salah | Kata sandi salah: tetap di halaman login dengan pesan "Kredensial yang diberikan tidak dapat ditemukan". Kata sandi benar: masuk ke dashboard. Halaman panel yang dibuka tanpa login dialihkan ke halaman login. Petugas tidak mendapat tombol Tambah pada data obat, Pemilik tidak dapat membuka formulir tambah obat maupun penjualan | Berhasil |
| 2 | Kelola Data Obat | Tambah, ubah, hapus, lihat data obat | Data tersimpan dan tampil sesuai | Daftar menampilkan 131 obat dengan data terbaru di atas. Nama yang sudah terdaftar ditolak dengan pesan "Obat dengan nama ini sudah terdaftar". Obat baru tersimpan dengan kode OBT0132 sesuai pratinjau, perubahan batas minimum 50 menjadi 75 tersimpan, dan setelah dihapus jumlah obat kembali 131 | Berhasil |
| 3 | Obat Masuk | Catat penerimaan beserta batch dan kedaluwarsa | Stok bertambah, kedaluwarsa tercatat | Baris tanpa nomor batch dan ED ditolak karena keduanya wajib. ED sebelum tanggal terima ditolak dengan pesan "Expired Date harus lewat dari tanggal terima". Penerimaan 1 kemasan NIFEDIPINE 10MG DEXA (isi 100) tersimpan: stok fisik 136 menjadi 236 dan lapisan batch baru tercatat dengan ED Juli 2028 | Berhasil |
| 4 | Obat Keluar | Penjualan melebihi stok dan dalam batas stok | Ditolak saat melebihi, tersimpan saat cukup | Penjualan 999.999 ALLOPURINOL 100MG NOVA ditolak dengan pesan "Stok tersedia hanya 1059" dan tidak ada penjualan tersimpan. Harga Rp100 ditolak karena di bawah HPP Rp175. Penjualan 1.054 tablet tersimpan dan dialokasikan FEFO, batch ED Juni 2028 lebih dulu (909) lalu batch ED November 2028 (145), sehingga stok tersedia menjadi 5 | Berhasil |
| 5 | Notifikasi | Obat stok minimum atau mendekati kedaluwarsa | Notifikasi peringatan muncul | Pemeriksaan harian selesai tanpa galat dan mengirim notifikasi "Peringatan stok obat: 3 obat butuh perhatian, 1 habis, 2 menipis" (NIFEDIPINE 10MG DEXA, VITAMIN C PROMED 500MG, ORSADERM CR). Setelah dicatat satu batch dengan ED 51 hari lagi, muncul notifikasi "Obat mendekati kedaluwarsa: 1 batch akan kedaluwarsa dalam 90 hari" | Berhasil |
| 6 | Perhitungan SAW | Total bobot sama dengan 1 dan tidak sama dengan 1 | Berjalan saat valid, ditolak saat tidak valid | Bobot C1 diubah menjadi 0,500 ditolak dengan pesan "Total bobot keempat kriteria akan jadi 1.200, harus tepat 1,000" dan bobot tetap 0,300. Bobot 0,300 tersimpan dan perhitungan berjalan atas 130 alternatif. Perhitungan dengan total bobot 1,200 juga ditolak oleh proses perhitungannya | Berhasil |
| 7 | Hasil Perangkingan | Menampilkan hasil perhitungan SAW | Obat terurut berdasarkan nilai preferensi | 130 obat tampil terurut dari nilai preferensi tertinggi ke terendah. Obat dengan nilai preferensi sama menempati tingkat yang sama | Berhasil |

            Ketujuh skenario pengujian memberikan hasil aktual yang sesuai dengan hasil yang diharapkan, sehingga seluruh fungsi utama sistem dinyatakan berjalan sesuai kebutuhan fungsional F-01 sampai F-07. Sistem tidak hanya memproses masukan yang sah, tetapi juga menolak masukan yang tidak sah disertai pesan yang menjelaskan alasannya, yaitu kata sandi yang salah, nama obat yang sudah terdaftar, penerimaan tanpa nomor batch atau dengan tanggal kedaluwarsa sebelum tanggal terima, penjualan yang melebihi stok tersedia atau berharga di bawah HPP, dan bobot kriteria yang totalnya tidak sama dengan 1. Setiap penolakan tersebut tidak meninggalkan data yang tersimpan, sehingga kartu stok dan hasil perhitungan SAW tetap terjaga keakuratannya. Pengujian juga memperlihatkan bahwa pengeluaran stok dialokasikan dari batch dengan tanggal kedaluwarsa terdekat, notifikasi stok menipis dan batch mendekati kedaluwarsa terkirim melalui pemeriksaan harian, dan pembatasan hak akses berlaku sesuai peran Admin, Petugas, dan Pemilik.

## 4.5 Pembahasan

Berdasarkan hasil implementasi, perhitungan SAW, dan pengujian, berikut pembahasan yang menjawab rumusan masalah penelitian.

**1. Penerapan metode SAW untuk prioritas restock.** Rumusan masalah pertama terjawab melalui subbab 4.2.7, 4.2.8, dan 4.3. Sistem menerapkan keenam langkah SAW yang dirumuskan pada subbab 3.4.3 secara berurutan dan otomatis atas seluruh 130 obat yang memenuhi syarat sebagai alternatif, tanpa ada tahap yang dikerjakan manual oleh pengguna. Objektivitas hasilnya dapat ditelusuri dari dua sisi. Pertama, setiap angka dapat dipertanggungjawabkan asalnya: rincian perhitungan per obat pada Gambar 4.20 menampilkan nilai mentah, skor hasil konversi, nilai normalisasi, dan penjumlahan terbobot, sehingga pengguna dapat melihat mengapa suatu obat menempati tingkat tertentu, bukan hanya menerima hasil akhirnya. Kedua, perhitungan manual pada subbab 4.3.3 menghasilkan nilai preferensi 0,690000 untuk IFARSYL KAPLET, sama dengan 0,6900 yang ditampilkan sistem, yang menunjukkan tidak ada penyimpangan antara rumusan pada Bab III dan implementasinya.

Hasil perangkingan juga terbukti bermakna secara praktis, bukan sekadar menghasilkan urutan. Obat pada tingkat pertama, NIFEDIPINE 10MG DEXA, adalah obat yang stok tersedianya sudah di bawah batas minimum (136 dari 200 tablet) sekaligus permintaannya tinggi (164 tablet per bulan), yaitu kombinasi yang memang paling layak diprioritaskan. Sebaliknya, obat dengan rasio stok tinggi dan permintaan rendah menempati tingkat bawah. Dengan demikian metode ini menggantikan perkiraan pengelola yang sebelumnya tidak terstruktur, sebagaimana diidentifikasi pada Tabel 3.1, dengan urutan yang dihitung dari data transaksi yang sama setiap kali diakses.

Satu temuan yang perlu dicatat adalah perilaku kriteria yang nilainya jenuh. Sebanyak 86 dari 130 obat memperoleh skor maksimum pada C2 dan 92 obat memperoleh skor minimum pada C4, karena ambang skala hasil wawancara ternyata berada di bawah volume penjualan dan di atas harga satuan yang sebenarnya berlaku di apotek. Kejenuhan ini tidak membatalkan perangkingan, sebab normalisasi membuat kriteria yang seragam menyumbang nilai yang sama bagi seluruh alternatif sehingga pembedanya beralih ke C1 dan C3. Namun hal ini menunjukkan bahwa ambang skala perlu ditinjau berkala mengikuti perkembangan skala usaha apotek, dan itulah yang mendasari saran pada subbab 5.2.

**2. Perancangan sistem inventory sebagai fondasi.** Rumusan masalah kedua terjawab melalui rancangan pada subbab 4.1 serta implementasinya pada subbab 4.2.2 sampai 4.2.4 dan 4.2.10. Sistem mengelola data obat, data pemasok, penerimaan barang, penjualan, dan penyesuaian stok dalam satu basis data yang saling terhubung, sehingga pencatatan yang sebelumnya terpisah antara buku catatan dan lembar kerja Microsoft Excel kini berada pada satu sumber.

Yang menentukan bukan sekadar penyatuan medianya, melainkan tingkat kedalaman pencatatannya. Keempat kriteria SAW hanya dapat dihitung dengan benar apabila stok dicatat per lapisan batch, bukan sebagai satu angka tunggal per obat. Kriteria C3 menuntut sistem mengetahui tanggal kedaluwarsa setiap batch yang masih bersisa, kriteria C4 menuntut harga pokok yang mengikuti harga beli nyata pada setiap faktur, dan kriteria C1 menuntut pembedaan antara stok fisik dan stok yang masih layak jual. Karena itu konversi satuan kemasan ke satuan jual, perhitungan harga pokok rata-rata bergerak, alokasi pengeluaran secara FEFO, dan stok opname per batch bukan kelengkapan tambahan, melainkan prasyarat data bagi Sistem Pendukung Keputusan di atasnya. Keakuratannya diuji pada skenario 3 dan 4 subbab 4.4, serta ditelusuri pada kartu stok Gambar 4.22 yang memperlihatkan saldo berjalan beserta harga pokok setiap mutasi.

**3. Pemantauan stok dan kedaluwarsa otomatis.** Rumusan masalah ketiga terjawab melalui subbab 4.2.5 dan 4.2.6. Pemeriksaan terjadwal harian memindai kondisi stok dan masa kedaluwarsa, lalu mengirim notifikasi untuk obat yang stok tersedianya berada di bawah batas minimum dan untuk batch yang sisa masa kedaluwarsanya kurang dari atau sama dengan 90 hari, yaitu batas yang mengikuti ketentuan retur pedagang besar farmasi. Pemantauan ini tidak lagi menuntut pengelola menelusuri catatan secara manual, karena peringatannya datang sendiri dan ditampilkan pada ikon notifikasi panel.

Pemantauan yang sama juga tersedia dalam bentuk yang dapat ditelusuri lebih lanjut, yaitu widget stok menipis dan widget batch mendekati kedaluwarsa pada dashboard (Gambar 4.21) yang setiap barisnya tertaut langsung ke kartu stok obat bersangkutan, serta laporan obat akan kedaluwarsa pada menu Laporan. Dengan demikian peringatan dini tidak berhenti sebagai pemberitahuan, melainkan tersambung ke tindakan lanjutannya, baik berupa pengadaan ulang maupun penanganan obat yang mendekati kedaluwarsa melalui stok opname.

**Keterbatasan sistem.** Sebagai catatan, terdapat beberapa keterbatasan yang diketahui, yaitu konversi skala kriteria masih menggunakan rentang diskrit 1 sampai 5, dan penjualan belum mencakup resep elektronik maupun *point of sale*. Pencatatan stok sudah per batch lengkap dengan HPP rata-rata bergerak dan alokasi penjualan FEFO, dan pemisahan hak akses per peran (Admin, Petugas, Pemilik) sudah aktif sejak tahap pengembangan, bukan lagi keterbatasan. Keterbatasan yang tersisa menjadi dasar bagi saran pengembangan pada Bab V.

---

# BAB V PENUTUP

## 5.1 Kesimpulan

Berdasarkan hasil penelitian, dapat disimpulkan sebagai berikut.

1. Metode *Simple Additive Weighting* (SAW) berhasil diterapkan dalam sistem pendukung keputusan untuk menentukan prioritas restock obat berdasarkan kriteria ketersediaan stok, tingkat permintaan, masa kedaluwarsa, dan harga beli, sehingga menghasilkan urutan prioritas restock yang objektif dan terukur. Sistem memproses 130 obat sebagai alternatif dan menghasilkan perangkingan padat sebagaimana disajikan pada Tabel 4.19, dengan obat prioritas utama berupa obat yang stoknya sudah di bawah batas minimum sekaligus permintaannya tinggi. Kebenaran implementasinya dibuktikan melalui verifikasi manual pada subbab 4.3.3, yang menghasilkan nilai preferensi sama dengan keluaran sistem.
2. Sistem inventory obat berbasis web berhasil dibangun untuk mengelola data obat, stok, obat masuk, dan obat keluar secara terintegrasi dan akurat, sekaligus menjadi fondasi data bagi perhitungan metode SAW. Pencatatan dilakukan sampai tingkat lapisan batch beserta tanggal kedaluwarsa dan harga pokoknya, sebagaimana ditunjukkan pada subbab 4.2.10, sehingga keempat kriteria SAW dapat dihitung dari data transaksi yang sesungguhnya dan bukan dari angka yang dimasukkan terpisah.
3. Sistem mampu memantau stok menipis dan masa kedaluwarsa secara otomatis melalui notifikasi terjadwal harian, widget pada dashboard, dan laporan obat akan kedaluwarsa, sebagaimana diuraikan pada subbab 4.2.5 dan 4.2.6, sehingga membantu mengurangi risiko kehabisan stok dan obat kedaluwarsa tanpa menuntut pengelola menelusuri catatan secara manual.

## 5.2 Saran

1. Bagi Apotek Anugrah Husada, disarankan memanfaatkan pemisahan hak akses per peran (Admin, Petugas, Pemilik) yang sudah aktif pada sistem untuk membagi tanggung jawab operasional sehari-hari.
2. Bagi pengembangan sistem selanjutnya, disarankan memperhalus skala penilaian kriteria agar lebih adaptif terhadap perubahan skala bisnis apotek, serta mempertimbangkan integrasi dengan resep elektronik atau *point of sale* yang saat ini berada di luar batasan masalah.
3. Bagi peneliti lain, disarankan melakukan penelitian lanjutan, misalnya membandingkan metode SAW dengan metode lain seperti WP atau TOPSIS menggunakan data apotek yang sama untuk mengukur konsistensi hasil perangkingan.

---

# Catatan Kerja (bukan bagian naskah)

## Janji dari Bab III yang harus ditepati
- 3.4.1: "rancangan use case, activity diagram, dan basis data disajikan pada Bab IV" → dipenuhi di 4.1. Gambar diagram diekspor dari `UML-plan.md`.
- 3.4.4: "perhitungan dengan data aktual Apotek Anugrah Husada beserta keluaran sistem disajikan pada Bab IV" → dipenuhi di 4.3.
- 3.5: "Hasil implementasi sistem secara lengkap beserta tampilan antarmukanya disajikan pada Bab IV" → dipenuhi di 4.2.
- 3.6: "Hasil pelaksanaan pengujian secara lengkap disajikan pada Bab IV" → dipenuhi di 4.4.

## Dependensi / Blocker

| # | Kebutuhan | Status | Blocker |
|---|-----------|:---:|---------|
| 1 | Data obat riil Apotek Anugrah Husada (untuk 4.3) | ✅ **selesai** | 131 obat dan 144 baris penerimaan dari dokumen asli apotek. Penjualan memakai simulasi yang metodologinya disetujui pembimbing, dan statusnya sudah dinyatakan terbuka di 4.3.1 serta Batasan Masalah |
| 2 | Angka SAW untuk Tabel 4.18, 4.19, 4.20 | ✅ **selesai 2026-10-07** | Snapshot 7 Okt, 130 alternatif, 0 dikecualikan. Berkas bukti `storage/app/exports/bab4-saw-2026-10-07.csv`. Verifikasi manual 4.3.3 memakai IFARSYL KAPLET, bukan obat yang permintaannya tersentuh transaksi uji |
| 3 | Screenshot tiap modul (13 gambar) | ❌ belum diambil | Perlu MySQL hidup dan sistem jalan. Daftar lengkap beserta rute, kondisi data, dan nama berkas ada di [bukti-bab4.md](bukti-bab4.md) |
| 4 | Hasil eksekusi nyata blackbox testing (Tabel 4.21) | 🔜 hasil aktual terisi 2026-11-11 | Dijalankan otomatis lewat formulir Filament terhadap salinan basis data per 11 Nov 2026, seluruh perubahan dibatalkan. Sesi peramban untuk screenshot ([bukti-bab4.md](bukti-bab4.md)) masih perlu dijalankan peneliti, dan angkanya mengikuti kondisi hari itu |
| 5 | Placeholder data lapangan Bab I 1.1, Bab 2.3, Bab 3.2.2, Bab 3.2.3 | ✅ **terisi 2026-10-15** | Sisa satu: peran enam pegawai di 2.3, diputuskan setelah sistem diluncurkan. Nama dan jabatan narasumber masih ditanyakan kembali |
| 6 | Ekspor 10 diagram rancangan (Gambar 4.1 sampai 4.10) | ❌ belum diekspor | Gambar 4.1 sampai 4.9 dari kode Mermaid di `UML-plan.md`; Gambar 4.10 (ERD notasi Chen) digambar di draw.io dari rancangan teksnya di berkas yang sama. Render di mermaid.live atau VS Code, ekspor PNG beresolusi tinggi. Tidak butuh sistem jalan |

**Urutan pengerjaan disarankan:** #3 dan #4 dikerjakan dalam satu sesi peramban mengikuti `bukti-bab4.md`, karena tiap skenario pengujian sekaligus menghasilkan gambarnya.

## Format penulisan (ikuti `draft_isi_ta.md`)
- Ejaan "Anugrah Husada", istilah "inventory" bukan "inventaris".
- Placeholder ditulis `【...】`, jangan dikarang.
- Screenshot diberi nomor "Gambar 4.x" berurutan langsung.
- Pembahasan (4.5) menjawab rumusan masalah dengan bukti Bab IV; Bab V hanya menyimpulkan, tidak memunculkan klaim baru.
