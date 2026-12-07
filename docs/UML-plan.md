# Rencana Diagram UML Sipokat

Sistem: **Sipokat Sistem Inventory Obat + SPK SAW (Apotek Anugrah Husada)**

Dokumen ini memuat **kode Mermaid** untuk setiap diagram rancangan yang disajikan pada **Bab IV
subbab 4.1 Perancangan Sistem**, dengan penomoran gambar yang sama seperti pada
`draft_isi_ta_4-5.md`. Sampai 2026-12-03 diagram ini berada di Bab III 3.4.1 sebagai Gambar 3.2
sampai 3.7; atas masukan pembimbing ("rancang bangun" harus dimulai dari rancangan sebelum tampilan),
diagram dipindah ke awal Bab IV. Class Diagram dan Sequence Diagram tidak digunakan karena struktur
data diwakili ERD dan struktur tabel.

**Cara pakai:** render di VS Code (ekstensi Markdown Preview Mermaid) atau di [mermaid.live](https://mermaid.live), lalu ekspor PNG/SVG dan sisipkan ke naskah pada penanda `【Gambar 4.x: ...】`.

## Aktor

Pemetaan mengikuti matriks hak akses yang benar-benar berlaku di `database/seeders/RoleSeeder.php`
dan penerima notifikasi di `CheckStockAndExpiryCommand` (semua pengguna).

| Aktor | Peran | Ringkasan hak akses |
|-------|-------|---------------------|
| **Admin** | Apoteker Penanggung Jawab | Akses penuh: pengguna, master data, kriteria & bobot SAW, seluruh transaksi |
| **Petugas** | Staf Apotek | PO, penerimaan, penjualan, stok opname, Buat PO dari ranking; master data hanya baca |
| **Pemilik** | Pemilik / Manajer | Dashboard, kartu stok, laporan, hasil perangkingan; seluruhnya baca-saja |

## Daftar gambar

| Gambar | Judul | Prioritas |
|---|---|---|
| 4.1 | Use Case Diagram Sistem | Wajib |
| 4.2 | Activity Diagram Login (F-01) | Wajib |
| 4.3 | Activity Diagram Pengelolaan Data Obat (F-02) | Wajib |
| 4.4 | Activity Diagram Pesanan Pembelian (F-03) | Wajib |
| 4.5 | Activity Diagram Penerimaan Obat (F-03) | Wajib |
| 4.6 | Activity Diagram Penjualan (F-03) | Wajib |
| 4.7 | Activity Diagram Stok Opname (F-03) | Wajib |
| 4.8 | Activity Diagram Notifikasi (F-04) | Wajib |
| 4.9 | Activity Diagram Perhitungan Prioritas Restock (F-06/F-07) | **Wajib (inti)** |
| 4.10 | Entity Relationship Diagram (ERD) notasi Chen, digambar di draw.io (lihat bagian "Rancangan Teks ERD Notasi Chen") | Wajib |

Struktur tabel (Tabel 4.3 sampai 4.17) ditulis langsung di `draft_isi_ta_4-5.md` 4.1.3, diambil dari
`information_schema` MySQL lokal per 2026-12-03.

---

## Gambar 4.1 Use Case Diagram Sistem

Setiap use case diturunkan dari satu kebutuhan fungsional Tabel 3.3 (F-01 sampai F-07). Definisinya
ada di Tabel 4.2 `draft_isi_ta_4-5.md`.

| Kode | Use Case | Admin | Petugas | Pemilik | F |
|---|----------|:---:|:---:|:---:|---|
| UC-01 | Login | ✅ | ✅ | ✅ | F-01 |
| UC-02 | Kelola Pengguna dan Hak Akses | ✅ | | | F-01 |
| UC-03 | Kelola Data Obat | ✅ | | | F-02 |
| UC-04 | Kelola Data PBF dan Satuan | ✅ | | | F-02 |
| UC-05 | Kelola Pesanan Pembelian | ✅ | ✅ | | F-03 |
| UC-06 | Catat Penerimaan Obat | ✅ | ✅ | | F-03 |
| UC-07 | Catat Penjualan | ✅ | ✅ | | F-03 |
| UC-08 | Kelola Stok Opname | ✅ | ✅ | | F-03 |
| UC-09 | Lihat Kartu Stok | ✅ | ✅ | ✅ | F-05 |
| UC-10 | Terima Notifikasi Stok Minimum dan Kedaluwarsa | ✅ | ✅ | ✅ | F-04 |
| UC-11 | Lihat Laporan Inventory | ✅ | ✅ | ✅ | F-05 |
| UC-12 | Kelola Kriteria dan Bobot SAW | ✅ | | | F-06 |
| UC-13 | Hitung Prioritas Restock | ✅ | ✅ | ✅ | F-06 |
| UC-14 | Lihat Hasil Perangkingan | ✅ | ✅ | ✅ | F-07 |
| UC-15 | Buat PO dari Hasil Perangkingan | ✅ | ✅ | | F-06, F-03 |

Relasi antar use case: UC-14 `«include»` UC-13 (perangkingan selalu dihitung ulang saat dibuka),
UC-15 `«extend»` UC-14 (opsional, dari tabel perangkingan).

> **Catatan render:** aktor di kiri dan kanan, use case dalam kotak subsistem. Dua garis putus-putus
> include/extend dapat menggeser susunan kolom pada Mermaid. Kalau hasilnya berantakan, gambar
> ulang di draw.io dengan isi yang sama; yang wajib dipertahankan hanya aktor, 15 use case, garis
> aktor ke use case sesuai tabel di atas, serta satu include dan satu extend.

```mermaid
---
config:
  layout: fixed
---
flowchart LR
    admin(("👤 Admin"))
    petugas(("👤 Petugas"))
    pemilik(("👤 Pemilik"))

    subgraph SIP["Sistem Sipokat"]
        UC01(["Login"])
        UC02(["Kelola Pengguna<br/>dan Hak Akses"])
        UC03(["Kelola Data Obat"])
        UC04(["Kelola Data PBF<br/>dan Satuan"])
        UC05(["Kelola Pesanan<br/>Pembelian"])
        UC06(["Catat Penerimaan<br/>Obat"])
        UC07(["Catat Penjualan"])
        UC08(["Kelola Stok Opname"])
        UC09(["Lihat Kartu Stok"])
        UC10(["Terima Notifikasi Stok<br/>Minimum & Kedaluwarsa"])
        UC11(["Lihat Laporan<br/>Inventory"])
        UC12(["Kelola Kriteria<br/>dan Bobot SAW"])
        UC13(["Hitung Prioritas<br/>Restock"])
        UC14(["Lihat Hasil<br/>Perangkingan"])
        UC15(["Buat PO dari Hasil<br/>Perangkingan"])
    end

    admin --- UC01 & UC02 & UC03 & UC04 & UC05 & UC06 & UC07 & UC08 & UC09 & UC10 & UC11 & UC12 & UC13 & UC14 & UC15
    petugas --- UC01 & UC05 & UC06 & UC07 & UC08 & UC09 & UC10 & UC11 & UC13 & UC14 & UC15
    UC01 & UC09 & UC10 & UC11 & UC13 & UC14 --- pemilik

    UC14 -. "«include»" .-> UC13
    UC15 -. "«extend»" .-> UC14

    classDef actor fill:#ffffff,stroke:#000000,stroke-width:1.5px,color:#000000;
    classDef usecase fill:#ffffff,stroke:#000000,stroke-width:1px,color:#000000;
    class admin,petugas,pemilik actor;
    class UC01,UC02,UC03,UC04,UC05,UC06,UC07,UC08,UC09,UC10,UC11,UC12,UC13,UC14,UC15 usecase;
    style SIP fill:#ffffff,stroke:#000000,stroke-width:1px;
```

---

## Gambar 4.2 Activity Diagram Login (F-01)

Login memakai **email**, bukan username (`users.email` unik).

```mermaid
---
config:
  layout: fixed
---
flowchart TB
 subgraph s1[" "]
        A((" "))
        B["Membuka Halaman Login"]
        C["Memasukkan Email dan Kata Sandi"]
        D{"Kredensial Valid?"}
        G["Menampilkan Pesan Kesalahan"]
        E["Memuat Peran dan Hak Akses Pengguna"]
        H["Menampilkan Dashboard dan Menu Sesuai Hak Akses"]
        F((" "))
  end
    A --> B
    B --> C
    C L_C_D_0@--> D
    D L_D_G_0@-- Tidak --> G
    G --> C
    D L_D_E_0@-- Ya --> E
    E --> H
    H --> F

    style A fill:#000000
    style D fill:#FFD600
    style F fill:#000000

    L_C_D_0@{ curve: linear }
    L_D_G_0@{ curve: linear }
    L_D_E_0@{ curve: linear }
```

---

## Gambar 4.3 Activity Diagram Pengelolaan Data Obat (F-02)

Lima isian (M1–M12): nama, kategori, satuan jual, kemasan beli + isi, batas minimum. Nama unik
(dinormalkan huruf besar), kode `OBT####` dibuat saat menyimpan obat baru.

```mermaid
---
config:
  layout: fixed
---
flowchart TB
 subgraph s1[" "]
        A((" "))
        B["Membuka Menu Data Obat"]
        C{"Cara Memasukkan Data?"}
        D["Mengisi Nama, Kategori, Satuan Jual, Kemasan Beli dan Isi, Batas Minimum"]
        E{"Nama Belum Dipakai dan Isian Valid?"}
        G["Menampilkan Pesan Kesalahan"]
        H{"Obat Baru?"}
        I["Membuat Kode OBT#### Berurutan"]
        J["Menyimpan Data Obat"]
        K["Mengunggah Berkas Excel"]
        L["Memvalidasi Setiap Baris"]
        M["Menyimpan Baris Valid dan Melaporkan Baris Gagal"]
        Z((" "))
  end
    A --> B
    B --> C
    C -- Formulir --> D
    C -- Impor Excel --> K
    D L_D_E_0@--> E
    E L_E_G_0@-- Tidak --> G
    G --> D
    E L_E_H_0@-- Ya --> H
    H -- Ya --> I
    I --> J
    H -- Tidak --> J
    J --> Z
    K --> L
    L --> M
    M --> Z

    style A fill:#000000
    style C fill:#FFD600
    style E fill:#FFD600
    style H fill:#FFD600
    style Z fill:#000000

    L_D_E_0@{ curve: linear }
    L_E_G_0@{ curve: linear }
    L_E_H_0@{ curve: linear }
```

---

## Gambar 4.4 Activity Diagram Pesanan Pembelian (F-03)

PO dibuat setelah konfirmasi ke PBF (WA). Status tidak diisi manual: diturunkan dari penerimaan
(pending / partial / received), kecuali "closed" lewat aksi tutup.

```mermaid
---
config:
  layout: fixed
---
flowchart TB
 subgraph s1[" "]
        A((" "))
        B["Membuka Menu Pesanan Pembelian"]
        C["Memilih PBF dan Tanggal Pesanan"]
        D["Menambah Obat, Jumlah, dan Harga per Kemasan Beli"]
        E{"Data Lengkap dan Valid?"}
        F["Menampilkan Pesan Kesalahan"]
        G["Mengonversi Jumlah dan Harga ke Satuan Jual"]
        H["Membuat Nomor PO dan Menyimpan dengan Status Pending"]
        Z((" "))
  end
    A --> B
    B --> C
    C --> D
    D L_D_E_0@--> E
    E L_E_F_0@-- Tidak --> F
    F --> D
    E L_E_G_0@-- Ya --> G
    G --> H
    H --> Z

    style A fill:#000000
    style E fill:#FFD600
    style Z fill:#000000

    L_D_E_0@{ curve: linear }
    L_E_F_0@{ curve: linear }
    L_E_G_0@{ curve: linear }
```

---

## Gambar 4.5 Activity Diagram Penerimaan Obat (F-03)

Satu RO = satu faktur; nomor faktur unik per PBF; PO opsional; tiap baris wajib batch + ED
(bulan-tahun) > tanggal terima. Tidak ada tanggal produksi.

```mermaid
---
config:
  layout: fixed
---
flowchart TB
 subgraph s1[" "]
        A((" "))
        B["Membuka Menu Penerimaan Obat"]
        C["Memilih PBF dan Mengisi Nomor Faktur serta Tanggal Terima"]
        D{"Berdasarkan PO?"}
        E["Memilih PO dan Mencentang Item yang Datang"]
        F["Menambah Baris Obat Secara Manual"]
        G["Mengisi Jumlah dan Harga per Kemasan, Nomor Batch, serta Bulan-Tahun Kedaluwarsa"]
        H{"Faktur Unik per PBF dan ED Lebih Lama dari Tanggal Terima?"}
        I["Menampilkan Pesan Kesalahan"]
        J["Menyimpan Penerimaan"]
        K["Mengonversi Jumlah ke Satuan Jual"]
        L["Mencatat Setiap Baris sebagai Lapisan Stok Baru per Batch"]
        M["Menghitung Ulang HPP Rata-rata Bergerak"]
        N["Memperbarui Status PO dan Status Stok Obat"]
        Z((" "))
  end
    A --> B
    B --> C
    C --> D
    D -- Ya --> E
    D -- Tidak --> F
    E --> G
    F --> G
    G L_G_H_0@--> H
    H L_H_I_0@-- Tidak --> I
    I --> G
    H L_H_J_0@-- Ya --> J
    J --> K
    K --> L
    L --> M
    M --> N
    N --> Z

    style A fill:#000000
    style D fill:#FFD600
    style H fill:#FFD600
    style Z fill:#000000

    L_G_H_0@{ curve: linear }
    L_H_I_0@{ curve: linear }
    L_H_J_0@{ curve: linear }
```

---

## Gambar 4.6 Activity Diagram Penjualan (F-03)

Dua validasi (S1–S7): qty ≤ stok tersedia dan harga jual ≥ HPP. Alokasi FEFO otomatis, satu baris
penjualan bisa pecah ke beberapa lapisan. Tidak ada edit (hapus lalu buat ulang).

```mermaid
---
config:
  layout: fixed
---
flowchart TB
 subgraph s1[" "]
        A((" "))
        B["Membuka Menu Penjualan"]
        C["Memilih Obat, Jumlah, dan Harga Jual"]
        D["Menampilkan Stok Tersedia dan Pratinjau Alokasi Batch"]
        E{"Jumlah Kurang dari atau Sama dengan Stok Tersedia?"}
        F["Menampilkan Pesan Stok Tidak Mencukupi"]
        G{"Harga Jual Tidak Kurang dari HPP?"}
        H["Menampilkan Pesan Harga di Bawah HPP"]
        I["Menyimpan Penjualan"]
        J["Mengurangi Stok dari Batch dengan ED Terdekat (FEFO)"]
        K["Memperbarui Status Stok Obat"]
        Z((" "))
  end
    A --> B
    B --> C
    C --> D
    D L_D_E_0@--> E
    E L_E_F_0@-- Tidak --> F
    F --> C
    E L_E_G_0@-- Ya --> G
    G L_G_H_0@-- Tidak --> H
    H --> C
    G L_G_I_0@-- Ya --> I
    I --> J
    J --> K
    K --> Z

    style A fill:#000000
    style E fill:#FFD600
    style G fill:#FFD600
    style Z fill:#000000

    L_D_E_0@{ curve: linear }
    L_E_F_0@{ curve: linear }
    L_E_G_0@{ curve: linear }
    L_G_H_0@{ curve: linear }
    L_G_I_0@{ curve: linear }
```

---

## Gambar 4.7 Activity Diagram Stok Opname (F-03)

D1–D3: hitung fisik per lapisan; selisih menjadi C (kurang) atau D (lebih) pada lapisan itu. Batch
belum tercatat menjadi lapisan D baru. Jalur yang sama untuk retur/pemusnahan obat kedaluwarsa.

```mermaid
---
config:
  layout: fixed
---
flowchart TB
 subgraph s1[" "]
        A((" "))
        B["Membuka Menu Stok Opname"]
        C["Memilih Obat"]
        D["Menampilkan Batch yang Masih Bersisa beserta Sisa Sistem"]
        E["Mengisi Jumlah Fisik per Batch dan Menambah Batch Baru Bila Ditemukan"]
        F{"Ada Selisih?"}
        G{"Fisik Lebih Sedikit?"}
        H["Mencatat Penyesuaian Keluar (C) pada Batch Itu"]
        I["Mencatat Penyesuaian Masuk (D) pada Batch Itu"]
        J["Menyimpan Opname"]
        K["Menghitung Ulang HPP dan Status Stok"]
        Z((" "))
  end
    A --> B
    B --> C
    C --> D
    D --> E
    E L_E_F_0@--> F
    F -- Tidak --> J
    F L_F_G_0@-- Ya --> G
    G -- Ya --> H
    G -- Tidak --> I
    H --> J
    I --> J
    J --> K
    K --> Z

    style A fill:#000000
    style F fill:#FFD600
    style G fill:#FFD600
    style Z fill:#000000

    L_E_F_0@{ curve: linear }
    L_F_G_0@{ curve: linear }
```

---

## Gambar 4.8 Activity Diagram Notifikasi Stok Minimum dan Kedaluwarsa (F-04)

Dijalankan penjadwal `sipokat:check-stock-and-expiry` setiap hari pukul 08.00; notifikasi dikirim ke
seluruh pengguna. Batch yang sudah habis tidak diperingatkan.

```mermaid
---
config:
  layout: fixed
---
flowchart TB
 subgraph s1[" "]
        A((" "))
        B["Penjadwal Menjalankan Pemeriksaan Harian Pukul 08.00"]
        C["Menghitung Ulang Status Stok Seluruh Obat Aktif"]
        D{"Ada Obat dengan Stok Tersedia di Bawah Batas Minimum?"}
        E["Mengirim Notifikasi Stok Menipis ke Seluruh Pengguna"]
        F{"Ada Batch Bersisa dengan ED dalam 90 Hari?"}
        G["Mengirim Notifikasi Mendekati Kedaluwarsa ke Seluruh Pengguna"]
        H["Pengguna Membuka Notifikasi dan Menuju Dashboard"]
        Z((" "))
  end
    A --> B
    B --> C
    C L_C_D_0@--> D
    D -- Ya --> E
    D -- Tidak --> F
    E --> F
    F -- Ya --> G
    F -- Tidak --> Z
    G --> H
    H --> Z

    style A fill:#000000
    style D fill:#FFD600
    style F fill:#FFD600
    style Z fill:#000000

    L_C_D_0@{ curve: linear }
```

---

## Gambar 4.9 Activity Diagram Perhitungan Prioritas Restock (SAW) (F-06/F-07) **(inti)**

> **Catatan render:** C1–C4 di sini masing-masing adalah rasio stok tersedia terhadap batas
> minimum, permintaan per bulan, sisa hari ke ED batch terjauh yang masih bersisa, dan HPP
> rata-rata bergerak (bukan stok mutlak maupun harga master, lihat `draft_isi_ta.md` 3.4.2).
> Hasil perhitungan **tidak disimpan** ke basis data. Langkah "Menyimpan Hasil Perhitungan" pada
> versi diagram sebelumnya sudah dihapus, karena tabel riwayatnya sendiri sudah dibuang dari
> skema (lihat Gambar 4.10). Sistem memakai ulang hasil dari cache aplikasi selama kartu stok,
> master obat, dan kriteria belum berubah, baru menghitung ulang bila salah satunya berubah.

```mermaid
---
config:
  layout: fixed
---
flowchart TB
 subgraph s1[" "]
        A((" "))
        B["Membuka Halaman atau Dashboard Prioritas Restock"]
        C["Menentukan Periode Perhitungan"]
        D["Mengambil Kriteria dan Bobot yang Aktif"]
        E{"Total Bobot Sama dengan 1?"}
        F["Menampilkan Peringatan Bobot Tidak Valid"]
        P{"Cache Masih Berlaku?"}
        G["Mengambil Obat Aktif yang Memiliki Kartu Stok"]
        H["Menghitung Nilai Mentah C1 sampai C4"]
        I["Mengonversi Nilai Mentah ke Skala 1 sampai 5"]
        J["Normalisasi Matriks (Cost: Min/X, Benefit: X/Max)"]
        K["Menghitung Nilai Preferensi Vi = ΣWj × Rij"]
        L["Mengurutkan Obat dengan Peringkat Padat"]
        N["Menampilkan Tabel Perangkingan Prioritas Restock"]
        Z((" "))
  end
    A --> B
    B --> C
    C --> D
    D L_D_E_0@--> E
    E L_E_F_0@-- Tidak --> F
    F --> Z
    E L_E_P_0@-- Ya --> P
    P L_P_N_0@-- Ya, Pakai Cache --> N
    P L_P_G_0@-- Tidak --> G
    G --> H
    H --> I
    I --> J
    J --> K
    K --> L
    L --> N
    N --> Z

    style A fill:#000000
    style E fill:#FFD600
    style P fill:#FFD600
    style Z fill:#000000
    style H stroke-width:3px
    style I stroke-width:3px
    style J stroke-width:3px
    style K stroke-width:3px
    style L stroke-width:3px

    L_D_E_0@{ curve: linear }
    L_E_F_0@{ curve: linear }
    L_E_P_0@{ curve: linear }
    L_P_N_0@{ curve: linear }
    L_P_G_0@{ curve: linear }
```

---

## ERD Mermaid (rujukan teknis, tidak lagi menjadi Gambar 4.10)

> **Diganti 2026-12-06:** Gambar 4.10 di naskah memakai ERD notasi Chen (bagian paling bawah
> berkas ini). Diagram Mermaid di bawah tetap disimpan sebagai rujukan kolom dan foreign key
> saat menggambar, tetapi tidak diekspor ke naskah.

> **Catatan:** rak obat sudah dihapus (M1), kategori dikunci tanpa CRUD (3 golongan: Obat Bebas,
> Obat Keras, Alat Kesehatan), harga beli/jual pindah dari master obat ke transaksi dan kartu
> stok (M4, M5, M8, M12), dan `SAW_CALCULATIONS`/`SAW_CALCULATION_RESULTS` sudah dihapus dari
> skema sejak hasil SAW tidak lagi disimpan (lihat Gambar 4.9). `SAW_CRITERIA` berdiri sendiri
> tanpa relasi tabel lain dibaca langsung oleh layanan SAW saat perhitungan dijalankan.

```mermaid
erDiagram
    USERS {
        int id PK
        string name
        string email
        string password
    }
    MEDICINE_CATEGORIES {
        int id PK
        string name
        string alias
    }
    UNITS {
        int id PK
        string name
    }
    SUPPLIERS {
        int id PK
        string code
        string name
        string phone
    }
    MEDICINES {
        int id PK
        string code
        string name
        int category_id FK
        int unit_id FK
        int pack_unit_id FK
        int pack_size
        int min_stock
        string stock_status
    }
    PURCHASE_ORDERS {
        int id PK
        string po_number
        int supplier_id FK
        date po_date
        string status_receive_order
        int created_by FK
    }
    PURCHASE_ORDER_ITEMS {
        int id PK
        int purchase_order_id FK
        int medicine_id FK
        int pack_qty
        int qty
        decimal price
        decimal pack_price
    }
    RECEIVE_ORDERS {
        int id PK
        string receive_order_number
        string invoice_number
        int purchase_order_id FK
        int supplier_id FK
        date receive_date
        int received_by FK
    }
    RECEIVE_ORDER_ITEMS {
        int id PK
        int receive_order_id FK
        int medicine_id FK
        int pack_qty
        int qty
        decimal price
        decimal pack_price
        string batch_number
        date expired_date
    }
    ORDERS {
        int id PK
        string order_code
        date order_date
        decimal grand_total
        int created_by FK
    }
    ORDER_ITEMS {
        int id PK
        int order_id FK
        int medicine_id FK
        int qty
        decimal price
    }
    MEDICINE_STOCKS {
        int id PK
        int medicine_id FK
        string type_account
        int qty
        string batch_number
        date expired_date
        int layer_stock_id FK
        decimal hpp
        decimal hpp_avg
        date date
    }
    MEDICINE_STOCK_OPNAMES {
        int id PK
        string opname_number
        date opname_date
        int created_by FK
    }
    MEDICINE_STOCK_OPNAME_ITEMS {
        int id PK
        int medicine_stock_opname_id FK
        int medicine_id FK
        int layer_stock_id FK
        int qty
        string type_account
        string batch_number
        date expired_date
    }
    SAW_CRITERIA {
        int id PK
        string code
        string name
        string type
        decimal weight
        json scale_rules
    }

    MEDICINE_CATEGORIES ||--o{ MEDICINES : mengelompokkan
    UNITS ||--o{ MEDICINES : "satuan jual"
    UNITS ||--o{ MEDICINES : "kemasan beli"

    SUPPLIERS ||--o{ PURCHASE_ORDERS : memasok
    USERS ||--o{ PURCHASE_ORDERS : membuat
    PURCHASE_ORDERS ||--o{ PURCHASE_ORDER_ITEMS : memiliki
    MEDICINES ||--o{ PURCHASE_ORDER_ITEMS : dipesan

    PURCHASE_ORDERS ||--o{ RECEIVE_ORDERS : ditindaklanjuti
    SUPPLIERS ||--o{ RECEIVE_ORDERS : memasok
    USERS ||--o{ RECEIVE_ORDERS : menerima
    RECEIVE_ORDERS ||--o{ RECEIVE_ORDER_ITEMS : memiliki
    MEDICINES ||--o{ RECEIVE_ORDER_ITEMS : diterima

    USERS ||--o{ ORDERS : mencatat
    ORDERS ||--o{ ORDER_ITEMS : memiliki
    MEDICINES ||--o{ ORDER_ITEMS : dijual

    USERS ||--o{ MEDICINE_STOCK_OPNAMES : membuat
    MEDICINE_STOCK_OPNAMES ||--o{ MEDICINE_STOCK_OPNAME_ITEMS : memiliki
    MEDICINES ||--o{ MEDICINE_STOCK_OPNAME_ITEMS : disesuaikan

    MEDICINES ||--o{ MEDICINE_STOCKS : mencatat
    RECEIVE_ORDER_ITEMS ||--o{ MEDICINE_STOCKS : membentuk
    RECEIVE_ORDERS ||--o{ MEDICINE_STOCKS : menambah
    ORDERS ||--o{ MEDICINE_STOCKS : mengurangi
    MEDICINE_STOCK_OPNAMES ||--o{ MEDICINE_STOCKS : menyesuaikan
    MEDICINE_STOCKS ||--o{ MEDICINE_STOCKS : "lapisan asal"
```

> **Catatan ERD:** entitas ditampilkan dengan atribut inti saja agar diagram tetap terbaca. Bila pembimbing meminta ERD lengkap, gunakan versi lengkap di bawah ini.

---

## Lampiran ERD Lengkap *(opsional, seluruh atribut sesuai struktur tabel database)*

Dibangun langsung dari struktur migration aktual per 2026-10-03 (14 tabel transaksional dan
master, ditambah `saw_criteria` yang berdiri sendiri, total 15 tabel). Tabel infrastruktur
framework (cache, jobs, sessions, permission/roles Spatie, notifications, settings,
imports/exports) tidak diikutkan karena bukan bagian dari ERD bisnis inti. `medicine_racks` serta
`saw_calculations`/`saw_calculation_results` sudah dihapus dari skema (lihat catatan di Gambar
4.10) dan karena itu tidak muncul di sini.
Gunakan versi ini kalau pembimbing minta detail penuh; kalau tidak, cukup pakai ERD Mermaid ringkas di atas sebagai rujukan.

```mermaid
erDiagram
    USERS {
        int id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
        string remember_token
        timestamp created_at
        timestamp updated_at
    }
    UNITS {
        int id PK
        string name
        string alias
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }
    MEDICINE_CATEGORIES {
        int id PK
        string name
        string alias
        string description
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }
    SUPPLIERS {
        int id PK
        string code UK
        string name
        string address
        string phone
        string fax
        string status
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }
    MEDICINES {
        int id PK
        string code UK
        string name
        int category_id FK
        int unit_id FK
        int pack_unit_id FK
        int pack_size
        int min_stock
        string stock_status
        string status
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }
    PURCHASE_ORDERS {
        int id PK
        string po_number UK
        int supplier_id FK
        date po_date
        string status_receive_order
        int created_by FK
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }
    PURCHASE_ORDER_ITEMS {
        int id PK
        int purchase_order_id FK
        int medicine_id FK
        int pack_unit_id FK
        int pack_size
        int pack_qty
        int qty
        decimal price
        decimal pack_price
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }
    RECEIVE_ORDERS {
        int id PK
        string receive_order_number UK
        string invoice_number
        int purchase_order_id FK
        int supplier_id FK
        date receive_date
        int received_by FK
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }
    RECEIVE_ORDER_ITEMS {
        int id PK
        int receive_order_id FK
        int medicine_id FK
        string medicine_name
        int pack_unit_id FK
        int pack_size
        int pack_qty
        int qty
        decimal price
        decimal pack_price
        string batch_number
        date expired_date
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }
    MEDICINE_STOCKS {
        int id PK
        int medicine_id FK
        int qty
        string type_account
        string batch_number
        date expired_date
        int receive_order_id FK
        int receive_order_item_id FK
        int layer_stock_id FK
        int medicine_stock_opname_id FK
        int order_id FK
        decimal hpp
        int hpp_avg
        date date
        string description
        int created_by FK
        timestamp created_at
        timestamp updated_at
    }
    MEDICINE_STOCK_OPNAMES {
        int id PK
        string opname_number UK
        date opname_date
        string status
        string description
        int created_by FK
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }
    MEDICINE_STOCK_OPNAME_ITEMS {
        int id PK
        int medicine_stock_opname_id FK
        int medicine_id FK
        int layer_stock_id FK
        string batch_number
        date expired_date
        int qty
        decimal hpp
        string type_account
        string note
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }
    ORDERS {
        int id PK
        string order_code UK
        date order_date
        decimal grand_total
        string note
        int created_by FK
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }
    ORDER_ITEMS {
        int id PK
        int order_id FK
        int medicine_id FK
        string medicine_name
        int qty
        decimal price
        timestamp created_at
        timestamp updated_at
    }
    SAW_CRITERIA {
        int id PK
        string code UK
        string name
        string type
        decimal weight
        json scale_rules
        string description
        int sort_order
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    MEDICINE_CATEGORIES ||--o{ MEDICINES : mengelompokkan
    UNITS ||--o{ MEDICINES : "satuan jual"
    UNITS ||--o{ MEDICINES : "kemasan beli"

    SUPPLIERS ||--o{ PURCHASE_ORDERS : memasok
    USERS ||--o{ PURCHASE_ORDERS : membuat
    PURCHASE_ORDERS ||--o{ PURCHASE_ORDER_ITEMS : memiliki
    MEDICINES ||--o{ PURCHASE_ORDER_ITEMS : dipesan

    PURCHASE_ORDERS ||--o{ RECEIVE_ORDERS : ditindaklanjuti
    SUPPLIERS ||--o{ RECEIVE_ORDERS : memasok
    USERS ||--o{ RECEIVE_ORDERS : menerima
    RECEIVE_ORDERS ||--o{ RECEIVE_ORDER_ITEMS : memiliki
    MEDICINES ||--o{ RECEIVE_ORDER_ITEMS : diterima

    USERS ||--o{ ORDERS : mencatat
    ORDERS ||--o{ ORDER_ITEMS : memiliki
    MEDICINES ||--o{ ORDER_ITEMS : dijual

    USERS ||--o{ MEDICINE_STOCK_OPNAMES : membuat
    MEDICINE_STOCK_OPNAMES ||--o{ MEDICINE_STOCK_OPNAME_ITEMS : memiliki
    MEDICINES ||--o{ MEDICINE_STOCK_OPNAME_ITEMS : disesuaikan

    MEDICINES ||--o{ MEDICINE_STOCKS : mencatat
    RECEIVE_ORDER_ITEMS ||--o{ MEDICINE_STOCKS : membentuk
    USERS ||--o{ MEDICINE_STOCKS : mencatat
    RECEIVE_ORDERS ||--o{ MEDICINE_STOCKS : menambah
    ORDERS ||--o{ MEDICINE_STOCKS : mengurangi
    MEDICINE_STOCK_OPNAMES ||--o{ MEDICINE_STOCKS : menyesuaikan
    MEDICINE_STOCKS ||--o{ MEDICINE_STOCKS : "lapisan asal"
```

---

## Rancangan Teks ERD Notasi Chen (bahan menggambar ulang Gambar 4.10)

Versi ini menyusun ERD dari skema yang berjalan sekarang ke notasi Chen: entitas berupa persegi
panjang, atribut berupa oval (primary key diberi garis bawah), relasi berupa belah ketupat dengan
kardinalitas `1` / `N` / `M` di garisnya. Gambar akhirnya dibuat di draw.io; bagian ini cukup
sebagai daftar isi gambar.

### Notasi yang dipakai

Sama dengan Tabel 2.x di `draft_isi_ta.md` subbab 2.2.6. Pakai bentuk yang persis ini di draw.io
(menu Entity Relation) supaya gambar dan tabel simbol cocok:

| Simbol | Arti | Contoh di diagram ini |
|---|---|---|
| Persegi panjang | Entitas | Obat, Penjualan |
| Oval | Atribut | name, min_stock |
| Oval, teks digaris bawah | Primary key | id |
| Belah ketupat | Relasi (kata kerja) | Menjual, Memuat |
| Garis | Penghubung | Obat ke Menjual |
| `1`, `N`, `M` di garis | Kardinalitas | Penjualan `M` Menjual `N` Obat |

Penamaan atribut memakai **nama kolom asli** (`min_stock`, `expired_date`), bukan terjemahan,
supaya oval di gambar bisa dicocokkan satu per satu dengan Tabel 4.3 sampai 4.17. Nama entitas
memakai **nama tabel asli** (`medicines`, `receive_orders`), sedangkan nama relasi memakai kata
kerja bahasa Indonesia. Kolom "Entitas" pada Langkah 1 hanya padanan Indonesia untuk dibaca,
yang ditulis di kotak adalah kolom "Tabel".

### Aturan konversi dari tabel ke notasi Chen

1. Tabel master dan tabel kepala transaksi menjadi **entitas** (11 entitas).
2. Tabel detail (`purchase_order_items`, `receive_order_items`, `order_items`,
   `medicine_stock_opname_items`) **tidak** digambar sebagai entitas, tetapi sebagai **relasi M:N
   beratribut** antara kepala transaksi dan Obat, sama seperti relasi "Meminjam" pada contoh
   perpustakaan. Kolom isinya menjadi oval yang menempel pada belah ketupat.
3. Kolom foreign key (`..._id`, `created_by`, `received_by`) **tidak** digambar sebagai oval,
   karena sudah diwakili garis relasi.
4. Kolom `created_at`, `updated_at`, `deleted_at`, `remember_token`, dan `email_verified_at` tidak
   digambar. Semuanya tetap tercantum di struktur tabel (Tabel 4.3 sampai 4.17).
5. Primary key setiap entitas adalah `id` (digaris bawah). Kolom unik lain seperti `code` cukup
   oval biasa.

### Langkah 1. Entitas dan atributnya

| No | Entitas (kotak) | Tabel | Atribut (oval), PK digaris bawah |
|---|---|---|---|
| E1 | Pengguna | `users` | <u>id</u>, name, email, password |
| E2 | Kategori | `medicine_categories` | <u>id</u>, name, alias, description |
| E3 | Satuan | `units` | <u>id</u>, name, alias |
| E4 | PBF | `suppliers` | <u>id</u>, code, name, address, phone, fax, status |
| E5 | Obat | `medicines` | <u>id</u>, code, name, pack_size, min_stock, stock_status, status |
| E6 | Pesanan Pembelian | `purchase_orders` | <u>id</u>, po_number, po_date, status_receive_order |
| E7 | Penerimaan | `receive_orders` | <u>id</u>, receive_order_number, invoice_number, receive_date |
| E8 | Penjualan | `orders` | <u>id</u>, order_code, order_date, grand_total, note |
| E9 | Stok Opname | `medicine_stock_opnames` | <u>id</u>, opname_number, opname_date, status, description |
| E10 | Kartu Stok | `medicine_stocks` | <u>id</u>, date, type_account, qty, batch_number, expired_date, hpp, hpp_avg, description |
| E11 | Kriteria SAW | `saw_criteria` | <u>id</u>, code, name, type, weight, scale_rules, description, sort_order, is_active |

### Langkah 2. Relasi (belah ketupat) dan kardinalitas

Kolom "Sisi 1" dan "Sisi 2" ditulis berurutan dengan angka kardinalitas di garis masing-masing.

| No | Sisi 1 | Relasi | Sisi 2 | Kardinalitas | Atribut relasi (oval di belah ketupat) | Asal kolom |
|---|---|---|---|---|---|---|
| R1 | Kategori | Mengelompokkan | Obat | 1 : N | | `medicines.category_id` |
| R2 | Satuan | Menjadi Satuan Jual | Obat | 1 : N | | `medicines.unit_id` |
| R3 | Satuan | Menjadi Kemasan Beli | Obat | 1 : N | | `medicines.pack_unit_id` |
| R4 | PBF | Menerima Pesanan | Pesanan Pembelian | 1 : N | | `purchase_orders.supplier_id` |
| R5 | Pengguna | Membuat | Pesanan Pembelian | 1 : N | | `purchase_orders.created_by` |
| R6 | Pesanan Pembelian | Memuat | Obat | M : N | pack_size, pack_qty, qty, price, pack_price | tabel `purchase_order_items` |
| R7 | Pesanan Pembelian | Ditindaklanjuti | Penerimaan | 1 : N | | `receive_orders.purchase_order_id` (boleh kosong) |
| R8 | PBF | Mengirim | Penerimaan | 1 : N | | `receive_orders.supplier_id` |
| R9 | Pengguna | Menerima | Penerimaan | 1 : N | | `receive_orders.received_by` |
| R10 | Penerimaan | Berisi | Obat | M : N | medicine_name, pack_size, pack_qty, qty, price, pack_price, batch_number, expired_date | tabel `receive_order_items` |
| R11 | Pengguna | Mencatat | Penjualan | 1 : N | | `orders.created_by` |
| R12 | Penjualan | Menjual | Obat | M : N | medicine_name, qty, price | tabel `order_items` |
| R13 | Pengguna | Melakukan | Stok Opname | 1 : N | | `medicine_stock_opnames.created_by` |
| R14 | Stok Opname | Menghitung Fisik | Obat | M : N | batch_number, expired_date, qty, hpp, type_account, note | tabel `medicine_stock_opname_items` |
| R15 | Obat | Memiliki | Kartu Stok | 1 : N | | `medicine_stocks.medicine_id` |
| R16 | Penerimaan | Menambah | Kartu Stok | 1 : N | | `medicine_stocks.receive_order_id` |
| R17 | Penjualan | Mengurangi | Kartu Stok | 1 : N | | `medicine_stocks.order_id` |
| R18 | Stok Opname | Mengoreksi | Kartu Stok | 1 : N | | `medicine_stocks.medicine_stock_opname_id` |
| R19 | Kartu Stok | Asal Lapisan | Kartu Stok | 1 : N (rekursif) | | `medicine_stocks.layer_stock_id` |

Kriteria SAW (E11) **tidak punya relasi**. Gambar sendiri di pojok, lalu tulis di paragraf naskah
bahwa tabel ini hanya dibaca saat perhitungan SAW dan hasilnya tidak disimpan.

Tiga hal yang sengaja disederhanakan (sebut di naskah bila ditanya penguji):

- Kemasan pada baris PO dan penerimaan (`pack_unit_id`) adalah salinan satuan kemasan saat
  transaksi. Di R6 dan R10 cukup ditulis sebagai atribut `pack_size`, tanpa garis ke Satuan,
  supaya relasi tetap biner.
- Baris Kartu Stok sebenarnya menunjuk baris penerimaan (`receive_order_item_id`) dan baris
  opname menunjuk lapisan Kartu Stok (`layer_stock_id`). Notasi Chen tidak menghubungkan relasi
  ke relasi, jadi yang digambar hanya R16 (Penerimaan ke Kartu Stok). Rinciannya ada di Tabel 4.14
  dan 4.16.
- `medicine_stocks.created_by` tidak digambar agar Pengguna tidak tersambung ke semua entitas.

### Langkah 3. Urutan menggambar di draw.io

1. Taruh **Obat** di tengah kanvas, karena semua transaksi bermuara ke sana.
2. Taruh master di kiri: **Kategori** dan **Satuan** di atas kiri, **PBF** di bawah kiri.
   Hubungkan R1, R2, R3.
3. Taruh empat kepala transaksi melingkari Obat: **Pesanan Pembelian** (kiri atas),
   **Penerimaan** (kiri bawah), **Penjualan** (kanan atas), **Stok Opname** (kanan bawah).
   Gambar R6, R10, R12, R14 di antara masing-masing dan Obat, lengkap dengan oval atributnya.
4. Hubungkan PBF ke Pesanan Pembelian (R4) dan ke Penerimaan (R8), lalu Pesanan Pembelian ke
   Penerimaan (R7).
5. Taruh **Kartu Stok** di bawah Obat. Gambar R15 (dari Obat), R16, R17, R18 (dari ketiga
   transaksi), dan R19 sebagai garis melingkar kembali ke Kartu Stok sendiri.
6. Taruh **Pengguna** paling atas, lalu tarik R5, R9, R11, R13. Kalau garisnya terlalu ramai,
   Pengguna boleh digambar dua kali dengan catatan "entitas yang sama".
7. Tempel oval atribut setiap entitas (Langkah 1) mengelilingi kotaknya, garis bawahi `id`.
8. Tulis kardinalitas `1`, `N`, atau `M` di setiap garis dekat entitasnya.
9. Taruh **Kriteria SAW** sendirian di pojok kanan bawah.

### Langkah 4. Periksa sebelum diekspor

- 11 kotak, 19 belah ketupat, setiap belah ketupat punya tepat dua garis (R19 dua-duanya ke
  Kartu Stok).
- Empat relasi M:N (R6, R10, R12, R14) semuanya punya oval atribut; relasi 1:N tidak punya.
- Tidak ada oval berakhiran `_id`.
- Nama di setiap kotak sama persis dengan nama tabel di database dan judul Tabel 4.3 sampai 4.17.
