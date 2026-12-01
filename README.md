# PT Dinaco Grasia — Sistem ERP Manufaktur Barang Konsumen

Sistem ERP web lengkap untuk **PT Dinaco Grasia** (Semarang), perusahaan manufaktur *personal care* & *home care* (sabun batang, *body care*, *perfume*, *baby care*, *air freshener*, *toilet ball*) dengan merek sendiri (**Paquito**, **Azano**, **Shunton**) serta layanan **OEM / Toll Manufacturing** untuk retailer nasional (*Indomaret*, *Super Indo*, dll.).

Seluruh antarmuka berbahasa Indonesia dengan konsep desain **Modern, Minimal, Girly, Glassy** (nuansa *pastel skincare luxury dashboard*, dukungan *light mode* cream-rose dan *dark mode* plum-navy glassy).

---

## Ringkasan 12 Modul Terintegrasi

1. **Dashboard Eksekutif Glassy**: 4 KPI *count-up* (Penjualan Bulan Ini, WO Aktif, Nilai Stok, Piutang Jatuh Tempo), grafik tren penjualan 6 bulan, donut penjualan per merek, Top 5 produk, status produksi hari ini, peringatan stok minimum, batch mendekati kedaluwarsa (FEFO), dan log aktivitas.
2. **Master Data** *(Config-Driven CRUD)*: Produk (SKU, merek, kategori, aroma, ukuran, penanda OEM), Bahan Baku & Kemasan, Supplier, Pelanggan / Retailer / Mitra OEM, Gudang, dan Satuan.
3. **Formula / BOM**: Resep per produk (takaran bahan & kemasan, *yield* per batch, versi formula `v1.0`/`v1.1`, dan kalkulasi **HPP/unit otomatis** secara *real-time*).
4. **Pembelian**: Permintaan Pembelian (PR), Purchase Order (PO), Penerimaan Barang (**GRN**), dan Hutang Supplier (AP).
5. **Inventori & FEFO**: Stok bahan baku, kemasan, dan barang jadi multi-gudang; pelacakan batch/lot + tanggal kedaluwarsa (**FEFO — First Expired, First Out**); mutasi antar gudang; stock opname; dan Kartu Stok.
6. **Produksi & OEM**: Rencana produksi bulanan, Work Order berbasis BOM, konsumsi bahan otomatis, hasil baik & *reject/waste*, penanda khusus **Order OEM** beserta spesifikasi klien, serta tombol transisi status **1-klik** (`Draft → Berjalan → QC → Selesai`).
7. **Quality Control (QC)**: Checklist inspeksi per batch (Aroma, Tekstur, Berat Netto, Kemasan & Label) dengan status **Lolos / Tahan / Ditolak**.
8. **Penjualan Multi-Channel**: Penawaran (konversi 1-klik ke SO), Sales Order (*Modern Trade*, *Distributor*, *Online Tokopedia/Shopee*, *OEM*), Surat Jalan (potong stok otomatis FEFO), **Invoice 1-klik** (PPN 11% otomatis + Cetak PDF), Piutang (AR), dan Retur Penjualan.
9. **Keuangan Ringan**: Kas & Bank, penerimaan & pembayaran, Jurnal Umum otomatis lintas modul, dan Laporan Laba Rugi Dasar.
10. **HR Ringan**: Direktori karyawan per departemen dan absensi harian.
11. **Laporan Bisnis**: Penjualan & PPN, Stok & FEFO, Produksi & Yield, Analisis HPP, serta Piutang/Hutang dengan filter tanggal dan ekspor **PDF** & **Excel (.xlsx)**.
12. **Pengaturan**: Manajemen pengguna & 6 role, profil perusahaan & tarif PPN, penomoran dokumen otomatis (`PO-`, `SO-`, `DO-`, `INV-`, `WO-`, `BATCH-`), dan Log Aktivitas.

---

## Arsitektur Teknis

- **Framework**: Laravel 12 (PHP 8.2+), Blade + Tailwind CSS v4 + Alpine.js, Vite
- **Visualisasi & Ikon**: ApexCharts, Lucide Icons, Google Fonts *Plus Jakarta Sans*
- **Ekspor**: `barryvdh/laravel-dompdf` (PDF) & [`SimpleXlsxWriter`](app/Support/SimpleXlsxWriter.php) (Excel `.xlsx` pure-PHP, tanpa ketergantungan `ext-zip`/`ext-gd`)
- **Database**: SQLite (default demo siap pakai di `database/database.sqlite`), siap pindah ke MySQL cukup melalui `.env`
- **Pola Arsitektur**:
  - **Config-Driven CRUD**: Semua definisi resource standar terpusat di [`config/erp_resources.php`](config/erp_resources.php), dilayani oleh satu [`CrudController`](app/Http/Controllers/CrudController.php), [`CrudFormRequest`](app/Http/Requests/CrudFormRequest.php), serta view [`crud/index.blade.php`](resources/views/crud/index.blade.php) dan [`crud/form.blade.php`](resources/views/crud/form.blade.php). Menambah modul CRUD baru cukup menambah 1 entri array pada file konfigurasi.
  - **Service Layer**: Seluruh logika bisnis dan otomatisasi antar-modul berada di `app/Services/` (`PurchasingService`, `ProductionService`, `InventoryService`, `SalesService`, `BomService`, `FinanceService`, `AutomationService`, `DashboardService`, `ReportService`).
  - **Form Request Validation**: Validasi input dipisahkan pada `app/Http/Requests/`.

---

## Langkah Instalasi & Menjalankan Demo

> **Catatan PHP (Windows / Laragon):** Laravel 12 membutuhkan PHP 8.2+. Jika PATH default Anda masih PHP 8.1, arahkan ke PHP 8.3 (mis. `C:\laragon\bin\php\php-8.3.33`).

```powershell
# 1. Masuk ke folder proyek
cd C:\WORK\dinaco-grasia-erp

# (Opsional Windows Laragon — aktifkan PHP 8.3 pada sesi terminal ini)
$env:PATH = "C:\laragon\bin\php\php-8.3.33;$env:PATH"

# 2. Instal dependensi PHP & Frontend
composer install
npm install

# 3. Migrasi database & isi data demo 6 bulan (DemoSeeder)
php artisan migrate:fresh --seed

# 4. Build aset Tailwind CSS & JavaScript
npm run build

# 5. Jalankan server lokal
php artisan serve
```

Buka browser di **http://127.0.0.1:8000**

### Pindah ke MySQL (Produksi)
Ubah konfigurasi database pada file `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dinaco_grasia_erp
DB_USERNAME=root
DB_PASSWORD=
```
Lalu jalankan `php artisan migrate --seed`.

---

## Akun Demo Per Role

Semua akun demo ditampilkan langsung di halaman login dan dapat diklik untuk mengisi kredensial secara otomatis (**Kata sandi seluruh akun: `dinaco123`**):

| Role | Nama | Email | Fokus Demo |
|---|---|---|---|
| **Admin** | Ratna Dewi | `admin@dinacograsia.co.id` | Akses penuh seluruh 12 modul & pengaturan |
| **Manager** | Hendra Wijaya | `manager@dinacograsia.co.id` | Dashboard eksekutif, approval & laporan |
| **Produksi** | Siti Nurhaliza | `produksi@dinacograsia.co.id` | Formula BOM, Work Order OEM & Quality Control |
| **Gudang** | Bagus Pratama | `gudang@dinacograsia.co.id` | Penerimaan GRN, Batch FEFO, Mutasi & Opname |
| **Sales** | Clarissa Putri | `sales@dinacograsia.co.id` | Penawaran, Sales Order, Surat Jalan & Mitra OEM |
| **Finance** | Nadia Kusuma | `finance@dinacograsia.co.id` | Invoice PPN 11%, Piutang, Hutang, Kas & Laba Rugi |

---

## Skenario Demo 10 Menit ke Klien (Urutan Klik Disarankan)

### Menit 0–2: Login & Dashboard Eksekutif Glassy
1. Buka `http://127.0.0.1:8000` — tunjukkan halaman login dengan pilihan akun demo per role. Klik kartu **Admin (Ratna Dewi)** lalu klik **Masuk ke Dashboard**.
2. Soroti tampilan *glassmorphism* pastel, angka KPI yang beranimasi *count-up*, **Grafik Tren Penjualan 6 Bulan**, **Donut per Merek (Paquito, Azano, Shunton, Home Care, OEM)**, dan **Top 5 Produk**.
3. Klik ikon **Lonceng Notifikasi** di kanan atas untuk menunjukkan peringatan otomatis: stok bahan di bawah minimum, batch hampir kedaluwarsa (FEFO), dan invoice jatuh tempo.
4. Uji **Toggle Dark Mode** (plum-navy glassy) dan tekan **`Ctrl + K`** untuk mendemokan pencarian global cepat (ketik `Paquito` atau `Indomaret`).

### Menit 2–4: Master Data & Formula BOM (HPP Otomatis)
5. Buka **Master Data → Produk**, tunjukkan filter per Merek (`Paquito`, `OEM`), SKU, harga jual, dan penanda OEM.
6. Buka **Formula / BOM**, klik detail **`Paquito Bar Soap Wild Violet 120gr` (`v1.1`)** lalu klik **Ubah Resep** — ubah angka takaran *Fragrance Oil* untuk menunjukkan **kalkulasi HPP per unit secara langsung (live)** sebelum disimpan.

### Menit 4–6: Alur Pembelian → Otomatisasi GRN (Stok + Hutang)
7. Buka **Pembelian → PO & Penerimaan**. Temukan PO berstatus **Dikirim** (mis. dari *PT Givaudan Fragrance Indonesia*).
8. Klik **Terima (GRN)**, tinjau nomor batch & tanggal kedaluwarsa, lalu klik **Konfirmasi GRN & Tambah Stok**.
9. Tunjukkan hasilnya di **Pembelian → Hutang Supplier** (hutang baru otomatis terbentuk) dan **Inventori → Stok & Batch FEFO** (batch bahan baku baru langsung masuk).

### Menit 6–8: Alur Produksi OEM → Quality Control → Selesai Potong BOM
10. Buka **Formula & Produksi → Work Order & OEM**. Filter **Khusus Order OEM** untuk menyoroti pesanan *Indomaret Private Label* & *Super Indo 365* lengkap dengan spesifikasi klien.
11. Klik **Detail** pada salah satu Work Order berstatus **QC** (atau **Berjalan**), tunjukkan *stepper* visual `Draft → Berjalan → QC → Selesai` dan daftar kebutuhan bahan baku dari BOM.
12. Buka **Quality Control**, klik **Periksa** pada batch menunggu — centang 4 parameter (Aroma, Tekstur, Berat Netto, Kemasan) dan tetapkan **Lolos**.
13. Kembali ke Work Order lalu klik **Selesaikan & Potong Bahan BOM**. Tunjukkan di **Inventori → Kartu Stok** bahwa bahan baku otomatis berkurang (`OUT_PRODUCTION`) dan barang jadi bertambah sebagai batch baru (`IN_PRODUCTION`).

### Menit 8–10: Alur Penjualan FEFO → Invoice 1-Klik PPN 11% PDF → Laporan & Laba Rugi
14. Buka **Penjualan → Sales Order**, klik **Kirim & Potong FEFO** pada SO berstatus **Dikonfirmasi**.
15. Di halaman **Penjualan → Surat Jalan**, tunjukkan label **Alokasi Batch FEFO** (batch dengan *expired date* paling dekat otomatis keluar lebih dulu), lalu klik tombol **Buat Invoice (1-Klik)**.
16. Pada halaman detail Invoice, tunjukkan perhitungan **PPN 11% otomatis**, lalu klik **Cetak PDF Resmi** untuk menampilkan faktur A4 berlogo PT Dinaco Grasia.
17. Akhiri demo di **Keuangan → Jurnal & Laba Rugi** (perlihatkan Laba Kotor & Laba Bersih otomatis dari transaksi) serta **Laporan → Laporan Bisnis** dengan klik **Ekspor PDF** dan **Ekspor Excel (.xlsx)**.
