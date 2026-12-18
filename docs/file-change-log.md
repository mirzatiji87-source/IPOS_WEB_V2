# File Change Log - iPOS Web V2

Tanggal: 2026-12-17. Proyek **bukan git repository**, sehingga riwayat perubahan disusun dari bukti sesi, isi file, hasil test, dan build yang dapat diverifikasi. Perubahan yang tidak dapat dipastikan riwayatnya ditandai eksplisit.

Keterangan tipe: CREATED (baru), MODIFIED (diubah), GENERATED (hasil tool/build), UNKNOWN (riwayat tidak terekam).

## Ringkasan verifikasi (terbaru 2026-12-17)

- `php -l` file PHP yang diubah: tidak ada syntax error.
- `npx tsc --noEmit`: 0 error.
- `npm run build`: sukses (vite, 2926 modules, 10.49s; app JS `app-h_VhdBMd.js` 666.39 kB gzip 175.34 kB, CSS `app-CsCl_Qpo.css` 82.08 kB gzip 15.41 kB; warning chunk >500 kB pre-existing). Build terbaru termasuk gating izin `Periods.tsx`.
- `php vendor/bin/phpunit` (sequential): **117 passed (656 assertions)**, 05:58.
- `php artisan route:list --except-vendor`: 129 route (134 total termasuk route vendor), tidak ada error resolusi controller.
- Audit URL frontend (92 literal URL di Pages/Components/Layouts): semua cocok dengan route terdaftar; tidak ada tombol/link ke endpoint yang hilang.
- Riwayat sebelumnya (2026-12-17 sebelum tahap test coverage): 98 passed (515 assertions), 05:16; 2026-12-16: 48 passed (178 assertions), 126 route; pass UI/UX tidak mengubah controller/service/payload; pass POS/kasir menambah endpoint quote read-only tanpa migration/schema baru.
- Seluruh perubahan sesi 2026-12-17 juga tanpa migration/schema baru; DB dev `ipos_web_v2_dev` tidak disentuh (hanya DB test `ipos_web_v2_test` via guard `TestCase`).

## Tambahan tahap lanjutan TODO test coverage (2026-12-17)

| Path | Tipe | Modul | Alasan | Dampak | Verifikasi |
|---|---|---|---|---|---|
| `app/Services/SalesPaymentService.php` | MODIFIED | Penjualan/Pembayaran | Tolak pembayaran auto yang melebihi total outstanding pelanggan; alokasi eksplisit wajib totalnya sama dengan amount | Tidak ada pembayaran/alokasi yatim; jurnal kas vs AR tidak selisih | `SalesPaymentAllocationTest` 9 test (62 assertions) lulus |
| `app/Services/ReportService.php` | MODIFIED | Laporan | `balanceSheet` menghitung saldo awal (opening balance `balance_date <= asOf`) + seluruh jurnal posted `<= asOf` | Neraca memuat saldo awal dan tetap seimbang | `ReportEdgeTest` 2 test (38 assertions) lulus |
| `app/Http/Controllers/Sales/SalesReturnController.php` | MODIFIED | Penjualan/Retur | Retur atas sisa qty terakhir memakai nilai sisa (`line_total` - akumulasi retur posted) agar pembulatan tidak menyisakan selisih | Total retur bertahap = nilai baris invoice tanpa sisa pembulatan | `SalesTest::cumulative_returns_cannot_exceed_sold_quantity` lulus |
| `tests/Feature/Sales/CreditLimitPointTest.php` | CREATED | Penjualan | 7 test: credit limit tolak/terima, exposure outstanding, invoice lunas tak konsumsi limit, redeem BLOCKED, redeem > sisa, saldo point kurang, redeem configured | Guard credit limit & point teruji end-to-end | 7 passed (48 assertions) |
| `tests/Feature/Sales/CommissionServiceTest.php` | CREATED | Penjualan/Komisi | 5 test: config kosong/invalid → null, basis excl/incl tax, share_percent, shares multi-sales | Formula config-driven teruji | 5 passed (17 assertions) |
| `tests/Feature/Reports/ReportEdgeTest.php` | CREATED | Laporan | 2 test: batas bucket aging (current, 1-30, 31-60, 61-90, >90; draft/paid diabaikan) & opening balance di trial balance/neraca | Boundary aging & opening balance teruji | 2 passed (38 assertions) |
| `tests/Feature/Sales/SalesPaymentAllocationTest.php` | MODIFIED | Penjualan/Pembayaran | 4 test baru: auto > total outstanding, tanpa invoice, alokasi eksplisit != amount, alokasi > outstanding | Guard pembayaran teruji tanpa efek samping | 9 passed (62 assertions) |
| `tests/Feature/Sales/SalesTest.php` | MODIFIED | Penjualan/Retur | Test kumulatif retur 2 + 2 (ditolak) + 1 | Over-return bertahap tertolak | 15 passed (101 assertions) |
| `resources/js/Pages/ProcessData/Periods.tsx` | MODIFIED | Proses Data/UI | Gating izin `accounting.update` untuk tombol Proses Bulanan/Tahunan/Proses Ulang via shared props `auth.user.permissions` | User tanpa izin tidak melihat tombol yang akan 403; Preview tetap tersedia | `npx tsc --noEmit` 0 error; `npm run build` sukses (2926 modules, 10.49s; app JS `app-h_VhdBMd.js` 666.39 kB) |
| `docs/testing-strategy.md` | MODIFIED | Dokumentasi | Sinkronisasi cakupan test aktual (117 test) + checklist pengujian bercentang | Dokumen tidak lagi menyebut cakupan 48 test | Review dokumen |

## Perubahan dengan bukti langsung

| Path | Tipe | Modul | Alasan | Dampak | Verifikasi |
|---|---|---|---|---|---|
| `app/Services/BackupService.php` | CREATED | Pengaturan/Backup | Dump SQL penuh schema + data MySQL (`DROP TABLE IF EXISTS`, `SHOW CREATE TABLE`, `INSERT` batch 200, `FOREIGN_KEY_CHECKS` off/on) | Download backup berisi SQL lengkap, bukan JSON | `ReportsTest::backup_download_full_sql_and_restore_rejected` lulus; php -l lulus |
| `app/Http/Controllers/Settings/BackupController.php` | MODIFIED | Pengaturan/Backup | Gunakan `BackupService::dumpSql`, nama file SQL + timestamp, audit; `restore()` selalu menolak dengan prosedur manual | Restore web nonaktif; download tercatat audit | Test backup lulus; php -l lulus |
| `app/Http/Controllers/Settings/ImportController.php` | MODIFIED | Pengaturan/Import | Validasi kolom `type/sale_price/cost_price/barcode` + audit `items_import` | Import tidak menerima data tidak valid tanpa umpan balik | php -l lulus; tidak ada test khusus |
| `app/Http/Controllers/Accounting/AccountController.php` | MODIFIED | Akuntansi | Fix variabel undefined `$tx->id` pada `storeCash` menjadi `$doc->id`; tambah audit `cash_transaction.post` | Kas masuk tidak crash dan tercatat audit | php -l lulus; test suite lulus; tidak ada test khusus `storeCash` |
| `app/Http/Controllers/Purchases/PurchaseOrderController.php` | MODIFIED | Pembelian | Tambah `destroy` yang menolak hard delete dan mengarahkan ke cancel | PO posted/terbuka tidak bisa dihapus permanen | php -l lulus; route resolve; belum ada test khusus |
| `app/Http/Controllers/Sales/SalesOrderController.php` | MODIFIED | Penjualan | Tambah `destroy` yang menolak hard delete; cancel guard status/open/relasi invoice/DP | SO tidak bisa dihapus permanen | php -l lulus; route resolve; belum ada test khusus |
| `resources/js/Pages/Reports/Sales.tsx` | MODIFIED | Laporan | Tulis ulang UI: total penjualan per pelanggan/item, komisi, kartu, tombol export CSV | Laporan penjualan menampilkan data ringkas + export | `npx tsc --noEmit` lulus; build sukses |
| `resources/js/Pages/Reports/Receivables.tsx` | MODIFIED | Laporan | Tulis ulang UI: AR/AP aging, ledger AR/AP, per customer, tombol export CSV | Visibilitas piutang/hutang dan export | `npx tsc --noEmit` lulus; build sukses |
| `app/Http/Controllers/Sales/SalesReturnController.php` | MODIFIED | Penjualan/Retur | Eager load `items.item` untuk invoice; derive `sales_invoice_id` dari `sales_invoice_item_id`; wajib `sales_invoice_item_id` bila invoice dipilih | Over-return/origin cost restoration dan linkage invoice tidak bisa di-bypass; header invoice selalu terisi | `SalesTest::return_from_invoice_requires_invoice_item_link`, `return_credit_memo_restores_stock_creates_credit_and_balanced_ledger`, `return_over_qty_rejected` lulus |
| `app/Http/Controllers/Purchases/PurchaseReturnController.php` | MODIFIED | Pembelian/Retur | Eager load `items.item`; derive `purchase_id` dari `purchase_item_id`; wajib `purchase_item_id` bila purchase dipilih | `returned_qty_base`, validasi over-return, AP aging, header purchase terhubung | `PurchasingTest::purchase_return_requires_purchase_item_link_and_derives_purchase`, `purchase_return_over_qty_rejected` lulus |
| `app/Http/Controllers/Purchases/PurchaseController.php` | MODIFIED | Pembelian | Eager load item PO; derive PO dari `purchase_order_item_id`; validasi status PO open/partially_received; wajib item PO saat dari PO | Penerimaan PO via UI mengupdate `received_qty_base`/`received_amount` dan status PO | `PurchasingTest::purchase_from_po_requires_po_item_link_and_derives_po`, `purchase_posts_stock_and_ap` lulus |
| `app/Http/Controllers/Sales/SalesInvoiceController.php` | MODIFIED | Penjualan | Eager load item SO; derive SO dan customer dari `sales_order_item_id`; validasi status SO, kecocokan pelanggan/item, wajib item SO saat dari SO | Fulfillment SO, DP customer, dan validasi sisa qty SO berjalan via UI | `SalesTest::invoice_from_so_requires_so_item_link_and_derives_so`, `backoffice_sale_reduces_stock_and_creates_ar` lulus |
| `resources/js/Pages/Sales/Returns.tsx` | MODIFIED | Penjualan/Retur | Tambah pemilih baris item invoice; kirim `sales_invoice_item_id`, auto isi pelanggan, tampilkan error; reset baris saat sukses | Retur dari invoice terhubung baris asal | `npx tsc --noEmit` lulus; build sukses |
| `resources/js/Pages/Purchases/PurchaseReturns.tsx` | MODIFIED | Pembelian/Retur | Tambah pemilih baris item pembelian; kirim `purchase_item_id`, auto isi supplier, tampilkan error; reset saat sukses | Retur dari pembelian terhubung baris asal | `npx tsc --noEmit` lulus; build sukses |
| `resources/js/Pages/Sales/Invoices.tsx` | MODIFIED | Penjualan | Tambah pemilih item SO yang mengisi `sales_order_item_id`, qty sisa, auto customer/gudang; reset baris | Invoice dari SO terhubung baris SO | `npx tsc --noEmit` lulus; build sukses |
| `resources/js/Pages/Purchases/Purchases.tsx` | MODIFIED | Pembelian | Tambah pemilih item PO mengisi `purchase_order_item_id`, qty sisa, auto supplier/gudang; reset baris | Pembelian dari PO terhubung baris PO | `npx tsc --noEmit` lulus; build sukses |
| `resources/js/Pages/Settings/Index.tsx` | MODIFIED | Pengaturan | Label tombol "Unduh Backup JSON" dikoreksi menjadi "Unduh Backup SQL Penuh" + keterangan restore | Label sesuai perilaku aktual | `npx tsc --noEmit` lulus; build sukses |
| `resources/js/Pages/Auth/Login.tsx` | MODIFIED | Auth | Hapus tampilan kredensial demo (`admin@ipos.local / password123`) dari UI | Tidak membocorkan kredensial seed di halaman publik | `npx tsc --noEmit` lulus; build sukses |
| `tests/Feature/Sales/SalesTest.php` | MODIFIED | Testing | Tambah test linkage retur invoice & linkage SO; sebelumnya ditambah test credit memo & settlement DP | Perlindungan regresi linkage & jurnal | `php artisan test` 46 passed |
| `tests/Feature/Purchases/PurchasingTest.php` | MODIFIED | Testing | Tambah test linkage retur pembelian & linkage PO | Perlindungan regresi linkage pembelian | `php artisan test` 46 passed |
| `tests/Feature/Reports/ReportsTest.php` | MODIFIED | Testing | Tambah test export CSV & backup SQL/restore ditolak | Bukti perilaku laporan/backup | `php artisan test` 46 passed |
| `docs/ipos4-feature-coverage.md` | CREATED | Dokumentasi | Matriks cakupan fitur iPos 4 + label bukti | Sumber status DONE/PARTIAL/GAP/BLOCKED | Diperbarui dengan bukti test terbaru |
| `docs/ipos-business-rules.md` | CREATED | Dokumentasi | Aturan bisnis terverifikasi + daftar BLOCKED | Acuan implementasi/pengujian | Diperbarui dengan aturan linkage dokumen turunan |
| `docs/costing-policy.md` | CREATED | Dokumentasi | Kebijakan FIFO, restorasi cost retur, retur pembelian | Acuan costing | Review dokumen |
| `docs/architecture.md` | CREATED | Dokumentasi | Arsitektur, pola posting, akuntansi, backup, keamanan | Acuan teknis | Dikoreksi klaim mojibake; tambah aturan linkage |
| `docs/testing-strategy.md` | CREATED | Dokumentasi | Prinsip, perintah, cakupan, gap pengujian | Acuan testing | Diperbarui 46 test/146 assertions + hasil build |
| `docs/known-limitations.md` | CREATED | Dokumentasi | Batasan BLOCKED/EXTENSION/teknis | Transparansi batasan | Dikoreksi klaim mojibake; update status test |
| `docs/final-audit-report.md` | CREATED | Dokumentasi | Ringkasan audit final, status menu, risiko | Handoff audit | Diperbarui hasil final + tautan dokumen baru |
| `docs/implementation-progress.md` | CREATED | Dokumentasi | Progres implementasi per menu + sisa pekerjaan | Handoff progres | Dokumen ini |
| `docs/file-change-log.md` | CREATED | Dokumentasi | Log perubahan file | Handoff perubahan | Dokumen ini |
| `docs/bug-and-error-log.md` | CREATED | Dokumentasi | Log bug dan error beserta status | Handoff bug | Dokumen ini |
| `docs/testing-results.md` | CREATED | Dokumentasi | Hasil pengujian aktual + keterbatasan | Handoff verifikasi | Dokumen ini |
| `public/build/**` | GENERATED | Frontend build | Hasil `npm run build` (sebelum UI/UX pass) | Asset produksi saat itu: `manifest.json`, `assets/app-CacHA9Nj.css`, `assets/app-DtAAppnb.js` (sudah digantikan build terbaru di bawah) | Build sukses 2924 modules |

## Perubahan UI/UX final pass (2026-12-16)

| Path | Tipe | Modul | Alasan | Dampak | Verifikasi |
|---|---|---|---|---|---|
| `resources/js/Components/ui.tsx` | MODIFIED (ditulis ulang) | Design System | Belum ada komponen UI bersama | Card, Btn (variant/size/loading/icon), btnClass, Input/Textarea/Select/Checkbox (label/error/hint), Badge/StatusBadge, Empty, Pagination (pertahankan query), Alert, Flash, PageHeader, SectionCard, Modal, ConfirmProvider/useConfirm, Table primitives, FormError, Spinner, cn | `npx tsc --noEmit` 0 error; build sukses |
| `resources/css/app.css` | MODIFIED | Tema | Font stack Inter + base body/slate, selection, input number tabular, utilities `.tabular-nums`, `.scrollbar-thin` | Tampilan konsisten di seluruh halaman | Build sukses |
| `resources/js/Layouts/AppLayout.tsx` | MODIFIED (ditulis ulang) | Layout | Sidebar/topbar responsif + menu 8 grup | Sidebar dark `w-72` fixed collapsible + search menu, drawer mobile (Escape/scroll lock/backdrop), topbar breadcrumb + user chip + logout POST, Flash, ConfirmProvider | tsc + build sukses; belum uji browser |
| `resources/js/Layouts/AuthLayout.tsx`, `resources/js/Pages/Auth/Login.tsx` | MODIFIED | Auth | Konsistensi UI login | Form login memakai Input/Checkbox/Btn/Head, error inline, tanpa hint kredensial demo | tsc + build sukses |
| `resources/js/Components/Crud.tsx` | MODIFIED (ditulis ulang) | Master/Akuntansi | SimpleCrud lama minim UX | Modal tambah/edit, FormError, `useConfirm` untuk nonaktif, tabel primitives, Empty, Pagination, search GET; export ulang PageHeader/TableWrap; `TableWrapLegacy` dihapus | tsc + build sukses; 9 halaman SimpleCrud ikut ter-upgrade |
| `resources/js/Components/LineEditor.tsx` | CREATED | Transaksi | LinesEditor sebelumnya terdefinisi di halaman PO | Editor baris global dengan subtotal, total, mobile layout, preserve extra key linkage (`sales_order_item_id`, `purchase_order_item_id`, `sales_invoice_item_id`, `purchase_item_id`) | tsc + build sukses |
| `resources/js/Components/ReportFilters.tsx` | CREATED | Laporan | Filter periode laporan berulang | `ReportFilters` (from/to/search/children/terapkan/reset) + `buildQuery` untuk URL export CSV | tsc + build sukses |
| `resources/js/Components/StockDoc.tsx` | MODIFIED (ditulis ulang) | Inventory | Form stock in/out/transfer minim UX dan tidak menampilkan riwayat | Form baru + tabel riwayat `records`/`recordsMeta` + Pagination; payload posting tidak berubah | tsc + build sukses |
| `resources/js/Pages/Dashboard.tsx` | MODIFIED (ditulis ulang) | Dashboard | Dashboard lama sederhana | Stat cards, filter periode, quick links, daftar transaksi terbaru dengan link detail | tsc + build sukses |
| `resources/js/Pages/Sales/POS.tsx`, `Orders.tsx`, `Invoices.tsx`, `Returns.tsx`, `OrderPayments.tsx`, `Payments.tsx`, `PriceHistory.tsx`, `OrderDetail.tsx`, `InvoiceDetail.tsx` | MODIFIED | Penjualan | Upgrade UI/UX menyeluruh | PageHeader/Card/table/Empty/Pagination/FormError/modal konfirmasi; linkage SO/invoice item dipertahankan; `Sales/Orders.tsx` kini impor `LinesEditor` dari komponen global | tsc + build sukses; test penjualan lulus |
| `resources/js/Pages/Purchases/Orders.tsx`, `Purchases.tsx`, `PurchaseReturns.tsx`, `SupplierPayments.tsx`, `PriceHistory.tsx`, `OrderDetail.tsx`, `PurchaseDetail.tsx` | MODIFIED | Pembelian | Upgrade UI/UX menyeluruh | Sama seperti penjualan; linkage PO/purchase item dipertahankan; `Orders.tsx` re-export `LinesEditor` untuk kompatibilitas | tsc + build sukses; test pembelian lulus |
| `resources/js/Pages/Master/Items.tsx`, `ItemDetail.tsx`, `CustomerGroups.tsx`, `PointSettings.tsx` | MODIFIED | Master Data | Upgrade UI/UX | Items: filter search/type/brand, modal tambah item dengan konversi/harga bertingkat/diskon bertingkat, nonaktifkan via konfirmasi, barcode; tetap create-only (tanpa edit agar relasi tidak terhapus). ItemDetail/CustomerGroups/PointSettings memakai komponen global; PointSettings menandai aturan BLOCKED | tsc + build sukses |
| `resources/js/Pages/Inventory/Opnames.tsx`, `Balances.tsx`, `StockCard.tsx`, `Serials.tsx`, `Movements.tsx` | MODIFIED | Inventory | Upgrade UI/UX | Filter GET, tabel/pagination, Empty state, riwayat opname, filter gudang di kartu stok, badge status; *tidak mengubah logika posting* | tsc + build sukses |
| `resources/js/Pages/Inventory/StockIns.tsx`, `StockOuts.tsx`, `Transfers.tsx` | MODIFIED | Inventory | Meneruskan props riwayat | Wrapper meneruskan `stockIns`/`stockOuts`/`transfers` + meta ke `StockDoc` | tsc + build sukses |
| `resources/js/Pages/Accounting/Journals.tsx`, `Cash.tsx`, `Mappings.tsx`, `Openings.tsx` | MODIFIED | Akuntansi | Upgrade UI/UX | Jurnal: total debit/kredit + status seimbang, reversal via `useConfirm`, filter tanggal, pagination; Cash: field kondisional per jenis + riwayat + pagination; Mappings: filter client-side + status terpetakan; Openings: input catatan + riwayat + pagination | tsc + build sukses; test akuntansi lulus |
| `resources/js/Pages/Reports/Sales.tsx`, `Receivables.tsx`, `Accounting.tsx`, `Inventory.tsx`, `Master.tsx`, `Purchasing.tsx` | MODIFIED (ditulis ulang) | Laporan | Halaman laporan lama memakai list/tabel mentah dan minim navigasi | `ReportFilters`, ringkasan kartu, tabel + Empty, export CSV (penjualan per pelanggan/item, aging AR/AP, neraca saldo, buku besar, mutasi stok) sesuai tipe yang didukung `ReportController@export` | tsc + build sukses; ReportsTest lulus |
| `resources/js/Pages/ProcessData/Periods.tsx`, `PeriodPreview.tsx` | MODIFIED | Proses Data | Hapus `confirm()` native; tampilkan preview & riwayat | Konfirmasi via `useConfirm`, validasi error, Badge status periode/run, preview total debit/kredit + status seimbang | tsc + build sukses; test proses data lulus |
| `resources/js/Pages/Settings/Index.tsx`, `Import.tsx` | MODIFIED | Pengaturan | Upgrade UI/UX | Settings: tiga form dengan FormError/loading, tabel tarif/user, backup SQL warning, akses ditolak via Alert; Import: preview tabel, error per baris, konfirmasi sebelum import transaksional + loading | tsc + build sukses; test reports/backup lulus |
| `public/build/**` | GENERATED | Frontend build | Hasil `npm run build` terbaru | Asset produksi: `manifest.json`, `assets/app-BXWt3mLy.js` (649.19 kB), `assets/app-CLEfwgri.css` (82.05 kB) | Build sukses 2926 modules |
| `docs/implementation-progress.md`, `file-change-log.md`, `bug-and-error-log.md`, `testing-results.md`, `known-limitations.md`, `final-audit-report.md` | MODIFIED | Dokumentasi | Mencatat UI/UX pass, hasil verifikasi, batasan | Handoff terbaru | Review dokumen |

Catatan: percobaan awal `rg` gagal karena ripgrep tidak tersedia di shell environment; pencarian memakai tool grep/read. Tidak ada hasil visual browser yang dapat diklaim dari pass ini.

## Mode Kasir, login kasir & permission (2026-12-16)

| Path | Tipe | Modul | Alasan | Dampak | Verifikasi |
|---|---|---|---|---|---|
| `routes/web.php` | MODIFIED | Penjualan/POS | Butuh preview total sebelum checkout | Tambah `POST /sales/pos/quote` (`sales.pos.quote`) di grup sales; route POS existing tetap `/sales/pos` | `route:list` 126 route; `SalesTest::pos_quote_matches_stored_invoice_totals` lulus |
| `app/Http/Controllers/Sales/SalesInvoiceController.php` | MODIFIED | Penjualan/POS | POS mengirim pembayaran dari total keranjang gross sehingga bisa overpay/underpay; tidak ada pilihan pajak/gudang; retry bisa duplikat | `pos()` kirim props `taxes` + `banks`; `posQuote()` read-only menghitung subtotal/diskon/pajak/grand total; helper `lineAmounts()` dipakai bersama `store()`; redirect POS diberi flash sukses | `SalesTest::pos_quote_matches_stored_invoice_totals`, `kasir_login_lands_on_pos_and_permissions_are_limited`, suite 48 lulus |
| `app/Http/Controllers/Auth/AuthenticatedSessionController.php` | MODIFIED | Auth | Kasir tidak butuh dashboard keuangan; harus langsung ke POS | Setelah login, user dengan `sales.pos` tanpa `reports.view`/`accounting.view` diarahkan ke `/sales/pos`; lainnya tetap `/dashboard` | `SalesTest::kasir_login_lands_on_pos_and_permissions_are_limited` lulus |
| `app/Http/Controllers/DashboardController.php` | MODIFIED | Dashboard/Auth | Kasir masih bisa membuka dashboard berisi angka penjualan/HPP/AR/AP | User POS-only dialihkan ke `sales.pos`; admin/superadmin/staff tetap melihat dashboard | Test yang sama lulus |
| `resources/js/Pages/Sales/POS.tsx` | MODIFIED (ditulis ulang) | Penjualan/POS | Belum ada preview total backend, barcode Enter, gudang/pajak, semua metode bayar, kembalian/sisa, key stabil, success state | UI kasir baru: katalog + scan Enter, keranjang qty/diskon/serial, pilih customer/sales/gudang/pajak, quote real-time, ringkasan subtotal/diskon/pajak/total, uang diterima + kembalian/sisa piutang, bank/referensi, idempotency key per intent, disable checkout saat quote gagal/loading | `npx tsc --noEmit` 0 error; build sukses; SalesTest lulus |
| `resources/js/Layouts/AppLayout.tsx` | MODIFIED | Layout/Permission | Sidebar menampilkan semua menu tanpa cek permission | Item nav diberi `perm`; section kosong disembunyikan; Dashboard hanya untuk user dengan akses laporan/akuntansi; logo mengarah ke POS untuk kasir | tsc + build sukses; test kasir lulus |
| `resources/js/Pages/Dashboard.tsx` | MODIFIED | Dashboard | Tombol POS/penjualan tampil walau tidak punya izin | Tombol "Buka Kasir POS"/"Lihat Penjualan" kondisional berdasarkan permission | tsc + build sukses |
| `resources/js/Pages/Sales/InvoiceDetail.tsx` | MODIFIED | Penjualan/POS | Setelah checkout kasir hanya melihat detail invoice | Tombol "Transaksi Baru" ke `/sales/pos` untuk invoice channel POS | tsc + build sukses |
| `resources/views/app.blade.php` | MODIFIED | Frontend | Quote fetch butuh CSRF token deterministik | Tambah `<meta name="csrf-token">`; POS memakai fetch + header `X-CSRF-TOKEN` | tsc + build sukses; quote endpoint diuji |
| `tests/Feature/Sales/SalesTest.php` | MODIFIED | Testing | Belum ada bukti quote = total invoice dan login/akses kasir | Tambah `test_pos_quote_matches_stored_invoice_totals` dan `test_kasir_login_lands_on_pos_and_permissions_are_limited` (termasuk idempotent retry) | SalesTest 14 passed (84 assertions); suite 48 passed (178 assertions) |
| `public/build/**` | GENERATED | Frontend build | Hasil `npm run build` terbaru setelah POS/kasir | Asset: `manifest.json`, `assets/app-Bnma164c.js` (656.88 kB), `assets/app-D1in_pqT.css` (82.05 kB) | Build sukses 2926 modules, 11.65s; warning chunk >500 kB |
| `docs/implementation-progress.md`, `file-change-log.md`, `bug-and-error-log.md`, `ipos4-feature-coverage.md`, `testing-results.md`, `testing-strategy.md`, `known-limitations.md`, `final-audit-report.md` | MODIFIED | Dokumentasi | Catat hasil audit POS/kasir, bukti test, dan keterbatasan | Handoff terbaru | Review dokumen |

Catatan: verifikasi DB dev hanya read-only (`roles`, user `kasir@ipos.local`, role/perm, kecocokan password demo seed). Tidak ada user/role/akun baru dibuat atau diubah di DB dev.

## Hardening keamanan & CRUD Phase 1/2 (2026-12-17)

Tipe untuk file di bawah adalah MODIFIED/CREATED pada sesi audit hardening; bukti utama adalah test otomatis yang lulus di `ipos_web_v2_test`.

| Path | Tipe | Modul | Alasan | Dampak | Verifikasi |
|---|---|---|---|---|---|
| `app/Http/Controllers/Settings/SettingsController.php` | MODIFIED | Pengaturan/Auth | Cegah admin membuat/mempromosikan/mengubah `superadmin` dan menurunkan superadmin terakhir | Gate `manage-superadmin` di `storeUser`/`updateUserRole`; props `canManageSuperadmin` | `AccessControlTest` 9 test lulus |
| `app/Http/Controllers/Settings/BackupController.php` | MODIFIED | Pengaturan/Backup | Download/restore harus berizin `settings.backup`; restore web tetap ditolak | `authorize('settings.backup')` di `download` & `restore` | `AccessControlTest::admin_cannot_download_or_restore_backup`, `superadmin_can_download_backup_and_web_restore_remains_denied` lulus |
| `app/Http/Controllers/DashboardController.php` | MODIFIED | Dashboard/Auth | Data keuangan/low-stock tidak boleh terekspos ke user tanpa izin | `canFinance = reports.view || accounting.view`; kasir POS-only dialihkan ke `sales.pos`; filter data low-stock sesuai izin | `DashboardAccessTest` 5 test lulus |
| `app/Services/SalesPaymentService.php` | MODIFIED | Penjualan/Pembayaran | Alokasi pembayaran otomatis bisa lintas pelanggan | Auto-alokasi hanya invoice pelanggan yang sama; alokasi eksplisit lintas pelanggan ditolak; tanpa header customer derive dari alokasi dan tolak campuran | `SalesPaymentAllocationTest` 5 test lulus |
| `app/Http/Controllers/Sales/SalesInvoiceController.php` | MODIFIED | Penjualan/POS | Permission POS harus `sales.pos`, backoffice `sales.create`; slot salesperson bergeser (fix lanjutan) | Cek izin channel; keyed slot dipakai sebagai slot 1-4 (list lama tetap 1..n), key di luar 1-4 ditolak | `SalesPosPermissionTest` 2 test, `SalespersonSlotTest` 5 test lulus |
| `app/Services/StockService.php` | MODIFIED | Inventory/Serial | Serial duplikat/jumlah salah/item non-serial/sumber asing bisa lolos | Validasi serial: normalisasi, duplikat, jumlah vs qty base, status sumber, gudang | `SalesReturnSerialTest` 4 test, `PurchaseReturnSerialTest` 3 test, `MasterInventoryImportTest` 9 test lulus |
| `app/Http/Controllers/Accounting/AccountController.php` | MODIFIED | Akuntansi | Belum ada route/guard hapus akun; transfer kas ke akun sama; opening balance invalid | Tambah `destroy` (tolak bila direferensikan) + route `DELETE accounts/{account}`; tolak transfer ke akun sama; opening menolak nol dua sisi & duplikat akun | `AccountingHardeningTest` 7 test lulus |
| `routes/web.php` | MODIFIED | Akuntansi/Routing | Route hapus akun | Tambah `DELETE /accounting/accounts/{account}` (`accounts.destroy`) | `route:list` 129 non-vendor; `AccountingHardeningTest` lulus |
| `app/Http/Controllers/Master/CustomerController.php` | MODIFIED | Master/Customer | CRUD Customer Group belum lengkap + validasi | Tambah `storeGroup/updateGroup/destroyGroup`; validasi payload customer; route customer-groups | `MasterInventoryImportTest::customer_validation_rejects_invalid_payload_and_accepts_valid`, `customer_group_can_be_updated_and_deactivated` lulus |
| `app/Http/Controllers/Master/ItemController.php` | MODIFIED | Master/Item | Update item bisa menghapus relasi; index belum memuat relasi | Update preserve relasi tanpa flag manage, clear bila flag; index memuat `conversions/prices/discountTiers` | `MasterInventoryImportTest::item_update_preserves_relations_without_manage_flag_and_clears_with_flag` lulus |
| `app/Http/Controllers/ProcessData/PeriodController.php` | MODIFIED | Proses Data | GET periods membuat baris periode (firstOrCreate); reprocess tanpa guard | `firstOrCreate` hanya di `processMonthly`; reprocess wajib periode closed | `AccountingHardeningTest::period_index_does_not_create_periods`, `monthly_processing_requires_strict_sequence`, `reprocess_requires_existing_closed_period`, `PeriodTest` 3 test lulus |
| `app/Http/Controllers/Settings/ImportController.php` | MODIFIED | Pengaturan/Import | Preview CSV/XLSX belum memeriksa header/kolom/duplikat | Validasi header wajib, error per baris + duplikat, perform skip duplikat, baca XLSX | `MasterInventoryImportTest` (import preview/perform/xlsx) lulus |
| `tests/Feature/Settings/AccessControlTest.php` | CREATED | Testing | Bukti pembatasan user/role/backup | 9 test | Lulus |
| `tests/Feature/DashboardAccessTest.php` | CREATED | Testing | Bukti pembatasan data dashboard | 5 test | Lulus |
| `tests/Feature/Sales/SalesPaymentAllocationTest.php` | CREATED | Testing | Bukti validasi alokasi pembayaran | 5 test | Lulus |
| `tests/Feature/Sales/SalesPosPermissionTest.php` | CREATED | Testing | Bukti pemisahan izin POS vs backoffice | 2 test | Lulus |
| `tests/Feature/Sales/SalesReturnSerialTest.php` | CREATED | Testing | Bukti validasi serial retur penjualan | 4 test | Lulus |
| `tests/Feature/Purchases/PurchaseReturnSerialTest.php` | CREATED | Testing | Bukti validasi serial retur pembelian | 3 test | Lulus |
| `tests/Feature/Phase2/AccountingHardeningTest.php` | CREATED | Testing | Bukti hardening akuntansi & periode | 7 test | Lulus |
| `tests/Feature/Phase2/MasterInventoryImportTest.php` | CREATED | Testing | Bukti CRUD customer/item, import, serial | 9 test | Lulus |

## Verifikasi & fix lanjutan frontend/backend (2026-12-17)

| Path | Tipe | Modul | Alasan | Dampak | Verifikasi |
|---|---|---|---|---|---|
| `app/Http/Controllers/Sales/SalesInvoiceController.php` | MODIFIED | Penjualan | Slot salesperson bergeser saat slot depan dikosongkan (frontend memadatkan array) | Backend memakai key map sebagai slot 1-4; list tetap 1..n | `SalespersonSlotTest` 5 test (16 assertions) lulus; full suite 98/515 |
| `app/Http/Controllers/Sales/SalesOrderController.php` | MODIFIED | Penjualan | Sama seperti invoice untuk Sales Order | Keyed slot dipakai; key di luar 1-4 ditolak | `SalespersonSlotTest` lulus |
| `resources/js/Pages/Sales/Invoices.tsx` | MODIFIED | Penjualan/UI | `sps.filter(Boolean)` memadatkan array slot | Kirim `salesperson_ids` sebagai objek keyed slot 1-4 | `npx tsc --noEmit` 0 error; build sukses |
| `resources/js/Pages/Sales/Orders.tsx` | MODIFIED | Penjualan/UI | Sama untuk SO | Objek keyed slot 1-4 | tsc + build sukses |
| `app/Http/Controllers/Inventory/StockController.php` | MODIFIED | Inventory | Halaman Stock In/Out/Transfer tidak mengirim daftar satuan | Props `units` untuk StockIns/StockOuts/Transfers | `InventoryTest` 7 test (20 assertions) lulus |
| `resources/js/Components/StockDoc.tsx` | MODIFIED | Inventory/UI | `LinesEditor` tidak menerima `units` sehingga satuan per baris tak bisa dipilih | Teruskan `units` ke `LinesEditor` | tsc + build sukses |
| `resources/js/Pages/Inventory/StockIns.tsx`, `StockOuts.tsx`, `Transfers.tsx` | MODIFIED | Inventory/UI | Wrapper belum meneruskan `units` | Pass `units={units}` ke `StockDoc` | tsc + build sukses |
| `tests/Feature/Sales/SalespersonSlotTest.php` | CREATED | Testing | Belum ada bukti preservasi slot salesperson | 5 test (map slot 2/4, list 1/2, out-of-range invoice & order) | Lulus |
| `tests/Feature/Inventory/InventoryTest.php` | MODIFIED | Testing | Belum ada bukti konversi satuan per baris via HTTP | Tambah `test_stock_in_and_out_http_use_line_unit_conversion` (DUS factor 12, qty_base 24/12) | 7 test lulus |
| `public/build/**` | GENERATED | Frontend build | Build ulang setelah perubahan TSX | `manifest.json`, `assets/app-Co4SA7_a.js` (666.14 kB), `assets/app-CsCl_Qpo.css` (82.08 kB) | Build sukses 2926 modules, 11.67s |
| `docs/implementation-progress.md`, `file-change-log.md`, `bug-and-error-log.md`, `testing-results.md`, `ipos4-feature-coverage.md`, `known-limitations.md`, `final-audit-report.md` | MODIFIED | Dokumentasi | Rekonsiliasi status Phase 1/2/3, angka test 98/515, route 129/134, build terbaru | Handoff terbaru | Review dokumen |

## Perubahan tahap audit sebelumnya (riwayat per file tidak terekam penuh - non-git)

File berikut disebut sebagai bagian pekerjaan audit sebelumnya di dokumen/test; riwayat detail (tanggal/urutan edit) **tidak diketahui** karena bukan git repo. Status bukti: test suite dan dokumen audit.

| Path | Tipe | Modul | Alasan/dampak yang terdokumentasi | Verifikasi |
|---|---|---|---|---|
| `app/Services/AccountingIntegrationService.php` | UNKNOWN (dirombak) | Akuntansi | Jurnal otomatis pembelian/penjualan/retur/payment/DP/credit/adjustment; fix `effectiveSettled` | AccountingTest, SalesTest, PurchasingTest, ReportsTest lulus |
| `app/Services/StockService.php` | UNKNOWN (modifikasi) | Inventory | FIFO layer immutable, saldo bcmath, opsi snapshot qty, idempotency recheck | InventoryTest, SalesTest lulus |
| `app/Services/PurchaseService.php` | UNKNOWN (modifikasi) | Pembelian | DP FIFO, supplier payment, rebuild allocation | PurchasingTest lulus |
| `app/Services/DpAllocationService.php` | UNKNOWN | Penjualan | Alokasi DP customer FIFO + sync settlement | SalesTest::dp_allocation_fifo, dp_settlement_journal_balanced lulus |
| `app/Services/SalesPaymentService.php` | UNKNOWN | Penjualan | Pembayaran penjualan + alokasi invoice | SalesTest lulus |
| `app/Services/CommissionService.php` | UNKNOWN | Penjualan/Komisi | Komisi config-driven, null jika config tidak lengkap (BLOCKED) | Test suite lulus; tidak ada test config lengkap |
| `app/Services/PointService.php` | UNKNOWN | Penjualan/Point | earn/redeem/reverse point; redeem BLOCKED jika kurs belum diatur | Test suite lulus; redeem sukses belum diuji (BLOCKED) |
| `app/Services/ReportService.php` | UNKNOWN | Laporan | Trial balance, GL, IS, BS, aging, ledger per customer bcmath | ReportsTest lulus |
| `app/Services/JournalService.php` | UNKNOWN | Akuntansi | Posting/reversal, period closed guard, idempotency | AccountingTest lulus |
| `app/Http/Controllers/Sales/SalesInvoiceController.php` | UNKNOWN (bagian sebelumnya) | Penjualan | COGS aktual, credit limit, points guard, DP/credit settlement, komisi | SalesTest lulus; linkage SO ditambahkan tahap ini |
| `app/Http/Controllers/Sales/SalesReturnController.php` | UNKNOWN (dipisah/diperbaiki) | Penjualan | Retur berbasis item invoice, origin cost reverse, credit memo, refund | SalesTest lulus; linkage invoice item ditambahkan tahap ini |
| `app/Http/Controllers/Purchases/PurchaseReturnController.php` | CREATED (dipisah ke file sendiri, tahap sebelumnya) | Pembelian | PSR-4 controller terpisah; retur pembelian + pajak proporsional + jurnal | PurchasingTest lulus; linkage purchase item ditambahkan tahap ini |
| `app/Http/Controllers/Purchases/PurchaseController.php` | UNKNOWN (bagian sebelumnya) | Pembelian | Redirect benar, DP allocation + sync settlement | PurchasingTest lulus; linkage PO ditambahkan tahap ini |
| `app/Http/Controllers/Purchases/SupplierPaymentController.php` | UNKNOWN (bagian sebelumnya) | Pembelian | Perbaikan class + pemanggilan `PurchaseService::createPayment` | PurchasingTest::supplier_payment_reduces_ap lulus |
| `app/Http/Controllers/Purchases/PurchaseOrderController.php` | UNKNOWN (bagian sebelumnya) | Pembelian | Cancel guard; destroy ditolak (tahap ini) | Test suite lulus |
| `app/Http/Controllers/Sales/SalesOrderController.php` | UNKNOWN (bagian sebelumnya) | Penjualan | Cancel guard; destroy ditolak (tahap ini) | Test suite lulus |
| `app/Http/Controllers/Inventory/StockController.php` | UNKNOWN | Inventory | Idempotency per baris, transfer + serial, opname + jurnal, tolak non-inventory | InventoryTest lulus |
| `app/Http/Controllers/ProcessData/PeriodController.php` | UNKNOWN | Proses Data | Bulanan berurutan/idempotent, tahunan validasi snapshot, reprocess, closing BLOCKED | PeriodTest lulus |
| `app/Http/Controllers/Reports/ReportController.php` | UNKNOWN | Laporan | Laporan + export CSV 7 tipe | ReportsTest lulus |
| `app/Http/Controllers/Settings/SettingsController.php` | UNKNOWN | Pengaturan | Validasi upload logo/background | Test suite lulus; tidak ada test khusus |
| `app/Models/Supplier.php` | UNKNOWN | Master | `outstandingBalance` bc loop | Test suite lulus; tidak ada test khusus |
| `database/seeders/DatabaseSeeder.php` | UNKNOWN | Seeder | Tambah akun/mapping baru (1151, 2131, 2132, 6113) + mapping DP/credit/points/refund | Test suite lulus (seed setiap test) |
| `resources/js/app.tsx` dan 9 file TS terkait | UNKNOWN (diperbaiki) | Frontend | Fix Inertia `ResolvedComponent` dan error TypeScript | `npx tsc --noEmit` 0 error, build sukses |
| `docs/initial-audit.md` | UNKNOWN (sudah ada) | Dokumentasi | Audit awal sebelum perbaikan | Review dokumen |

## Catatan

- Tidak ada migration/schema baru yang ditambahkan pada tahap ini; `TestCase` test menjalankan `migrate:fresh` pada DB test `ipos_web_v2_test` (disposable).
- Tidak ada commit/push karena bukan git repo dan tidak diminta.
- DB dev `ipos_web_v2_dev` tidak diubah (read-only).

## Fix gambar item, backup & hardening (2026-12-18)

| Path | Tipe | Modul | Alasan | Dampak | Verifikasi |
|---|---|---|---|---|---|
| `public/storage` | CREATED (junction) | Master/Item | Symlink storage belum ada → `/storage/items/*` 404 (root cause foto broken) | Foto item existing dapat diakses | `php artisan storage:link`; uji HTTP `php -S` 2 foto → 200 `image/jpeg` |
| `app/Http/Controllers/Master/ItemController.php` | MODIFIED | Master/Item | Update menghapus foto lama sebelum upload baru | Upload baru dalam transaksi; hapus file lama setelah commit hanya jika path berubah | `MasterDataTest::test_item_image_upload_replace_and_keep_existing` lulus |
| `resources/js/Components/ui.tsx` | MODIFIED | Design System | Belum ada fallback gambar gagal muat | Tambah `ItemPhoto`: URL `/storage/...` atau absolut, reset error saat src berubah, placeholder `ImageOff` | `npx tsc --noEmit` 0 error; build sukses |
| `resources/js/Pages/Master/Items.tsx` | MODIFIED | Master/Item UI | Broken icon saat foto gagal dimuat | Thumbnail pakai `ItemPhoto` (object-cover, ring) | tsc + build sukses |
| `resources/js/Pages/Master/ItemDetail.tsx` | MODIFIED | Master/Item UI | Belum ada placeholder saat item tanpa foto | Foto detail pakai `ItemPhoto` (object-contain/cover, placeholder) | tsc + build sukses |
| `app/Services/BackupService.php` | MODIFIED | Pengaturan/Backup | Syntax error `$yield "..."` dari rewrite sebelumnya; memory memuat per tabel | Generator `yield` benar + `cursor()` streaming per baris | `php -l` lulus; test backup lulus |
| `app/Http/Controllers/Settings/BackupController.php` | MODIFIED | Pengaturan/Backup | Kurang closing brace; `restore()` hilang saat rewrite | Pulihkan `restore()` (authorize `settings.backup`, validasi confirm, tolak permanen) | `php -l` lulus; ReportsTest + AccessControlTest lulus |
| `tests/Feature/Reports/ReportsTest.php` | MODIFIED | Testing | Response streaming dibaca `getContent()` | Pakai `streamedContent()` | Test backup lulus |
| `tests/Feature/Settings/AccessControlTest.php` | MODIFIED | Testing | Response streaming dibaca `getContent()` | Pakai `streamedContent()` | 9 test lulus |
| `tests/Feature/Master/MasterDataTest.php` | MODIFIED | Testing | Belum ada bukti upload/ganti foto item | Tambah `test_item_image_upload_replace_and_keep_existing` (upload, keep, replace + hapus lama, props index/detail) | 1 test (33 assertions) lulus |
| `resources/js/lib/utils.ts` | MODIFIED | Frontend/Utils | Tanggal UTC dapat bergeser | Tambah `todayLocal()` (`toLocaleDateString('sv-SE')`); penggantian 17 pemakaian lama masih pending | tsc + build sukses |
| `app/Http/Controllers/Auth/AuthenticatedSessionController.php` | MODIFIED | Auth | Login tanpa rate limit | RateLimiter 5/60s per email+IP; lookup tunggal + `Hash::check` + `is_active` | php -l lulus; suite login lulus |
| `app/Http/Requests/Sales/StoreSalesInvoiceRequest.php` | CREATED | Penjualan | Validasi store belum terpusat | authorize channel `sales.pos`/`sales.create` + rules lengkap | php -l lulus; SalesTest + SalesPosPermissionTest lulus |
| `app/Http/Controllers/Sales/SalesInvoiceController.php` | MODIFIED | Penjualan | Pakai Form Request | `store(StoreSalesInvoiceRequest)` + `validated()` | SalesTest lulus |
| `app/Services/StockService.php` | MODIFIED | Inventory | `balance()` loop PHP seluruh baris | `sum('qty_base')` + `bcadd` | php -l lulus; suite lulus |
| `app/Services/DocumentNumberService.php` | MODIFIED | Penjualan/Nomor | Race nomor dokumen | Retry duplicate key + re-fetch `lockForUpdate` | php -l lulus; suite lulus |
| `public/build/**` | GENERATED | Frontend build | Build ulang setelah perubahan TSX | `manifest.json`, `assets/app-CEC-7ReW.js` (667.18 kB), `assets/app-CsCl_Qpo.css` (82.08 kB) | Build sukses 2926 modules, 17.21s; warning chunk >500 kB pre-existing |
| `docs/bug-and-error-log.md`, `docs/file-change-log.md` | MODIFIED | Dokumentasi | Catat fix gambar item, backup, hardening, hasil verifikasi | Handoff terbaru | Review dokumen |

Catatan verifikasi 2026-12-18:
- DB dev hanya dibaca (`Item::whereNotNull('image_path')`: 2 item `ITM001` & `SRV001`, file `storage/app/public/items/*.jpg` ada) — tidak ada perubahan data dev.
- Tidak ada foto existing yang dihapus; `Storage::fake('public')` dipakai di test.
- Total 120 test; suite dijalankan split karena timeout shell 600s dan seluruh kelas lulus (termasuk ReportsTest, AccessControlTest, MasterDataTest, SalesTest, SalespersonSlotTest).
- Pending: penggantian 17 pemakaian `new Date().toISOString().slice(0, 10)` ke `todayLocal()`.
