# Testing Results - iPOS Web V2

Tanggal eksekusi terakhir: 2026-12-17. Dokumen ini mencatat hasil nyata yang dijalankan; rencana dan hal yang belum dijalankan dibedakan jelas.

## Environment

| Komponen | Nilai |
|---|---|
| OS/Shell | Windows (win32), PowerShell 5.1 |
| PHP | 8.2.12 (`D:\xampp\php\php.exe`) |
| Laravel | 12.77 |
| Database server | MySQL 5.7.33 (diverifikasi via `artisan tinker`: driver `mysql`, `VERSION=5.7.33`; DB dev `ipos_web_v2_dev`) |
| DB test | `ipos_web_v2_test` (konfigurasi `phpunit.xml`; guard `tests/TestCase.php` mewajibkan environment `testing`, prefix `ipos_web_v2_`, suffix `_test`) |
| DB dev | `ipos_web_v2_dev` (READ-ONLY, tidak diubah selama audit) |
| Node / npm | v25.1.0 / 11.6.2 |
| Frontend | Inertia v3.11, React 19, TypeScript 7.0.2, Tailwind CSS 4, Vite 7.3.8 |
| Catatan client | `mysql.exe` XAMPP adalah MariaDB 10.4.32; server database tetap MySQL 5.7.33 |

## Hasil terbaru (2026-12-17)

| Perintah | Hasil | Bukti/catatan |
|---|---|---|
| `& 'D:\xampp\php\php.exe' vendor\bin\phpunit` (full, sequential) | **117 passed (656 assertions)**, 0 failed, 0 skipped; 05:58 | Dijalankan setelah hardening Phase 1/2 + fix slot salesperson/satuan per baris + tahap test coverage (credit limit, point redeem, komisi, aging boundary, opening balance, retur kumulatif, guard pembayaran). Semua di MySQL `ipos_web_v2_test`; guard `tests/TestCase.php` aktif. |
| `SalespersonSlotTest` (baru) | 5 passed (16 assertions); 33.8s | Map keyed slot invoice (slot 2 & 4 dipertahankan), list fallback (1,2), key di luar 1-4 ditolak (invoice & order), keyed slot order dipertahankan. |
| `InventoryTest` | 7 passed (20 assertions); 39.9s | Tambah `test_stock_in_and_out_http_use_line_unit_conversion`: stock-in 2 DUS (factor 12) → qty_base 24; stock-out 1 DUS → qty_base 12; saldo akhir 12. |
| `AccessControlTest` | 9 passed | Superadmin create/promote/demote/proteksi terakhir; izin `settings.users`; backup download/restore per izin. |
| `DashboardAccessTest` | 5 passed (55 assertions) | Redirect kasir, penyembunyian data keuangan/low-stock tanpa izin, 403 tanpa izin. |
| `SalesPaymentAllocationTest` | 9 passed (62 assertions) | Auto-alokasi FIFO hanya customer sama; tolak lintas customer & campuran; izin `sales.create`; **baru**: tolak auto payment > total outstanding & tanpa invoice, alokasi eksplisit wajib total == amount, tolak alokasi > outstanding (tanpa efek samping). |
| `CreditLimitPointTest` (baru) | 7 passed (48 assertions) | Credit limit tolak > limit tanpa efek samping, hitung outstanding posted, invoice lunas tidak konsumsi limit; redeem saat kurs belum diatur → BLOCKED, redeem > sisa tagihan ditolak, saldo point kurang ditolak, redeem configured (500/point) kurangi saldo & outstanding + catat transaksi. |
| `CommissionServiceTest` (baru) | 5 passed (17 assertions) | Config kosong/tidak lengkap/invalid → null; basis excl/incl tax; share_percent; shares multi-sales; share invalid → null. |
| `ReportEdgeTest` (baru) | 2 passed (38 assertions) | Boundary bucket aging AR (current, 1-30, 31-60, 61-90, >90; draft & lunas diabaikan); trial balance & balance sheet memasukkan opening balance dan tetap seimbang; income statement tidak memasukkan opening. |
| `SalesTest` | 15 passed (101 assertions) | Termasuk **baru**: retur kumulatif 2 + 2 (ditolak) + 1 = 3.0000, stok kembali 20, total retur 30000 tepat (tanpa selisih pembulatan). |
| `SalesPosPermissionTest` | 2 passed | `sales.pos` saja bisa POS tapi tidak backoffice; `sales.create` saja tidak bisa POS. |
| `SalesReturnSerialTest` / `PurchaseReturnSerialTest` | 4 / 3 passed | Serial retur valid, duplikat/jumlah/sumber asing ditolak tanpa efek samping, retur serial dua kali ditolak, retur standalone item serial ditolak. |
| `AccountingHardeningTest` | 7 passed | Akun direferensikan tak bisa dinonaktifkan/hapus; mapping butuh `accounting.update`; transfer akun sama ditolak; opening nol/duplikat ditolak; `GET periods` tanpa efek samping; urutan bulanan ketat; reprocess butuh periode closed. |
| `MasterInventoryImportTest` | 9 passed | Validasi customer & customer group update/deactivate; update item preserve/clear relasi via flag; validasi serial stok/opname/transfer; import preview error kolom/duplikat, header wajib, perform skip duplikat, XLSX valid terbaca. |
| `PeriodTest` | 3 passed | Bulanan berurutan, idempotent, tahunan wajib 12 bulan closed. |
| `npx tsc --noEmit` | 0 error | Setelah perubahan `Invoices.tsx`, `Orders.tsx`, `StockDoc.tsx`, wrapper Inventory, dan gating izin `Pages/ProcessData/Periods.tsx`. |
| `npm run build` | Sukses; 2926 modules, 10.49s | `public/build/assets/app-h_VhdBMd.js` 666.39 kB (gzip 175.34 kB), `app-CsCl_Qpo.css` 82.08 kB (gzip 15.41 kB), `manifest.json` 0.39 kB. Warning chunk >500 kB (pre-existing, bukan error). Build terbaru termasuk gating izin tombol Proses di `Periods.tsx`. |
| `php artisan route:list --except-vendor` | 129 route (134 total termasuk route vendor) | Tidak ada error resolusi controller; termasuk `DELETE accounting/accounts/{account}`. |
| Audit URL frontend | 92 literal URL cocok semua dengan route | Scan `Pages/**`, `Components/**`, `Layouts/**` (href/form action/post/put/delete/router/axios, kutip maupun template literal) vs `route:list`. Tidak ada endpoint/link mati. |
| Kesehatan DB test | 79 tabel; migrasi via `migrate:fresh` hanya di `ipos_web_v2_test` | DB dev `ipos_web_v2_dev` tidak diubah. Test harus sequential: run paralel memicu error palsu `Table 'users' already exists` / `migrations doesn't exist`. |

### Riwayat eksekusi 2026-12-16 (sebelum hardening)

| Perintah | Hasil | Bukti/catatan |
|---|---|---|
| `& 'D:\xampp\php\php.exe' artisan test` | **48 passed (178 assertions)**, 0 failed, 0 skipped; durasi 216.30s | Rincian kelas: Unit 1, Feature Auth 2, Master 6, Purchases 7, Sales 14, Inventory 6, Accounting 5, ProcessData 3, Reports 4. Semua test berjalan di MySQL `ipos_web_v2_test`. Dijalankan setelah perubahan POS/kasir. |
| `& 'D:\xampp\php\php.exe' artisan test --filter=SalesTest` | 14 passed (84 assertions); 112.21s | Termasuk 2 test baru: `test_pos_quote_matches_stored_invoice_totals`, `test_kasir_login_lands_on_pos_and_permissions_are_limited`. |
| `npx tsc --noEmit` | 0 error (exit 0) | Setelah penulisan ulang POS dan penyesuaian layout/dashboard. |
| `npm run build` | Sukses; vite v7.3.8, 2926 modules transformed, 11.65s | `public/build/assets/app-Bnma164c.js` 656.88 kB (gzip 172.68 kB), `app-D1in_pqT.css` 82.05 kB (gzip 15.41 kB), `manifest.json` 0.39 kB. Peringatan: chunk >500 kB (bukan error). |
| `php -l` file PHP yang diubah | Tidak ada syntax error | `SalesInvoiceController`, `AuthenticatedSessionController`, `DashboardController`, `routes/web.php`, `SalesTest`; file PHP sebelumnya juga dicek. |
| `php artisan route:list --except-vendor` | 126 route ter-resolve, tidak ada error controller | Termasuk route baru `POST sales/pos/quote` (`sales.pos.quote`). |
| Migration test otomatis | Lulus secara implisit: `tests/TestCase.php` menjalankan `migrate:fresh` sekali per proses pada DB test `ipos_web_v2_test`; seluruh 48 test lulus | Tidak ada migration/schema baru ditambahkan. **Tidak** dijalankan `migrate:fresh` ke DB dev. |
| MySQL integration test | Terjalankan: seluruh feature test memakai koneksi MySQL test (bukan SQLite) | Termasuk FIFO stok, jurnal, laporan, backup SQL, retur, PO/SO linkage. |
| Test linkage terbaru (filtered) | 4 passed (28 assertions) untuk PO/PO-return/SO/return-invoice linkage; 1 passed (5 assertions) untuk retur invoice tunggal | Dijalankan sebelum full suite terakhir. |
| Backup SQL dump | Teruji di test: response berisi `CREATE TABLE`, `INSERT`, `FOREIGN_KEY_CHECKS`; `restore` web ditolak | End-to-end restore ke database terpisah **belum** dijalankan. |

## Cakupan test otomatis saat ini

- Unit: sanity (1 test).
- Auth: guest redirect login; login page render; pembatasan user/role superadmin & izin backup (`AccessControlTest`).
- Master: konversi multi satuan, service item non-stok, multi diskon, price level, CRUD item HTTP, permission kasir; validasi customer, CRUD customer group, update item preserve/clear relasi via flag (`MasterInventoryImportTest`).
- Pembelian: PO tidak menambah stok; pembelian dari PO wajib item PO + derive PO + update received/fulfill; pembelian posting stok + AP; pembayaran supplier mengurangi AP; DP tidak mengurangi nilai barang; retur wajib purchase item + derive purchase; retur over qty ditolak; retur serial valid/duplikat/salah sumber/standalone ditolak (`PurchaseReturnSerialTest`).
- Penjualan: SO tidak mengurangi stok; invoice dari SO wajib item SO + derive SO/customer/fulfillment; penjualan backoffice stok/AR/COGS; pembayaran parsial; alokasi DP FIFO; stok kurang ditolak; maks 4 salesperson; retur over qty ditolak; retur invoice wajib invoice item; retur credit memo restore stok/credit/trial balance; settlement DP jurnal seimbang; POS + reprint tidak dobel; POS quote = total invoice tersimpan (diskon + pajak); login kasir diarahkan ke `/sales/pos`, akses ditolak 403 untuk settings/accounting/reports/purchases, POS idempotent retry tetap 1 invoice dengan `created_by` kasir & outstanding 0; pemisahan izin `sales.pos` vs `sales.create` (`SalesPosPermissionTest`); alokasi pembayaran hanya customer sama (`SalesPaymentAllocationTest`); sanitasi serial retur (`SalesReturnSerialTest`); preservasi slot salesperson (`SalespersonSlotTest`).
- Inventory: FIFO oldest layer, tolak stok negatif, item jasa, stok awal + kartu, stock in/out HTTP, konversi satuan per baris via HTTP (DUS factor 12), transfer seimbang; validasi serial stok/opname/transfer (`MasterInventoryImportTest`).
- Akuntansi: jurnal tidak seimbang ditolak, jurnal penjualan seimbang, idempotency jurnal, transfer kas tanpa revenue, periode closed memblokir posting; hardening akun direferensikan, transfer akun sama, opening balance, efisiensi GET periode (`AccountingHardeningTest`).
- Proses Data: bulanan berurutan, bulanan idempotent, tahunan wajib 12 bulan closed; urutan ketat & reprocess butuh periode closed (`AccountingHardeningTest`).
- Laporan: seluruh halaman laporan render, trial balance seimbang, export CSV (termasuk tipe tak dikenal 404), backup download SQL penuh + restore ditolak.
- Dashboard: pembatasan data keuangan/low-stock sesuai izin + redirect kasir (`DashboardAccessTest`).
- Import: preview CSV menolak header hilang & melaporkan error kolom/duplikat, perform membuat baris baru & skip duplikat, XLSX valid terbaca (`MasterInventoryImportTest`).

## UI/UX final pass (2026-12-16)

- Seluruh halaman React (8 kelompok menu + Auth) dan komponen global dirombak memakai design system tunggal (`Components/ui.tsx`): `PageHeader`, `SectionCard`, `Card`, `Btn` (loading/double-click guard), `Input/Select/Textarea/Checkbox` (label, error, hint), `Modal`, `ConfirmProvider/useConfirm` (pengganti seluruh dialog `confirm()` native), `StatusBadge`, `Table` primitives, `Empty`, `Pagination` (mempertahankan query string), `Flash`, `Alert`.
- Layout baru: dark sidebar fixed dengan grup menu collapsible + pencarian menu, drawer mobile + Escape/scroll-lock, topbar sticky dengan breadcrumb, chip user dan logout via POST `/logout`.
- Halaman yang dirombak mencakup: Login, Dashboard, Layout, SimpleCrud (9 halaman Master/Akuntansi), POS, Sales Orders/Invoices/Returns/OrderPayments/Payments/PriceHistory/Detail, Purchases Orders/Purchases/Returns/SupplierPayments/PriceHistory/Detail, StockDoc (StockIns/StockOuts/Transfers + riwayat dokumen dari props controller yang sebelumnya tidak ditampilkan), Opnames, Balances, StockCard, Serials, Movements, Journals, Cash, Mappings, Openings, Reports Sales/Receivables/Accounting/Inventory/Master/Purchasing (dengan `ReportFilters` + export CSV di halaman yang didukung controller), ProcessData Periods/PeriodPreview, Settings Index/Import, Master Items/ItemDetail/CustomerGroups/PointSettings. Catatan: pada pass UI/UX awal Items masih create-only; selanjutnya (2026-12-17) modal edit ditambahkan dengan update relasi yang aman (`MasterInventoryImportTest`).
- `LinesEditor` dipindah ke `Components/LineEditor.tsx` dan tetap mempertahankan linkage `sales_order_item_id`/`purchase_order_item_id`/`sales_invoice_item_id`/`purchase_item_id` pada halaman transaksi terkait.
- Bukti verifikasi UI pass: `npx tsc --noEmit` 0 error, `npm run build` sukses (output di atas), `php artisan test` 46 passed (146 assertions). Tidak ada perubahan controller/backend pada pass ini.
- Error TypeScript yang tertangkap dan diperbaiki saat pass: `ui.tsx` (`title &&` ReactNode), `SectionCard description` → `subtitle`, `Alert icon` tidak didukung (dihapus).

## Mode Kasir & POS (2026-12-16)

- Verifikasi DB dev **read-only** (tanpa perubahan data): database `ipos_web_v2_dev`; role `admin, kasir, staff, superadmin` ada; permission `sales.pos` ada; user `kasir@ipos.local` aktif (nama `Kasir Demo`) dengan role `kasir` + permission `master.view, sales.view, sales.create, sales.pos, inventory.view`; user `admin@ipos.local` superadmin; `Hash::check('password123', hash)` cocok untuk kedua akun. Tidak ada user/role/akun yang dibuat di DB dev.
- Backend: `POST /sales/pos/quote` menghitung total dengan helper `lineAmounts()` yang sama dengan `store()`; test `pos_quote_matches_stored_invoice_totals` memverifikasi subtotal 20.000, diskon 2.000, pajak 1.980, grand total 19.980 sama dengan invoice tersimpan, paid 19.980, outstanding 0.
- Auth/permission: test `kasir_login_lands_on_pos_and_permissions_are_limited` memverifikasi redirect login ke `/sales/pos`, akses POS & invoice list OK, `/dashboard` dialihkan, settings/accounting/reports/purchases 403, POST POS dua kali dengan idempotency key sama tetap 1 invoice, `created_by` kasir, outstanding 0.
- Frontend: `POS.tsx` ditulis ulang (scan barcode Enter, keranjang qty/diskon/serial, pilih gudang/pajak/customer/sales, quote debounce + AbortController, 5 metode bayar + bank/referensi, kembalian/sisa piutang, key idempotent stabil, flash sukses + tombol "Transaksi Baru"). Sidebar `AppLayout` difilter berdasarkan permission; kasir tidak melihat menu yang tidak diizinkan.
- Bukti: SalesTest 14 passed (84 assertions); full suite 48 passed (178 assertions); `npx tsc --noEmit` 0 error; build sukses (2926 modules, 11.65s, app JS 656.88 kB / CSS 82.05 kB); route 126 ter-resolve.
- Belum diuji: klik nyata di browser (login kasir → tambah item → bayar → struk), tampilan visual responsif, dan perilaku printer/cash drawer. Gambar/metrik di atas berasal dari test backend + build, bukan E2E browser.

## Hal yang belum dijalankan / keterbatasan

- **Concurrency nyata**: request paralel (mis. dua penjualan stok terakhir) **belum diuji**. Lock `lockForUpdate` dan idempotency sudah ada di kode; idempotency semantik diuji (jurnal, period monthly, POS reprint, settlement DP/credit), tetapi race paralel belum dibuktikan.
- **Responsive UI / visual**: hanya inspeksi statis kode komponen/layout (grid, tabel `overflow-x-auto` via `TableWrap`, breakpoint Tailwind `sm/md/lg/xl`) dan build produksi. **Tidak** ada Playwright/Cypress/visual regression; tidak ada verifikasi browser nyata pada 360px/390px/768px/1366px/1440px → jangan anggap visual terverifikasi. Smoke test browser 8 modul + cek console/network **belum** dijalankan.
- **Restore end-to-end** ke DB `ipos_web_v2_restore_test` belum dijalankan; web restore sengaja ditolak.
- **Import item** CSV/Excel: sudah teruji otomatis (`MasterInventoryImportTest`: header wajib, error kolom/duplikat, perform skip duplikat, XLSX terbaca).
- **Komisi config lengkap & redeem point**: teruji di `CommissionServiceTest` (config kosong/invalid → null, basis excl/incl tax, share_percent, shares multi-sales) dan `CreditLimitPointTest` (redeem BLOCKED tanpa kurs, redeem > sisa/saldo kurang ditolak, redeem configured diterapkan). Formula default & aturan pajak/expiry/refund point tetap BLOCKED.
- **Credit limit, aging boundary, opening balance**: teruji di `CreditLimitPointTest` (tolak/terima limit, exposure outstanding, invoice lunas) dan `ReportEdgeTest` (batas bucket aging, opening balance di trial balance & neraca). Terungkap & diperbaiki: `balanceSheet` sebelumnya tidak memasukkan opening balance (BUG-039), pembayaran piutang bisa melebihi outstanding (BUG-038), retur bertahap kehilangan pembulatan (BUG-040). Void/approval dokumen tetap BLOCKED.
- **Unit test UI/React**: tidak ada test komponen frontend; verifikasi frontend hanya TypeScript + build + HTTP render. Interaksi UI (modal edit item, pilihan satuan per baris, slot salesperson) belum diuji browser.
- **Browser/PDF visual**: PDF receipt/quotation/barcode belum diverifikasi visual di browser.
- `composer dump-autoload` hang/timeout di environment ini; tidak dijalankan/diandalkan.
- **Catatan operasional test**: jangan jalankan PHPUnit paralel/beberapa proses bersamaan — `TestCase` memakai `migrate:fresh` pada DB test bersama `ipos_web_v2_test`, sehingga race menghasilkan error palsu (`Table 'users' already exists` 1050, `Table 'ipos_web_v2_test.migrations' doesn't exist` 1146), bukan bug kode.

## Checklist rencana pengujian

- [x] Test E2E-like backend untuk 8 modul inti (render HTTP, aksi utama, otorisasi) — **selesai** via feature test; E2E browser nyata tetap di bawah.
- [ ] Test E2E browser (Playwright/Cypress) untuk 8 modul + cek responsif mobile (360/390/768/1366/1440px) + console/network.
- [ ] Test concurrency paralel (stok terakhir, nomor dokumen, pembayaran bersamaan).
- [ ] Test restore dump ke DB terpisah disposable `ipos_web_v2_restore_test` (butuh izin pembuatan DB).
- [x] Test negatif credit limit, pembayaran melebihi outstanding, retur berulang, aging boundary, laporan accounting lengkap dengan opening balance — **selesai 2026-12-17** (`CreditLimitPointTest`, `ReportEdgeTest`, `SalesPaymentAllocationTest`, `SalesTest::cumulative_returns_cannot_exceed_sold_quantity`).
- [x] Test import item valid/invalid/duplikat dan komisi config lengkap — **selesai**: import item `MasterInventoryImportTest`; komisi config-driven `CommissionServiceTest` (aturan default tetap BLOCKED).
- [x] Guard permissions UI tombol proses di `Periods.tsx` (`accounting.update`) — diverifikasi `npx tsc --noEmit` 0 error + `npm run build` sukses; perilaku tombol belum diuji browser.
- [ ] Approval opname / void dokumen posted (BLOCKED, butuh desain pemilik).
