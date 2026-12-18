# Known Limitations - iPOS Web V2

Daftar batasan yang diketahui per 2026-12-17. Label mengikuti matriks cakupan: `BLOCKED`, `GAP`, `PARTIAL`, `EXTENSION`, `UNVERIFIED`.

## 1. Aturan bisnis BLOCKED (tidak dikarang)

- **Point program**: rasio earn/redeem default, expiry, pembulatan, perlakuan pajak, dan refund point. Kerangka `PointService` + setting tersedia; guard redeem teruji (`CreditLimitPointTest`: kurs belum diatur → BLOCKED, nilai > sisa tagihan ditolak, saldo kurang ditolak, redeem dengan kurs configured diterapkan sebagai pembayaran). Formula earn/redeem default dan perlakuan pajak/expiry/refund tetap BLOCKED.
- **Komisi default**: tanpa konfigurasi lengkap pada salesperson, `CommissionService` mengembalikan `null` dan nilai komisi tersimpan null/0 pada laporan. Formula config-driven teruji (`CommissionServiceTest`: basis excl/incl tax, rate, share_percent, shares multi-sales; config kosong/invalid → null). Formula default tanpa config tetap BLOCKED.
- **Coretax / e-Faktur XML**: spesifikasi format belum tersedia; tidak ada adapter.
- **Closing entry laba ditahan tahunan**: `processYearly` mencatat `BLOCKED_NO_APPROVED_MAPPING` dan tidak membuat jurnal penutup.
- **Approval stock opname & void/reversal dokumen transaksi**: tidak ada workflow approval. Reversal jurnal manual tersedia, tetapi void dokumen penjualan/pembelian posted belum ada.
- **Settlement credit memo lanjutan**: alokasi kredit ke invoice tersedia FIFO; refund sebagian/kompensasi lintas dokumen atau pencairan credit memo ke kas/bank belum dirancang.

## 2. Fitur ekstensi belum dibuat

- Assembly / BOM (tipe `ASM` baru ada di validasi master, belum ada proses produksi).
- Delivery Order / surat jalan.
- BG / Cek.
- Trade-in.
- Wilayah administrasi (provinsi/kota/kecamatan) dan manajemen sandi/kata kunci lanjutan.
- Laporan khusus customer credit ledger (tabel & alokasi sudah ada).
- Halaman daftar audit log global di UI (event penting sudah dicatat `AuditService`).
- Multi-lokasi rak/bin dalam gudang.
- Konsinyasi: di luar cakupan (EXTENSION).

## 3. Mapping akun & database dev

- Kode fail-loud: fitur DP pembelian, DP pelanggan, credit memo, redeem point, refund kas/bank membutuhkan mapping akun baru (`purchase_supplier_advance`, `sales_customer_advance`, `sales_customer_credit`, `sales_points_redeem`, `sales_refund_cash`, `sales_refund_bank`).
- Mapping dan akun baru sudah ada di `DatabaseSeeder` (akun 1151, 2131, 2132, 6113).
- Database dev yang sudah berjalan sebelum perubahan belum otomatis memiliki mapping baru; owner perlu menjalankan seeder idempotent atau menambah mapping via menu Accounting Mappings. Database dev tidak diubah oleh agent (read-only).

## 4. Backup & restore

- Restore via web sengaja dinonaktifkan (`BackupController::restore` menolak semua permintaan). Restore hanya prosedur manual ke database terpisah disposable (`ipos_web_v2_restore_test`).
- Dump SQL penuh dihasilkan via PHP (`BackupService`), bukan `mysqldump`; untuk database besar dump dibangun di memori dan bisa berat. Belum ada streaming/chunk ke file.
- Restore end-to-end ke DB terpisah belum diuji otomatis.
- File dump memuat data sensitif (users/password hash, dsb): simpan aman, jangan commit.

## 5. Frontend / UI

- Tidak ada test E2E browser; verifikasi frontend hanya `tsc --noEmit`, build produksi, dan render HTTP Inertia pada feature test. Verifikasi visual/responsif nyata (360/390/768/1366/1440px) serta console/network browser **belum** dilakukan.
- Seluruh halaman sudah dirombak ke design system `Components/ui.tsx` (lihat `testing-results.md` bagian UI/UX final pass). Tidak ada mojibake pada file sumber; karakter non-ASCII adalah simbol UTF-8 valid (artifact tampilan konsol PowerShell).
- `Master/Items.tsx` kini menyediakan tambah, edit (PUT), nonaktifkan, barcode, dan detail. Update relasi (`conversions/prices/discountTiers`) hanya dilakukan bila flag manage dikirim; tanpa flag relasi lama dipertahankan (diuji `MasterInventoryImportTest`).
- `Reports/Accounting.tsx` menampilkan ringkasan buku besar per akun (sesuai props yang ada); daftar entri jurnal per akun tidak ditampilkan di UI. Export CSV tersedia untuk neraca saldo, buku besar, mutasi stok, penjualan per pelanggan/item, dan aging AR/AP sesuai tipe di `ReportController@export`.
- `ProcessData/Periods.tsx` memakai `useConfirm`, menampilkan riwayat periode/run, dan tombol Proses Bulanan/Tahunan/Proses Ulang hanya tampil bila user punya `accounting.update` (Preview tetap untuk `accounting.view`); backend tetap mewajibkan izin dan periode closed eksis.
- Validasi client-side beberapa form mengandalkan validasi server (error dikembalikan via session); tombol submit sudah loading/disabled untuk mencegah double-click.
- POS memakai `fetch POST /sales/pos/quote` dengan token dari `<meta name="csrf-token">` (tanpa axios); quote di-debounce 250ms + `AbortController`. Input uang dianggap uang diterima: kelebihan menjadi kembalian, kekurangan dicatat sebagai piutang (applied = min(input, grand_total)). Pilihan bank hanya tampil bila ada bank aktif (`banks` di DB dev saat ini 0; input referensi tetap tersedia).
- Role `kasir` di seeder masih memiliki `sales.view` dan `sales.create` sehingga halaman backoffice penjualan (invoice/retur) tetap dapat diakses; batasi permission role lewat Settings bila kasir harus strictly POS-only.
- POS memakai tanggal transaksi dari `new Date().toISOString().slice(0, 10)` (UTC), sama seperti halaman transaksi lain; di zona WIB (UTC+7) transaksi antara pukul 00:00-07:00 lokal bisa memakai tanggal kemarin. Daftar pajak di POS hanya difilter `is_active`, belum difilter per `effective_from/effective_to`; validasi tarif final dilakukan `Tax::rateFor()` saat quote/posting. `posQuote` tidak mengecek ketersediaan stok (baru dicek saat `store`), dan saat quote sedang dihitung ulang tampilan ringkasan bisa sesaat memakai angka quote sebelumnya.
- File build JS >500 kB (`app-h_VhdBMd.js` 666.39 kB) memicu peringatan Vite; bukan error, belum ada code splitting.

## 6. Teknis / operasional

- `Master/Items.tsx` (sudah ada edit) — lihat bagian Frontend/UI di atas untuk aturan flag relasi.
- Permission UI: tombol Proses Bulanan/Tahunan/Proses Ulang di `ProcessData/Periods.tsx` kini hanya tampil bila user memiliki `accounting.update` (verifikasi tsc + build; belum diuji browser). Halaman transaksi lain masih mengandalkan penolakan 403 backend dengan pola existing.
- `composer dump-autoload` hang/timeout di environment ini; class PSR-4 tetap resolve tanpa classmap (diverifikasi route:list). Jangan andalkan perintah ini.
- Uji concurrency nyata (request paralel) belum dilakukan; mekanisme lock + idempotency sudah diterapkan di kode.
- `DocumentNumberService` belum memiliki retry khusus bila dua transaksi membuat nomor bersamaan di luar lock; pemakaian normal dalam transaksi sudah berurutan.
- Import Excel memakai pembacaan sheet pertama sederhana; belum ada pemetaan kolom fleksibel atau import master selain item.
- Report export dibangun di memori (array rows) lalu streamDownload; untuk data sangat besar perlu optimasi query/chunk.
- Pembayaran piutang (auto FIFO) kini ditolak bila melebihi total outstanding pelanggan; alokasi eksplisit wajib totalnya sama dengan nominal pembayaran. Konsep uang muka pelanggan dari kelebihan pembayaran piutang belum ada (gunakan DP order). Guard, credit limit, aging boundary, opening balance laporan, retur kumulatif, komisi config & redeem point sudah teruji otomatis (`CreditLimitPointTest`, `ReportEdgeTest`, `CommissionServiceTest`, `SalesPaymentAllocationTest`, `SalesTest`).
- PDF (receipt/quotation/barcode) dibuat via DomPDF; tampilan visual belum diuji browser.

## 7. Status test

- 117 test otomatis lulus, 656 assertions (2026-12-17; lihat `testing-strategy.md` dan `testing-results.md`); cakupan belum mencakup E2E browser, concurrency paralel, restore end-to-end, dan fitur BLOCKED/extension.
- Test harus dijalankan sequential (satu proses): beberapa proses PHPUnit paralel berebut `migrate:fresh` di DB test bersama dan memunculkan error palsu `Table 'users' already exists` / `migrations doesn't exist`.
- Database test terisolasi (`ipos_web_v2_test` via guard `tests/TestCase.php`); DB dev tidak boleh diubah.
