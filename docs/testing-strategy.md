# Testing Strategy - iPOS Web V2

## Prinsip

- Test hanya berjalan pada database test terisolasi `ipos_web_v2_test` di environment `testing`.
- Guard di `tests/TestCase.php`:
  - `app()->environment() === 'testing'`
  - nama database berawalan `ipos_web_v2_`
  - nama database berakhiran `_test`
  - jika tidak terpenuhi, test langsung gagal (tidak ada fallback ke DB dev).
- `migrate:fresh` hanya dijalankan sekali per proses test pada DB test; test berikutnya me-truncate semua tabel kecuali `migrations`.
- Test memakai `DatabaseSeeder` untuk akun, mapping, role, user, master contoh. Database test disposable; DB dev tidak boleh disentuh.

## Perintah

```powershell
D:\xampp\php\php.exe artisan test
npx tsc --noEmit
D:\xampp\php\php.exe -l app\Path\File.php
```

Lint seluruh file PHP yang diubah dengan `php -l` sebelum test.

## Cakupan test saat ini (117 test)

### Unit
- `tests/Unit/ExampleTest.php`: sanity test.

### Feature - Auth/Keamanan
- guest diarahkan ke login; halaman login render.
- `AccessControlTest`: superadmin create/promote/demote + proteksi superadmin terakhir; izin `settings.users`, `settings.backup` (download/restore); manajemen user.
- `DashboardAccessTest`: redirect kasir, penyembunyian data keuangan/low-stock tanpa izin, 403 tanpa izin.

### Feature - Master
- konversi multi satuan; service item tidak mengelola stok; multi diskon sekuensial; price level resolution; CRUD item via HTTP; kasir tidak boleh manage master/settings.
- `MasterInventoryImportTest`: validasi customer & customer group update/deactivate; update item preserve/clear relasi via flag; validasi serial stok/opname/transfer; import CSV/XLSX preview error/header/duplikat, perform skip duplikat, XLSX valid terbaca.

### Feature - Purchases
- PO tidak menambah stok; purchase posted menambah stok + AP; pembayaran supplier mengurangi AP; DP tidak mengurangi nilai barang; retur melebihi qty ditolak; pembelian dari PO wajib `purchase_order_item_id` + derive PO + update `received_qty_base`/status; retur dari pembelian wajib `purchase_item_id` + derive `purchase_id`.
- `PurchaseReturnSerialTest`: validasi serial retur pembelian.

### Feature - Sales
- SO tidak mengurangi stok; penjualan backoffice membuat AR + COGS + mengurangi stok; pembayaran parsial; alokasi DP FIFO; stok kurang ditolak; maksimal 4 sales; retur melebihi qty ditolak; POS + reprint tidak menggandakan dokumen; retur credit memo membuat CustomerCredit + restore stok + trial balance seimbang; settlement DP jurnal seimbang; invoice dari SO wajib `sales_order_item_id` + derive SO/customer + validasi item/status; retur dari invoice wajib `sales_invoice_item_id`; POS quote = total invoice tersimpan; login kasir → `/sales/pos`, akses terbatas (403 untuk settings/accounting/reports/purchases), retry POS idempotent tetap 1 invoice; retur kumulatif 2 + 2 (ditolak) + 1 = qty penuh dan nilai tepat.
- `SalesReturnSerialTest`: serial retur valid, duplikat/jumlah/sumber asing ditolak tanpa efek samping, retur serial dua kali ditolak, retur standalone item serial ditolak.
- `SalesPosPermissionTest`: `sales.pos` saja bisa POS tapi tidak backoffice; `sales.create` saja tidak bisa POS.
- `SalesPaymentAllocationTest`: auto FIFO hanya invoice pelanggan sama; tolak lintas pelanggan/campuran; izin `sales.create`; tolak auto payment > total outstanding / tanpa invoice; alokasi eksplisit wajib total == amount; tolak alokasi > outstanding tanpa efek samping.
- `CreditLimitPointTest`: credit limit tolak > limit tanpa efek samping, exposure menghitung outstanding posted, invoice lunas tidak konsumsi limit; redeem point BLOCKED tanpa kurs, nilai > sisa tagihan ditolak, saldo kurang ditolak, redeem configured (500/point) kurangi saldo & outstanding + catat transaksi.
- `CommissionServiceTest`: config kosong/tidak lengkap/invalid → null; basis excl/incl tax; share_percent; shares multi-sales; share invalid → null.
- `SalespersonSlotTest`: map keyed slot invoice (slot 2 & 4), list fallback (1,2), key di luar 1-4 ditolak (invoice & order), keyed slot order dipertahankan.

### Feature - Inventory
- FIFO mengonsumsi layer tertua; stok negatif ditolak default; item jasa tanpa movement; stok awal + kartu stok; stock in/out HTTP + konversi satuan per baris (DUS factor 12 → qty_base 12/24); transfer seimbang.

### Feature - Accounting
- jurnal tidak seimbang ditolak; jurnal penjualan seimbang; idempotency jurnal tidak dobel; transfer kas tanpa revenue; periode closed memblokir posting.
- `AccountingHardeningTest`: akun direferensikan tak bisa dinonaktifkan/hapus; mapping butuh `accounting.update`; transfer akun sama ditolak; opening nol/duplikat ditolak; `GET periods` tanpa efek samping; urutan bulanan ketat; reprocess butuh periode closed.

### Feature - Process Data
- proses bulanan berurutan; idempotent bulanan; tahunan wajib 12 bulan closed.

### Feature - Reports
- seluruh halaman laporan render; trial balance seimbang setelah penjualan; export CSV trial balance + sales per customer + tipe tak dikenal 404; backup download SQL penuh berisi schema/data dan restore web ditolak.
- `ReportEdgeTest`: boundary bucket aging AR (current, 1-30, 31-60, 61-90, >90; draft & lunas diabaikan); trial balance & balance sheet memasukkan opening balance dan tetap seimbang; income statement tidak memasukkan opening.

## Hasil verifikasi terakhir

- `php vendor/bin/phpunit` (sequential): **117 passed (656 assertions)**, 0 failed, 05:58 (2026-12-17), MySQL `ipos_web_v2_test`.
- `npx tsc --noEmit`: 0 error (setelah gating izin tombol Proses di `Periods.tsx`).
- `npm run build`: sukses (vite v7.3.8, 2926 modules, 10.49s; app JS `app-h_VhdBMd.js` 666.39 kB / gzip 175.34 kB, CSS `app-CsCl_Qpo.css` 82.08 kB; warning chunk >500 kB pre-existing).
- `php artisan route:list --except-vendor`: 129 route (134 total termasuk vendor), tanpa error resolusi.
- `php -l` seluruh file PHP yang diubah: tidak ada syntax error.
- Rincian lengkap ada di `testing-results.md`.

## Checklist cakupan pengujian

- [x] Unit/feature dasar auth, master, purchasing, sales, inventory, accounting, process data, reports.
- [x] Hardening akses: superadmin, backup/settings, dashboard, permission POS vs backoffice, isolasi pembayaran lintas pelanggan.
- [x] CRUD gap: hapus akun + guard referensi, transfer akun sama, opening balance, GET period tanpa efek samping, customer group, item update preserve relasi, import CSV/XLSX.
- [x] Serial number: penjualan/pembelian/retur/stok/transfer/opname.
- [x] Slot salesperson (map keyed 1-4) dan konversi satuan per baris Stock In/Out/Transfer.
- [x] Credit limit (tolak/terima, exposure, invoice lunas).
- [x] Redeem point: BLOCKED tanpa kurs, > sisa tagihan, saldo kurang, kurs configured.
- [x] Komisi config-driven: basis excl/incl tax, rate, share_percent, shares multi-sales, config invalid → null.
- [x] Aging boundary (current/1-30/31-60/61-90/>90) dan opening balance di trial balance/balance sheet.
- [x] Retur bertahap/kumulatif (qty & nilai) dan guard pembayaran piutang (overpayment/alokasi).
- [x] Gating izin UI: tombol Proses Bulanan/Tahunan/Proses Ulang di `Periods.tsx` hanya tampil dengan `accounting.update`.
- [ ] E2E browser/Playwright/Cypress + validasi visual responsif 360/390/768/1366/1440px.
- [ ] Uji concurrency request paralel nyata (stok terakhir, nomor dokumen, pembayaran bersamaan).
- [ ] Restore dump end-to-end ke DB disposable terpisah `ipos_web_v2_restore_test` (butuh izin pembuatan DB).
- [ ] Smoke test browser 8 modul (termasuk login kasir → POS → bayar → struk), cek console/network, verifikasi visual PDF receipt/quotation/barcode.
- [ ] Approval opname / void dokumen posted (BLOCKED, butuh desain pemilik).
