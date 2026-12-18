# Architecture - iPOS Web V2

## Stack

- Backend: Laravel 12.77, PHP 8.2.12, MySQL 5.7.33 (XAMPP/Laragon lama tidak disentuh).
- Frontend: Inertia.js v3 + React 19 + TypeScript + Tailwind CSS 4 + Vite 7.
- Package utama: `spatie/laravel-permission` v6, `maatwebsite/excel` 3.1, `barryvdh/laravel-dompdf` 3.1, `lucide-react`.
- Database: dev `ipos_web_v2_dev` (READ-ONLY untuk agent); test `ipos_web_v2_test` (disposable, terisolasi).

## Struktur aplikasi

```
app/
  Http/Controllers/
    Auth, Dashboard
    Master/         Brand, Category, Unit, Warehouse, Bank, Supplier, Customer, Salesperson, Item, PointSetting
    Purchases/      PurchaseOrderController, PurchaseController, SupplierPaymentController, PurchaseReturnController
    Sales/          SalesOrderController, SalesOrderPaymentController, SalesInvoiceController, SalesPaymentController, SalesReturnController
    Inventory/      StockController
    Accounting/     AccountController (COA, mapping, journals, cash, openings)
    ProcessData/    PeriodController
    Reports/        ReportController
    Settings/       SettingsController, ImportController, BackupController
  Models/           Eloquent models untuk seluruh domain
  Services/
    AccountingIntegrationService  jurnal otomatis seluruh transaksi
    JournalService                posting/reversal jurnal + period closed guard + idempotency
    StockService                  FIFO layer, movement, serial, opts snapshot, idempotency lock
    PurchaseService               DP allocation, supplier payment, rebuild allocation
    SalesPaymentService           pembayaran penjualan + alokasi invoice
    DpAllocationService           alokasi DP pelanggan FIFO + sync settlement
    CommissionService             komisi config-driven (default BLOCKED/null)
    PointService                  earn/redeem/reverse point (kurs BLOCKED)
    ReportService                 trial balance, GL, IS, BS, aging, ledger, per-customer
    BackupService                 full SQL dump (schema + data)
    Money, TaxService, AuditService, DocumentNumberService
resources/js/Pages/   halaman Inertia per modul (mirror menu iPos 4)
routes/web.php        seluruh route (126 route, auth + permission policy)
docs/                 dokumentasi audit, aturan, cakupan, testing, batasan
```

## Pola posting transaksi

1. Controller memvalidasi input dan permission (`$this->authorize`).
2. `DB::transaction`:
   - Lock row kunci (`Customer`, `Supplier`, `PurchaseOrder`, `SalesInvoice`, item) dengan `lockForUpdate`.
   - Cek idempotency ulang di dalam lock (bukan hanya sebelum lock), lalu buat dokumen header.
   - Baris dokumen dibuat lebih dulu agar id baris tersedia untuk idempotency key stock movement.
   - `StockService` membuat movement + FIFO layer (key per baris) dengan opsi snapshot.
   - Total dihitung ulang dengan bcmath.
   - `AccountingIntegrationService` memposting jurnal otomatis sesuai mapping.
   - Settlement/allocations dihitung ulang deterministik (FIFO) dan sync jurnal memakai delta efektif.
3. Dokumen posted tidak pernah diedit diam-diam; koreksi lewat dokumen retur/cancel/reversal jurnal.
4. Dokumen turunan wajib membawa ID baris dokumen asal: pembelian dari PO (`purchase_order_item_id`), penjualan dari SO (`sales_order_item_id`), retur pembelian (`purchase_item_id`), retur penjualan (`sales_invoice_item_id`). Bila header tidak dikirim, backend menurunkan header dari baris dan menolak baris tanpa ID asal saat dokumen asal dipilih.

## Mesin akuntansi (accrual)

- Pembelian posted: Dr Inventory + Dr PPN Masukan, Cr AP.
- Pembayaran supplier / DP supplier: Dr Uang Muka Pembelian, Cr Kas/Bank.
- Settlement pembelian: Dr AP, Cr Uang Muka Pembelian (delta efektif), idempotent per PO/invoice.
- Retur pembelian: Dr AP, Cr Inventory + Cr PPN Masukan (proporsional).
- Penjualan posted: Dr AR, Cr Revenue + Cr PPN Keluaran; Dr HPP, Cr Inventory.
- Pembayaran invoice / DP settlement / credit memo settlement: Dr Kas/Bank atau Uang Muka Pelanggan atau Kredit Pelanggan, Cr AR.
- DP pelanggan diterima: Dr Kas/Bank, Cr Uang Muka Pelanggan.
- Retur penjualan: Dr Revenue + Dr PPN Keluaran, Cr Kredit Pelanggan/Kas/Bank; Dr Inventory, Cr HPP (restorasi cost layer).
- Stock adjustment/opname: akun penyesuaian sesuai mapping `stock_adjustment_*`.
- Mapping wajib tersedia; jika tidak ada -> fail-loud `ValidationException` (bukan jurnal diam-diam tanpa akun).

## Laporan & periode

- `ReportService` menghitung opening balance dari `OpeningBalance` + mutasi jurnal posted sebelum periode; semua total bcmath.
- Aging AR/AP: hari overdue = `asOf - due_date` (due_date atau transaction_date), bucket current/1-30/31-60/61-90/>90. AP mengurangi `PurchaseReturn` posted.
- `PeriodController` membuat snapshot bulanan/tahunan berurutan; periode closed memblokir posting; rerun idempotent hanya jika run success dan periode closed.
- Closing laba ditahan tahunan `BLOCKED_NO_APPROVED_MAPPING` (tidak dijurnal).

## Backup & Restore

- `GET /settings/backup/download` menghasilkan dump SQL penuh (semua tabel base: `DROP TABLE IF EXISTS`, `SHOW CREATE TABLE`, `INSERT` batch 200, `SET FOREIGN_KEY_CHECKS=0/1`) via `BackupService::dumpSql()`.
- Restore via web sengaja dinonaktifkan permanen (`BackupController::restore` selalu menolak dengan pesan prosedur).
- Prosedur restore aman (manual, hanya database terpisah disposable):
  1. Unduh file backup SQL dari aplikasi.
  2. Buat database baru terpisah, misal `ipos_web_v2_restore_test` (jangan pakai DB aktif/dev/produksi).
  3. Jalankan `mysql -u root -p ipos_web_v2_restore_test < ipos-full-backup-*.sql`.
  4. Verifikasi jumlah tabel/baris, buka aplikasi dengan `.env` sementara yang menunjuk DB restore (hanya untuk verifikasi).
  5. Cutover hanya melalui prosedur manual owner; aplikasi tidak menyediakan restore otomatis.
- Restore belum diuji end-to-end ke DB terpisah pada audit ini; dump SQL terverifikasi lewat test (berisi `CREATE TABLE` + `INSERT` + FOREIGN_KEY_CHECKS).

## Keamanan & lingkungan

- `tests/TestCase.php` guard: hanya boleh jalan bila `app()->environment() === 'testing'`, nama DB berawalan `ipos_web_v2_`, dan berakhiran `_test`; selain itu test gagal.
- Agent tidak menjalankan migrate:fresh/refresh/db:wipe/DROP/truncate pada DB dev; DB dev read-only.
- Permission Spatie per aksi; route `settings.manage`, `reports.export` (permission ada), `settings.backup` (khusus superadmin).
- Upload logo/background divalidasi image mimes jpg/jpeg/png/webp dan ukuran max.
- File `.env` tidak boleh berisi kredensial yang dibagikan; jangan commit secret.

## Catatan operasional

- `composer dump-autoload` timeout/hang di environment ini; class PSR-4 baru tetap resolve (diverifikasi `php artisan route:list`). Hindari perintah tersebut bila tidak perlu.
- Karakter non-ASCII di frontend (simbol panah, bullet, checkmark, em dash) adalah UTF-8 valid; tidak ada mojibake pada file sumber. Tampilan rusak di konsol Windows hanya artefak decoding code page PowerShell.
- Beberapa halaman React belum memiliki test browser/E2E; verifikasi frontend dilakukan via `npx tsc --noEmit` dan render HTTP Inertia.
