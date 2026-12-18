# Implementation Progress - iPOS Web V2

Tanggal: 2026-12-17. Status keseluruhan: **PARTIAL - inti operasional berjalan dan terverifikasi; aturan BLOCKED dan fitur EXTENSION belum dapat diselesaikan tanpa keputusan pemilik.**

## Ringkasan kemajuan

- Backend inti (master, pembelian, penjualan, inventory FIFO, akuntansi accrual, proses periode, laporan, backup dump, import, settings) terimplementasi dan teruji.
- Frontend React/Inertia 8 kelompok menu + Auth memakai design system baru (layout sidebar/topbar/mobile drawer, komponen `ui.tsx`, `LineEditor`, `ReportFilters`, `SimpleCrud`), TypeScript check bersih, build produksi sukses; belum ada E2E browser.
- Mode Kasir POS di-hardening: preview total dari backend (`POST /sales/pos/quote`), barcode Enter, pilihan gudang/pajak, 5 metode bayar + bank/referensi, kembalian/sisa piutang, idempotency key stabil, flash sukses + tombol transaksi baru.
- Login kasir terverifikasi: role `kasir` + user `kasir@ipos.local` ada di seeder dan DB dev (read-only check); login `/login` mengarahkan kasir ke `/sales/pos`; sidebar difilter berdasarkan permission.
- Verifikasi terakhir (2026-12-17, setelah hardening keamanan + CRUD Phase 2 + fix slot salesperson/satuan per baris + tahap test coverage): **117 test otomatis lulus (656 assertions)**, `npx tsc --noEmit` 0 error, `npm run build` sukses (2926 modules, app JS `app-Co4SA7_a.js` 666.14 kB / CSS `app-CsCl_Qpo.css` 82.08 kB), 129 route non-vendor ter-resolve (134 total termasuk route vendor Inertia devtools), audit 92 literal URL frontend semuanya cocok dengan route terdaftar.
- Linkage dokumen turunan diperketat: pembelian dari PO, invoice dari SO, retur pembelian, dan retur penjualan wajib membawa ID baris dokumen asal; header diturunkan dari baris bila tidak dikirim.
- Dokumentasi wajib tersedia: `implementation-progress.md` (dokumen ini), `file-change-log.md`, `bug-and-error-log.md`, `testing-results.md`, ditambah dokumen audit/aturan/arsitektur/cakupan/batasan.

## Status per kelompok menu

| No | Menu | Status | Label dominan | Catatan |
|---|---|---|---|---|
| 1 | Master Data | PARTIAL | CORE_VERIFIED / BLOCKED | CRUD inti verified; aturan point & wilayah EXTENSION/BLOCKED |
| 2 | Pembelian | DONE | CORE_UPDATE_VERIFIED | PO, invoice, DP, payment, retur, price history; linkage PO/purchase item diuji |
| 3 | Penjualan | PARTIAL | CORE_UPDATE_VERIFIED / BLOCKED | Inti penjualan/retur/DP/payment/credit verified; linkage SO/invoice item diuji; POS + quote + kasir login terverifikasi; void dokumen & redeem point rules BLOCKED |
| 4 | Inventory | PARTIAL | CORE_VERIFIED | FIFO/transfer/opname/serial verified; approval opname & rak/bin EXTENSION |
| 5 | Akuntansi | PARTIAL | CORE_VERIFIED / BLOCKED | COA, mapping, jurnal, kas, opening, integrasi verified; closing laba ditahan & Coretax BLOCKED |
| 6 | Proses Data | DONE | CORE_VERIFIED | Bulanan/tahunan/reprocess + audit verified; closing entry BLOCKED |
| 7 | Laporan | PARTIAL | CORE_VERIFIED | Data & export CSV verified; seluruh 6 halaman Reports sudah memakai komponen/tabel/export baru; tanpa E2E browser |
| 8 | Pengaturan | PARTIAL | CORE_VERIFIED | Profil, user/role, pajak, import, backup dump SQL verified; restore web dinonaktifkan |

## Pekerjaan selesai pada tahap audit ini

- Blocker frontend/build: perbaikan `resources/js/app.tsx` dan error TypeScript; `npx tsc --noEmit` bersih.
- Blocker backend: `PurchaseController` redirect, `SupplierPaymentController`, `PurchaseReturnController` PSR-4, model `Supplier`, validasi upload `SettingsController`.
- Akuntansi dan persediaan: integrasi jurnal seluruh transaksi, FIFO layer + restorasi cost retur, settlement DP/credit idempotent, lock + idempotency key.
- Pembelian/penjualan: DP, pembayaran, credit limit, retur, cancel guard PO/SO; perbaikan linkage baris dokumen asal (PO item, SO item, purchase item, sales invoice item).
- Laporan/proses data: ReportService bcmath, aging, ledger AR/AP, per customer, export CSV 7 tipe; period bulanan/tahunan/reprocess.
- Backup/pengaturan: dump SQL penuh via `BackupService`; restore web selalu ditolak dengan prosedur manual DB terpisah; import divalidasi + audit; label UI backup dikoreksi menjadi "Unduh Backup SQL Penuh"; hint kredensial demo dihapus dari halaman login.
- Dokumentasi: 8 dokumen awal diperbarui/dibuat + 4 dokumen wajib tambahan.

## UI/UX final pass (2026-12-16)

- Design system global `resources/js/Components/ui.tsx` dan tema `resources/css/app.css`; `ConfirmProvider/useConfirm` menggantikan seluruh `confirm()` native; `Pagination` mempertahankan query filter; `Flash` membaca shared prop; `Btn` mendukung loading/disabled double-click guard.
- Layout `AppLayout` baru: sidebar dark collapsible + search menu, drawer mobile, topbar breadcrumb + user chip + logout; `AuthLayout`/`Login` dirapikan.
- Semua halaman di-upgrade: `Crud.tsx` (SimpleCrud dipakai 9 halaman Master/Akuntansi), `LineEditor.tsx` (dipindah dari halaman PO, linkage dokumen asal dipertahankan), `StockDoc.tsx` (+ riwayat dokumen dari props `stockIns`/`stockOuts`/`transfers`), POS, seluruh halaman Sales/Purchases, Master Items/ItemDetail/CustomerGroups/PointSettings, Inventory Opnames/Balances/StockCard/Serials/Movements, Accounting Journals/Cash/Mappings/Openings, Reports (via `ReportFilters` + export CSV), ProcessData Periods/PeriodPreview, Settings Index/Import, Dashboard.
- `Master/Items.tsx` kini punya modal edit (PUT `/master/items/{id}`) selain tambah/nonaktifkan/barcode; `ItemController@index` memuat relasi `conversions/prices/discountTiers`, update relasi hanya dilakukan bila flag manage dikirim sehingga relasi tidak terhapus tanpa sengaja (diuji `MasterInventoryImportTest::item_update_preserves_relations_without_manage_flag_and_clears_with_flag`).
- Tidak ada perubahan backend/controller pada pass ini; seluruh payload dan business logic dipertahankan.

## Mode Kasir & login kasir (2026-12-16)

- Role & akun: seeder membuat permission `sales.pos`, role `kasir` (`master.view`, `sales.view`, `sales.pos`, `sales.create`, `inventory.view`), user `kasir@ipos.local` (aktif). Verifikasi read-only DB dev: role `kasir`, `admin`, `staff`, `superadmin` ada; user `kasir@ipos.local` aktif dengan role/perm di atas; password demo seed cocok. Tidak ada akun dibuat/diubah di DB dev.
- Login: halaman sama `/login`; setelah login, user dengan `sales.pos` tanpa `reports.view`/`accounting.view` diarahkan ke `/sales/pos`; `/dashboard` untuk user tersebut dialihkan ke POS agar statistik keuangan tidak terekspos. Admin/superadmin/staff tetap ke dashboard.
- Permission UI: sidebar `AppLayout` hanya menampilkan menu yang izinnya dimiliki (Master view, Penjualan, Persediaan, dst.); menu Pengaturan/Point hanya dengan `settings.manage`, Akuntansi/Proses Data dengan `accounting.view`, Laporan dengan `reports.view`. Kasir tidak melihat menu yang akan 403.
- POS: total dihitung backend lewat helper yang sama dengan posting (`lineAmounts`) sehingga diskon tier/period/customer group + pajak konsisten; input uang diperlakukan sebagai uang diterima (kelebihan = kembalian, kekurangan = sisa piutang); idempotency key stabil per intent; metode bayar `cash/card/bank_transfer/e_money/other`; gudang, pajak, serial, referensi/bank tersedia; flash sukses + tombol "Transaksi Baru" di detail invoice POS.
- User Management: menu Pengaturan → form "User & Role" dapat membuat user baru dengan role `kasir` (butuh permission `settings.manage`).

## Hardening keamanan, CRUD Phase 2 & verifikasi lanjutan (2026-12-17)

- Phase 1 (6 HIGH findings) terverifikasi terimplementasi + teruji: SettingsController membatasi create/promote/ubah role `superadmin` + proteksi superadmin terakhir (`manage-superadmin`, `AccessControlTest` 9 test); BackupController wajib `settings.backup` untuk download & restore (restore web tetap ditolak, `AccessControlTest`); DashboardController memfilter data keuangan/low-stock sesuai permission + redirect kasir ke POS (`DashboardAccessTest` 5 test); SalesPaymentService menolak alokasi lintas pelanggan/derive customer (`SalesPaymentAllocationTest` 5 test); SalesInvoiceController memisahkan permission `sales.pos` vs `sales.create` (`SalesPosPermissionTest` 2 test); StockService memvalidasi serial: duplikat, jumlah vs qty base, sumber item bukan serial, serial bukan milik gudang/penjualan salah, retur serial (`SalesReturnSerialTest` 4 test, `PurchaseReturnSerialTest` 3 test).
- Phase 2 CRUD gap ditutup + teruji: `DELETE /accounting/accounts/{account}` + blokir nonaktifkan akun yang direferensikan jurnal/mapping/saldo awal (`AccountingHardeningTest` 7 test); transfer kas ke akun sama ditolak; opening balance menolak nol di kedua sisi & duplikat akun; `GET /process-data/periods` tidak lagi membuat baris periode (firstOrCreate hanya di proses bulanan); reprocess wajib periode closed; CustomerGroup CRUD (`storeGroup/updateGroup/destroyGroup`), validasi customer & update/deactivate group (`MasterInventoryImportTest` 9 test); Item update preserve relasi; Import CSV/XLSX preview memvalidasi header/kolom/duplikat, perform membuat baris baru & skip duplikat, upload XLSX valid terbaca; serial stock opname/transfer tervalidasi.
- Phase 3 fix + verifikasi frontend (2026-12-17): slot salesperson tidak lagi bergeser saat slot dikosongkan — frontend `Invoices.tsx`/`Orders.tsx` mengirim map keyed slot 1-4, backend `SalesInvoiceController`/`SalesOrderController` memakai key sebagai slot (tetap kompatibel list lama; key di luar 1-4 ditolak) — `SalespersonSlotTest` 5 test. Satuan per baris kini dapat dipilih di Stock In/Out/Transfer: `StockDoc.tsx` meneruskan `units` ke `LinesEditor`, `StockController` mengirim props `units`, wrapper `StockIns/StockOuts/Transfers` meneruskan `units`; konversi qty/unit cost per baris diuji HTTP (`InventoryTest::test_stock_in_and_out_http_use_line_unit_conversion`). Audit 92 URL literal frontend: semua cocok dengan route backend; tombol aksi mengandalkan otorisasi backend (pola existing).
- Tahap test coverage lanjutan (2026-12-17): `CreditLimitPointTest` 7 test (credit limit tolak/terima + exposure, redeem BLOCKED/>sisa/saldo kurang/configured), `CommissionServiceTest` 5 test (formula config-driven & null), `ReportEdgeTest` 2 test (boundary aging & opening balance di trial balance/neraca), `SalesPaymentAllocationTest` +4 test (auto > total outstanding ditolak, tanpa invoice ditolak, alokasi eksplisit != amount ditolak, alokasi > outstanding ditolak), `SalesTest::cumulative_returns_cannot_exceed_sold_quantity` (retur bertahap 3 qty, over-return ditolak). Bug ditemukan & diperbaiki: BUG-038 (guard pembayaran), BUG-039 (`balanceSheet` masukkan opening balance), BUG-040 (pembulatan retur bertahap). Total 117 passed (656 assertions).
- Gating izin UI (2026-12-17): `ProcessData/Periods.tsx` menyembunyikan tombol Proses Bulanan/Tahunan/Proses Ulang bila user tidak punya `accounting.update` (props shared `auth.user.permissions`); Preview tetap tampil untuk `accounting.view`. Verifikasi `npx tsc --noEmit` 0 error + `npm run build` sukses (2926 modules, 10.49s; app JS `app-h_VhdBMd.js` 666.39 kB / gzip 175.34 kB, CSS `app-CsCl_Qpo.css` 82.08 kB).
- Verifikasi frontend: `npx tsc --noEmit` 0 error; `npm run build` sukses (2926 modules, 10.49s; app JS `app-h_VhdBMd.js` 666.39 kB / CSS `app-CsCl_Qpo.css` 82.08 kB; warning chunk >500 kB tetap ada, bukan error). Test suite penuh sequential: 117 passed (656 assertions), 05:58.

## Pekerjaan tersisa / belum dapat diselesaikan

- BLOCKED (butuh keputusan pemilik): aturan point (rasio/expiry/refund/pembulatan/pajak), formula default/multi-sales komisi di luar config, format XML Coretax/e-Faktur, closing entry laba ditahan, workflow approval opname & void/reversal dokumen, settlement credit memo lanjutan.
- EXTENSION (belum dibuat): Assembly/BOM, Delivery Order, BG/Cek, Trade-in, wilayah administrasi/sandi, customer credit ledger UI, audit log UI, rak/bin; konsinyasi NOT_IN_SCOPE.
- Gap pengujian: E2E browser/responsif visual, uji concurrency request paralel, restore end-to-end ke DB terpisah, dan uji perangkat keras POS (printer/cash drawer) yang masih EXTENSION. Cabang negatif lanjutan (credit limit, point redeem, aging boundary, opening balance, komisi config, retur kumulatif, guard pembayaran) sudah teruji otomatis; import item & validasi serial sudah teruji.
- Catatan test: test wajib dijalankan sequential (satu proses) — run paralel berebut `migrate:fresh` di DB test bersama dan menghasilkan error palsu `Table 'users' already exists` / `migrations doesn't exist`.
- Operasional: DB dev lama perlu mapping/akun baru via seeder idempotent atau menu Accounting Mappings sebelum memakai DP/credit/points/refund; `composer dump-autoload` hang di environment ini; `README.md`/`.env.example` masih default (panduan menjalankan ada di laporan final).

## Bukti verifikasi

Lihat `testing-results.md` untuk perintah, environment, jumlah test, keterbatasan, dan rincian hasil. Lihat `bug-and-error-log.md` untuk daftar bug dan status perbaikannya. Lihat `file-change-log.md` untuk daftar perubahan file.
