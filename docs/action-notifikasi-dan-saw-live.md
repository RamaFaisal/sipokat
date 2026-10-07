# Action List Notifikasi Berbasis Aksi & SAW Perhitungan Langsung

> Daftar kerja yang bisa dicentang. Alasan dan analisis lengkap ada di
> [rencana-notifikasi-dan-saw-live.md](rencana-notifikasi-dan-saw-live.md).
> Disusun 2026-09-27.

## Keputusan yang mendasari

| Keputusan | Dasar |
|---|---|
| **Riwayat snapshot SAW dihapus** (menu + penumpukan) | Keputusan peneliti; bukti angka Bab IV sudah aman di berkas `storage/app/exports/verifikasi-manual-saw-2026-09-23.xlsx` |
| **Tabel `saw_calculations` / `saw_calculation_results` dihapus** | Keputusan peneliti 2026-09-27: skema bersih, tanpa tabel yang hanya menampung hasil turunan. Opsi menyimpannya sebagai cache (~35 KB konstan) ditawarkan dan ditolak |
| **SAW dihitung setiap halaman/dashboard dibuka**, tanpa tabel cache di database | Konsekuensi yang diterima semula: ~550 ms per tampilan. **Diperbarui 2026-09-28**: dibungkus `calculateCached()`, cache aplikasi (bukan tabel) berumur sampai `medicines`/`saw_criteria`/kartu stok berubah, jadi ongkos itu tidak lagi ditanggung tiap tampilan |
| Tabel Filament memakai `Table::records()` (data di memori) | Filament 4 mendukung tabel berbasis array; aksi massal "Buat PO" (K11) tetap jalan dengan kunci baris `__key` |
| **Notifikasi dipicu perubahan keadaan**, bukan tiap aksi | Diukur: transisi stok 0,18×/hari vs 14,3 penjualan/hari 80× lebih sedikit kebisingan, tanpa kehilangan satu pun kejadian penting |

---

## Tahap N Notifikasi

### N1. Transisi stok (dipicu aksi, saat simpan)
- [ ] `StockCardService::updateMedicineStockStatus()` baca status lama sebelum menimpa
- [ ] Kirim notifikasi hanya bila **turun derajat**: `available` → `almost_empty` → `empty`
- [ ] Pesan menyebut nama obat + angka: *"NIFEDIPINE 10MG DEXA tersisa 157, di bawah batas minimum 200"*
- [ ] Bila satu dokumen (mis. opname) menurunkan **> 3 obat**, gabungkan jadi satu pesan
- [ ] Pemulihan (`empty` → `available`) **tidak** diberi notifikasi
- **Uji**: jual sampai habis → notifikasi muncul **saat simpan**, bukan besok pagi. Dokumen di-rollback → notifikasi ikut batal

### N2. Perbaiki celah kedaluwarsa & PO menua (dipicu waktu)
- [ ] `CheckStockAndExpiryCommand` filter sekarang `whereBetween('expired_date', [hari_ini, +90])` membuat batch yang **sudah** lewat ED terlewat dari peringatan. Pisahkan jadi peringatan tersendiri: *"N batch kedaluwarsa belum ditangani musnahkan/retur lewat opname"*
- [ ] Tambah pemeriksaan **PO terbuka > 14 hari** belum diterima → *"tagih PBF"*
- **Uji**: buat data batch yang ED-nya kemarin dengan sisa > 0 → muncul di peringatan

### N3. Deduplikasi & pengingat berkala
- [ ] Jangan kirim ulang notifikasi yang isinya sama persis bila kondisinya **belum berubah**
- [ ] Kirim ulang hanya sebagai pengingat setelah lewat N hari sejak pemberitahuan terakhir
- **Uji**: jalankan command 2× berturut-turut → jumlah notifikasi **tidak** bertambah

### N4. Penjaga kegagalan cron
- [ ] `CheckStockAndExpiryCommand` dibungkus `try/catch`; kegagalan dikirim sebagai notifikasi ke admin (bukan hanya `report()` ke log yang tidak dibaca siapa pun)
- **Uji**: paksa gagal → notifikasi kegagalan terkirim

---

## Tahap D Sinkronisasi dokumen (bagian notifikasi)

- [ ] `CLAUDE.md` §2 F-04 diperbarui setelah Tahap N selesai
- [ ] `docs/rencana-sidang-2026-10.md` catat perubahan ini di kondisi awal

---

## Cron sesudah perubahan

| Jadwal | Perintah | Nasib |
|---|---|---|
| 06:00 | `sipokat:recalculate-saw` | **Dihapus** SAW dihitung saat dibuka |
| 08:00 | `sipokat:check-stock-and-expiry` | **Tetap** hanya untuk kejadian berbasis waktu (N2, N3) + penjaga (N4) |

Cron 08:00 tidak bisa ikut dihapus: masuknya batch ke zona ED, kedaluwarsanya batch, dan menuanya PO
terjadi karena **kalender bergerak**, bukan karena ada dokumen disimpan. `* * * * * php artisan
schedule:run` di server **tetap wajib**.

---

## Urutan pengerjaan

`N1 → N2 → N3 → N4 → D`

Tiap tahap meninggalkan suite tes hijau sebelum lanjut.

---

## Dampak ke naskah (perombakan Bab 1–5 oleh peneliti)

| Bagian | Yang berubah |
|---|---|
| Bab I 1.4 | Hapus pernyataan perhitungan terjadwal; SAW dihitung saat diakses |
| Bab III F-04 | Notifikasi bukan lagi semata pemindaian harian ada yang dipicu perubahan keadaan |
| Bab III F-06/F-07 | Hilangkan "riwayat snapshot" → "perhitungan langsung atas kondisi terkini" |
| Bab IV | Tabel hasil SAW bersumber dari berkas beku Excel, bukan menu Riwayat |
