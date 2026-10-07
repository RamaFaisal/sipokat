# Rencana Diagram UML Sipokat

Sistem: **Sipokat Sistem Inventory Obat + SPK SAW (Apotek Anugrah Husada)**

Dokumen ini memuat **kode Mermaid** untuk setiap diagram yang dibutuhkan pada Bab III, dengan penomoran gambar yang sama seperti pada `draft_isi_ta.md`. Class Diagram tidak digunakan karena struktur data diwakili ERD.

**Cara pakai:** render di VS Code (ekstensi Markdown Preview Mermaid) atau di [mermaid.live](https://mermaid.live), lalu ekspor PNG/SVG dan sisipkan ke naskah pada penanda `【Sisipkan gambar di sini】`.

## Aktor

| Aktor | Peran | Ringkasan hak akses |
|-------|-------|---------------------|
| **Admin** | Apoteker Penanggung Jawab | Master data, konfigurasi kriteria & bobot SAW, jalankan perhitungan SAW, laporan, manajemen user |
| **Petugas** | Staf Gudang | Obat masuk (Receive Order), obat keluar (penjualan), stok opname, lihat stok |
| **Pemilik** | Manajer / Pemilik | Dashboard, laporan rekap, hasil perangkingan SAW (umumnya read-only) |

## Daftar gambar

| Gambar | Judul | Prioritas |
|---|---|---|
| 3.2 | Use Case Diagram Sistem | Wajib |
| 3.3 | Activity Diagram Login (F-01) | Wajib |
| 3.4 | Activity Diagram Pencatatan Obat Masuk (F-03) | Wajib |
| 3.5 | Activity Diagram Pencatatan Obat Keluar (F-03) | Wajib |
| 3.6 | Activity Diagram Perhitungan Prioritas Restock (F-06/F-07) | **Wajib (inti)** |
| 3.7 | Entity Relationship Diagram (ERD) | Wajib |

---

## Gambar 3.2 Use Case Diagram Sistem

Use case mengikuti persis 7 kebutuhan fungsional Tabel 3.3 (F-01–F-07) di `draft_isi_ta.md` tidak ditambah use case lain di luar yang tertulis di naskah. Pemetaan aktor mengikuti kolom "Kebutuhan Fitur dan Fungsi" pada Tabel 3.2.

| Kode | Use Case | Admin | Petugas | Pemilik |
|---|----------|:---:|:---:|:---:|
| F-01 | Login | ✅ | ✅ | ✅ |
| F-02 | Kelola Data Obat | ✅ | | |
| F-03 | Catat Obat Masuk & Keluar | ✅ | ✅ | |
| F-04 | Notifikasi Stok Minimum & Kedaluwarsa | ✅ | ✅ | |
| F-05 | Lihat Laporan Inventory | ✅ | | ✅ |
| F-06 | Hitung Prioritas Restock (SAW) | ✅ | ✅ | |
| F-07 | Lihat Hasil Perangkingan | ✅ | ✅ | ✅ |

> **Catatan render:** mengikuti gaya diagram use case klasik (aktor di kiri/kanan, use case dalam satu kolom vertikal di dalam kotak subsistem). Semua use case sengaja **tidak** dihubungkan satu sama lain hanya diberi edge dari/ke aktor supaya Mermaid menempatkan mereka pada rank yang sama (satu kolom) dan menyusunnya vertikal secara otomatis. Jangan tambahkan link berantai antar use case (termasuk invisible link `~~~`): pada `flowchart LR`, rank berjalan horizontal, jadi link semacam itu justru mendorong tiap node ke kolom berikutnya alih-alih menyusunnya vertikal.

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
        L(["Login"])
        OBT(["Kelola Data Obat"])
        TRX(["Catat Obat Masuk<br/>& Keluar"])
        NOT(["Notifikasi Stok Minimum<br/>& Kedaluwarsa"])
        LAP(["Lihat Laporan<br/>Inventory"])
        SAW(["Hitung Prioritas<br/>Restock (SAW)"])
        RNK(["Lihat Hasil<br/>Perangkingan"])
    end

    admin --- L & OBT & TRX & NOT & LAP & SAW & RNK
    petugas --- L & TRX & NOT & SAW & RNK
    L & LAP & RNK --- pemilik

    classDef actor fill:#ffffff,stroke:#000000,stroke-width:1.5px,color:#000000;
    classDef usecase fill:#ffffff,stroke:#000000,stroke-width:1px,color:#000000;
    class admin,petugas,pemilik actor;
    class L,OBT,TRX,NOT,LAP,SAW,RNK usecase;
    style SIP fill:#ffffff,stroke:#000000,stroke-width:1px;
```

---

## Gambar 3.3 Activity Diagram Login (F-01)

```mermaid
---
config:
  layout: fixed
---
flowchart TB
 subgraph s1[" "]
        A((" "))
        B["Akses Website"]
        C["Masukkan Username dan Password"]
        D{"Verifikasi"}
        E["Masuk Ke Dashboard"]
        F((" "))
        G["Notifikasi"]
  end
    A --> B
    B --> C
    C L_C_D_0@--> D
    E --> F
    D L_D_G_0@-- Tidak --> G
    G --> C
    D L_D_E_0@-- Ya --> E

    style A fill:#000000
    style D fill:#FFD600
    style F fill:#000000

    L_C_D_0@{ curve: linear } 
    L_D_G_0@{ curve: linear } 
    L_D_E_0@{ curve: linear }
```

---

## Gambar 3.4 Activity Diagram Pencatatan Obat Masuk (F-03)

```mermaid
---
config:
  layout: fixed
---
flowchart TB
 subgraph s1[" "]
        A((" "))
        B["Membuka Menu Obat Masuk"]
        C["Memilih Supplier dan Data Pesanan"]
        D["Memasukkan Obat dan Jumlah yang Diterima"]
        E["Memasukkan Nomor Batch, Tanggal Produksi, dan Tanggal Kedaluwarsa"]
        F{"Data Lengkap dan Valid?"}
        G["Menampilkan Pesan Kesalahan"]
        H["Menyimpan Transaksi Obat Masuk"]
        I["Menambah Stok Obat"]
        J["Memperbarui Status Stok Obat"]
        K((" "))
  end
    A --> B
    B --> C
    C --> D
    D --> E
    E L_E_F_0@--> F
    F L_F_G_0@-- Tidak --> G
    G --> D
    F L_F_H_0@-- Ya --> H
    H --> I
    I --> J
    J --> K

    style A fill:#000000
    style F fill:#FFD600
    style K fill:#000000

    L_E_F_0@{ curve: linear }
    L_F_G_0@{ curve: linear }
    L_F_H_0@{ curve: linear }
```

---

## Gambar 3.5 Activity Diagram Pencatatan Obat Keluar (F-03)

```mermaid
---
config:
  layout: fixed
---
flowchart TB
 subgraph s1[" "]
        A((" "))
        B["Membuka Menu Penjualan"]
        C["Memilih Obat dan Memasukkan Jumlah"]
        D["Memeriksa Ketersediaan Stok"]
        E{"Jumlah Kurang dari atau Sama dengan Stok?"}
        F["Menampilkan Pesan Stok Tidak Mencukupi"]
        G["Menyimpan Transaksi Obat Keluar"]
        H["Mengurangi Stok Obat"]
        I["Memperbarui Status Stok Obat"]
        J((" "))
  end
    A --> B
    B --> C
    C --> D
    D L_D_E_0@--> E
    E L_E_F_0@-- Tidak --> F
    F --> C
    E L_E_G_0@-- Ya --> G
    G --> H
    H --> I
    I --> J

    style A fill:#000000
    style E fill:#FFD600
    style J fill:#000000

    L_D_E_0@{ curve: linear }
    L_E_F_0@{ curve: linear }
    L_E_G_0@{ curve: linear }
```

---

## Gambar 3.6 Activity Diagram Perhitungan Prioritas Restock (SAW) (F-06/F-07) **(inti)**

> **Catatan render:** C1–C4 di sini masing-masing adalah rasio stok tersedia terhadap batas
> minimum, permintaan per bulan, sisa hari ke ED batch terjauh yang masih bersisa, dan HPP
> rata-rata bergerak (bukan stok mutlak maupun harga master, lihat `draft_isi_ta.md` 3.4.2).
> Hasil perhitungan **tidak disimpan** ke basis data. Langkah "Menyimpan Hasil Perhitungan" pada
> versi diagram sebelumnya sudah dihapus, karena tabel riwayatnya sendiri sudah dibuang dari
> skema (lihat Gambar 3.7). Sistem memakai ulang hasil dari cache aplikasi selama kartu stok,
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

## Gambar 3.7 Entity Relationship Diagram (ERD)

> **Catatan:** rak obat sudah dihapus (M1), kategori dikunci tanpa CRUD (3 golongan: Obat Bebas,
> Obat Keras, Alat Kesehatan), harga beli/jual pindah dari master obat ke transaksi dan kartu
> stok (M4, M5, M8, M12), dan `SAW_CALCULATIONS`/`SAW_CALCULATION_RESULTS` sudah dihapus dari
> skema sejak hasil SAW tidak lagi disimpan (lihat Gambar 3.6). `SAW_CRITERIA` berdiri sendiri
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
    UNITS ||--o{ MEDICINES : menyatakan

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
3.7) dan karena itu tidak muncul di sini.
Gunakan versi ini kalau pembimbing minta detail penuh; kalau tidak, cukup pakai Gambar 3.7 di atas.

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
    UNITS ||--o{ MEDICINES : menyatakan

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
    USERS ||--o{ MEDICINE_STOCKS : mencatat
    RECEIVE_ORDERS ||--o{ MEDICINE_STOCKS : menambah
    ORDERS ||--o{ MEDICINE_STOCKS : mengurangi
    MEDICINE_STOCK_OPNAMES ||--o{ MEDICINE_STOCKS : menyesuaikan
    MEDICINE_STOCKS ||--o{ MEDICINE_STOCKS : "lapisan asal"
```
