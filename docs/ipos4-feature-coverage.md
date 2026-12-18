# iPOS 4 Feature Coverage Matrix - iPOS Web V2

Tanggal audit: 2026-12-16. Sumber referensi: R1-R5 (lihat bagian Referensi di bawah).
Label bukti: `CORE_VERIFIED` (kode + test otomatis lulus), `CORE_UPDATE_VERIFIED` (kode + verifikasi ulang setelah perubahan), `PROJECT_DESIGN` (desain/arsitektur V2 yang disepakati), `EXTENSION` (fitur di luar cakupan inti / butuh aturan tambahan), `UNVERIFIED` (belum diuji/belum ada bukti cukup), `BLOCKED` (menunggu aturan bisnis dari pemilik).
Status: `DONE`, `PARTIAL`, `GAP`, `BUG`, `BLOCKED`, `NOT_IN_SCOPE`.

Catatan umum verifikasi: seluruh route memakai middleware `auth` + Spatie permission; backend diverifikasi dengan PHPUnit pada database test terisolasi (`ipos_web_v2_test`) — **117 test/656 assertions lulus** (2026-12-17; sebelumnya 98/515 dan 48/178 setelah POS/kasir). Frontend TypeScript lulus `npx tsc --noEmit` dan build produksi sukses; audit 92 URL literal frontend cocok dengan route; belum ada pengujian browser E2E. UI halaman Reports belum memuat seluruh metrik lanjutan, tetapi data dan export tersedia.

## 1. Master Data

| Fitur | Referensi | Status | Label | Bukti / Catatan |
|---|---|---|---|---|
| CRUD Brand, Category, Unit (+ konversi multi satuan), Warehouse, Bank | R1/R2 | DONE | CORE_VERIFIED | `Master/*Controller`, `MasterDataTest::unit_conversion_multi_satuan` |
| Supplier & Customer (+ Customer Group diskon) | R1 | DONE | CORE_UPDATE_VERIFIED | `SupplierController`, `CustomerController`; CRUD customer group (store/update/destroy) + validasi customer (`MasterInventoryImportTest`); `Supplier::outstandingBalance` bcmath |
| Salesperson (maks 4 per transaksi, config komisi) | R1/R4 | DONE | CORE_UPDATE_VERIFIED | `SalespersonController`, validasi 4 sales di invoice; slot 1-4 dipertahankan saat slot dikosongkan (`SalespersonSlotTest`) |
| Item: INV/SRV/NON-INV/ASM, multi satuan, tier discount, period discount, price level, barcode | R1/R2/R4 | DONE | CORE_UPDATE_VERIFIED | `ItemController`, `ItemDetail`, `MasterDataTest::multi_discount_chain`, `price_level_resolution`; update item preserve relasi tanpa flag/clear dengan flag + index memuat relasi (`MasterInventoryImportTest`) |
| Item barcode print | R1 | DONE | CORE_VERIFIED | route `master.items.barcode` |
| Point setting (config tersimpan) | R4 | PARTIAL | BLOCKED | UI + simpan config ada; rasio/expiry/refund/pembulatan point `BLOCKED` (tidak dikarang) |
| Logo/background perusahaan upload | PROJECT_DESIGN | DONE | CORE_UPDATE_VERIFIED | `SettingsController` validasi image + hapus dari payload data |
| Wilayah (provinsi/kota/kecamatan), sandi/kata kunci | R1 | GAP | EXTENSION | Tidak diimplementasikan (di luar prioritas inti, aturan belum tersedia) |

## 2. Pembelian

| Fitur | Referensi | Status | Label | Bukti / Catatan |
|---|---|---|---|---|
| Purchase Order: buat, lihat, batal (cancel), tidak menambah stok | R1/R2 | DONE | CORE_VERIFIED | `PurchasingTest::po_does_not_add_stock`; cancel guard status `open` tanpa purchase/payment posted |
| Hapus permanen PO | PROJECT_DESIGN | DONE | CORE_UPDATE_VERIFIED | `destroy` menolak hard delete, arahkan ke cancel |
| Purchase Invoice dari PO / manual: stok masuk FIFO, AP, PPN masukan | R1/R2 | DONE | CORE_UPDATE_VERIFIED | `PurchasingTest::purchase_posts_stock_and_ap`, `purchase_from_po_requires_po_item_link_and_derives_po`; linkage baris PO wajib |
| DP pembelian / uang muka supplier + alokasi FIFO ke invoice | R1/R4 | DONE | CORE_VERIFIED | `PurchasingTest::dp_does_not_reduce_goods_value`; `PurchaseService::rebuildPoAllocations`; jurnal `purchase_supplier_advance` |
| Pembayaran supplier (manual allocation + auto FIFO), mengurangi AP | R1/R2 | DONE | CORE_VERIFIED | `PurchasingTest::supplier_payment_reduces_ap`; `supplierPaymentPosted` + `syncPurchaseSettlementsForPayment` |
| Retur pembelian: validasi qty, stok keluar, kurangi AP/PPN | R1/R2 | DONE | CORE_UPDATE_VERIFIED | `PurchasingTest::purchase_return_over_qty_rejected`, `purchase_return_requires_purchase_item_link_and_derives_purchase`; `PurchaseReturnController` + `purchaseReturnPosted` |
| Price history pembelian | R1 | DONE | CORE_VERIFIED | route/controller + halaman `Purchases/PriceHistory.tsx` |
| Pengurangan hutang oleh retur pembelian di aging AP | PROJECT_DESIGN | DONE | CORE_UPDATE_VERIFIED | `ReportService::apAging` kurangi posted `PurchaseReturn` per `purchase_id` |

## 3. Penjualan

| Fitur | Referensi | Status | Label | Bukti / Catatan |
|---|---|---|---|---|
| Sales Order / quotation: tidak mengurangi stok, cetak quotation, cancel guard | R1/R2 | DONE | CORE_VERIFIED | `SalesTest::sales_order_does_not_reduce_stock`; `SalesOrderController::cancel` |
| Hapus permanen SO | PROJECT_DESIGN | DONE | CORE_UPDATE_VERIFIED | `destroy` menolak hard delete, arahkan ke cancel |
| Sales Invoice backoffice & POS: stok keluar FIFO, AR, PPN keluaran, COGS | R1/R2 | DONE | CORE_UPDATE_VERIFIED | `SalesTest::backoffice_sale_reduces_stock_and_creates_ar`, `pos_sale_and_reprint_no_double`, `invoice_from_so_requires_so_item_link_and_derives_so`; linkage baris SO wajib; grand total POS memakai helper yang sama dengan posting |
| Mode Kasir POS: scan barcode Enter, keranjang, gudang, pajak, 5 metode bayar, kembalian/sisa piutang, key idempotent stabil | R1/R2 | DONE | CORE_UPDATE_VERIFIED | `SalesTest::pos_quote_matches_stored_invoice_totals`, `pos_sale_and_reprint_no_double`; endpoint read-only `POST /sales/pos/quote`; izin POS terpisah dari backoffice (`SalesPosPermissionTest`); UI `Sales/POS.tsx`; tsc/build sukses; visual browser belum diuji |
| Login kasir & pembatasan akses UI | R1/R2 | DONE | CORE_UPDATE_VERIFIED | Seeder role `kasir` + user `kasir@ipos.local`; login `/login` mengarah ke `/sales/pos`; sidebar difilter permission; `SalesTest::kasir_login_lands_on_pos_and_permissions_are_limited`; dashboard memfilter data keuangan/low-stock (`DashboardAccessTest`) |
| Multi diskon sekuensial + customer group + period + tier | R1/R4 | DONE | CORE_VERIFIED | `MasterDataTest::multi_discount_chain`; POS quote memakai `lineAmounts()` yang sama dengan `store()` |
| Pembayaran langsung POS + cetak ulang receipt (idempotent) | R1/R2 | DONE | CORE_UPDATE_VERIFIED | `SalesInvoicePayment`, key idempotency stabil; `SalesTest::pos_sale_and_reprint_no_double`, `kasir_login_lands_on_pos_and_permissions_are_limited` |
| DP pelanggan / order payment + alokasi FIFO ke invoice | R1/R4 | DONE | CORE_VERIFIED | `SalesTest::dp_allocation_fifo`, `dp_settlement_journal_balanced`; jurnal customer advance |
| Sales payment (auto FIFO ke invoice posted) | R1/R2 | DONE | CORE_UPDATE_VERIFIED | `SalesTest::sales_payment_partial`; `SalesPaymentService` + `salesPaymentPosted`; auto-alokasi hanya invoice pelanggan sama, alokasi lintas pelanggan/campuran ditolak, auto > total outstanding / tanpa invoice ditolak, alokasi eksplisit wajib total == amount (`SalesPaymentAllocationTest` 9 test) |
| Credit limit check (exposure AR posted + invoice baru) | R1/R4 | DONE | CORE_VERIFIED | `SalesInvoiceController` cek exposure; teruji end-to-end: tolak > limit tanpa efek samping, hitung outstanding posted, invoice lunas tidak konsumsi limit (`CreditLimitPointTest`) |
| Retur penjualan: qty, restored FIFO cost, credit memo / refund cash-bank, reverse point, COGS reversal | R1/R2/R4 | DONE | CORE_UPDATE_VERIFIED | `SalesTest::return_over_qty_rejected`, `return_from_invoice_requires_invoice_item_link`, `return_credit_memo_restores_stock_creates_credit_and_balanced_ledger`, `cumulative_returns_cannot_exceed_sold_quantity`; validasi serial retur penjualan (`SalesReturnSerialTest`) |
| Komisi sales: config-driven basis revenue excl/incl tax, rate/share/share map | R4 | DONE | CORE_VERIFIED | `CommissionService`; teruji `CommissionServiceTest` (config invalid/kosong → null, excl/incl tax, share_percent, shares multi-sales); formula default `BLOCKED` (null) |
| Redeem point saat invoice (butuh mapping `sales_points_redeem` + `PointService::redeemValue`) | R4 | PARTIAL | BLOCKED | Guard `remainingForPoints` + jurnal expense/AR ada; teruji redeem BLOCKED tanpa kurs, nilai > sisa tagihan, saldo kurang, dan redeem configured (`CreditLimitPointTest`); aturan default nilai tukar/pajak/expiry `BLOCKED` |
| Tanda terima / print dokumen penjualan | R1 | PARTIAL | CORE_VERIFIED | Receipt & quotation route tersedia; verifikasi visual PDF belum diuji browser |
| Void/reversal dokumen penjualan (invoice posted) | R1/R4 | GAP | BLOCKED | Belum ada endpoint void/reversal dokumen transaksi; desain butuh aturan pemilik. Reversal jurnal manual tersedia |
| Modul delivery order / surat jalan | R1 | GAP | EXTENSION | Tidak dibuat (EXTENSION, di luar inti) |

## 4. Inventory / Gudang

| Fitur | Referensi | Status | Label | Bukti / Catatan |
|---|---|---|---|---|
| Saldo stok per gudang, kartu stok, mutasi | R1/R2 | DONE | CORE_VERIFIED | `InventoryTest::opening_stock_and_stock_card`, `stock_in_out_http` |
| Stock In / Stock Out manual (FIFO, idempotent per baris, satuan per baris) | R1/R2 | DONE | CORE_UPDATE_VERIFIED | `StockController`, `StockService` opts snapshot; satuan per baris via UI didukung + konversi qty biaya diuji (`InventoryTest::test_stock_in_and_out_http_use_line_unit_conversion`); validasi serial (`MasterInventoryImportTest`) |
| Transfer antar gudang (out+in, serial movement, satuan per baris) | R1/R2 | DONE | CORE_UPDATE_VERIFIED | `InventoryTest::transfer_balanced`; key per baris; validasi serial transfer (`MasterInventoryImportTest`) |
| Stock opname: hanya item inventory, posting penyesuaian + jurnal, validasi serial | R1/R2 | DONE | CORE_UPDATE_VERIFIED | `StockController::storeOpname`; `stockAdjustment('StockOpname:in/out')`; validasi serial opname (`MasterInventoryImportTest`) |
| Serial number tracking + riwayat pergerakan | R1/R2 | DONE | CORE_UPDATE_VERIFIED | `InventoryTest::fifo_consumes_oldest_layer_first`, tabel/controller serial; validasi duplikat/jumlah/sumber/retur (`MasterInventoryImportTest`, `SalesReturnSerialTest`, `PurchaseReturnSerialTest`) |
| Larangan stok negatif default | PROJECT_DESIGN | DONE | CORE_VERIFIED | `InventoryTest::negative_stock_rejected_by_default` |
| Service/non-inventory item tanpa mutasi stok | R1 | DONE | CORE_VERIFIED | `InventoryTest::service_item_no_stock_movement` |
| Approval stock opname / void dokumen stok | R4 | GAP | BLOCKED | Belum ada workflow approval; butuh desain aturan pemilik |
| Multi-lokasi rak/bin | R1 | GAP | EXTENSION | Tidak diimplementasikan |

## 5. Akuntansi

| Fitur | Referensi | Status | Label | Bukti / Catatan |
|---|---|---|---|---|
| COA (akun, tipe, normal balance, control, subledger) | R1/R2 | DONE | CORE_UPDATE_VERIFIED | `AccountController`, seeder akun template; `DELETE accounts/{account}`; akun direferensikan tidak bisa dinonaktifkan/dihapus, akun tak terpakai bisa (`AccountingHardeningTest`) |
| Account mapping (termasuk mapping baru advance/credit/points/refund) | R1/R2 | DONE | CORE_UPDATE_VERIFIED | `DatabaseSeeder` mapping; kode fail-loud `ValidationException` bila belum ada; update mapping butuh `accounting.update` (`AccountingHardeningTest`) |
| Jurnal manual balance + reverse jurnal | R1/R2 | DONE | CORE_VERIFIED | `AccountingTest::unbalanced_journal_rejected`, `journal_idempotency_no_double` |
| Kas masuk/keluar/transfer (jurnal otomatis, transfer tanpa revenue) | R1/R2 | DONE | CORE_UPDATE_VERIFIED | `AccountingTest::cash_transfer_no_revenue`; transfer ke akun sama ditolak tanpa efek samping (`AccountingHardeningTest`) |
| Saldo awal (opening balance) dipakai laporan & periode | R1/R2 | DONE | CORE_UPDATE_VERIFIED | `ReportService::openingBalances`, `PeriodController::openingAt`; tolak nol dua sisi & duplikat akun (`AccountingHardeningTest`); opening balance memengaruhi trial balance & balance sheet (`ReportEdgeTest`) |
| Integrasi jurnal pembelian/penjualan/payment/retur/DP/credit | R1/R2/R4 | DONE | CORE_VERIFIED | `AccountingIntegrationService` + test trial balance seimbang |
| Jurnal periodik tutup buku & laba ditahan | R4 | PARTIAL | BLOCKED | Tahun berjalan butuh persetujuan mapping closing entry; `processYearly` mencatat `BLOCKED_NO_APPROVED_MAPPING` tanpa jurnal |
| Laporan keuangan (trial balance, GL, income statement, balance sheet, ledger AR/AP) | R1/R2 | DONE | CORE_VERIFIED | `ReportService`, `ReportsTest::trial_balance_balanced_after_sale` |
| Coretax adapter / e-Faktur XML | R1/R4 | GAP | BLOCKED | Spesifikasi XML tidak tersedia; jurnal PPN saja yang tersedia |
| Penutupan periode terkunci (posting ditolak di periode closed) | R1/R2 | DONE | CORE_VERIFIED | `AccountingTest::closed_period_blocks_posting` |

## 6. Proses Data

| Fitur | Referensi | Status | Label | Bukti / Catatan |
|---|---|---|---|---|
| Preview periode (saldo awal, mutasi, saldo akhir) | R1/R2 | DONE | CORE_VERIFIED | `PeriodController::preview` bcmath |
| Proses bulanan berurutan + snapshot + idempotent key | R1/R2 | DONE | CORE_UPDATE_VERIFIED | `PeriodTest::monthly_sequential`, `monthly_idempotent`; urutan ketat & `GET periods` tanpa efek samping (`AccountingHardeningTest`) |
| Proses tahunan (wajib 12 bulan closed, validasi snapshot) | R1/R2 | DONE | CORE_VERIFIED | `PeriodTest::yearly_requires_12_months` |
| Mark reprocess periode target ke atas + audit log | R1/R2 | DONE | CORE_UPDATE_VERIFIED | `PeriodController::markReprocess` + audit; wajib periode closed ada (`AccountingHardeningTest`); tombol "Proses Ulang" diekspos di UI Periods |
| Closing entry laba ditahan | R4 | BLOCKED | BLOCKED | Butuh mapping akun laba ditahan yang disetujui |
| Backup full MySQL dump + restore aman | R1/R2 | PARTIAL | CORE_UPDATE_VERIFIED | `BackupService::dumpSql` full schema+data SQL; restore web dinonaktifkan, tersedia prosedur manual ke DB disposable (`architecture.md`); belum uji restore end-to-end DB terpisah |

## 7. Laporan

| Fitur | Referensi | Status | Label | Bukti / Catatan |
|---|---|---|---|---|
| Laporan master, purchasing, sales, inventory, accounting | R1/R2 | DONE | CORE_VERIFIED | `ReportsTest::reports_render` |
| Aging AR/AP akurat (overdue = asOf - due, bucket 1-30/31-60/61-90/>90) | R1/R2 | DONE | CORE_VERIFIED | `ReportService::agingBucket/arAging/apAging`; boundary bucket current/1-30/31-60/61-90/>90 + abaikan draft/lunas teruji (`ReportEdgeTest`) |
| Per pelanggan (net penjualan - retur), per item, per supplier (pembelian) | R1/R2 | DONE | CORE_VERIFIED | `customerSales`, `ReportController::sales`; UI `Reports/Sales.tsx` |
| Komisi & kartu | R4 | DONE | CORE_VERIFIED | `ReportController::sales` total bcmath |
| Export CSV 7 tipe (sales per customer/item, AR/AP aging, trial balance, GL, stock movements) | PROJECT_DESIGN | DONE | CORE_VERIFIED | `ReportsTest::report_export_csv`; route `reports.export` |
| Ledger AR/AP + tombol export di UI | PROJECT_DESIGN | DONE | CORE_UPDATE_VERIFIED | `Reports/Receivables.tsx` (per customer, aging, ledger AR/AP, tombol export CSV); tanpa mojibake |
| Drill-down UI semua metrik laporan | R1 | PARTIAL | CORE_UPDATE_VERIFIED | Props baru tersedia; UI belum menampilkan seluruh metrik lanjutan dan belum ada uji browser |
| Laporan pajak/Coretax | R1/R4 | GAP | BLOCKED | Butuh spesifikasi format |

## 8. Pengaturan

| Fitur | Referensi | Status | Label | Bukti / Catatan |
|---|---|---|---|---|
| Profil perusahaan (nama, alamat, logo, background, dll) | R1 | DONE | CORE_UPDATE_VERIFIED | `SettingsController::updateCompany`, validasi upload |
| Pengguna & role (Spatie), permission per modul; user management membuat akun kasir | R1/R2 | DONE | CORE_UPDATE_VERIFIED | `MasterDataTest::kasir_cannot_manage_master_settings`, `SalesTest::kasir_login_lands_on_pos_and_permissions_are_limited`; form Settings → User & Role memilih role `kasir`; role/permission kasir di seeder; pembatasan create/promote/ubah `superadmin` + proteksi superadmin terakhir (`AccessControlTest`) |
| Pajak (Tax effective date, rate) | R1 | DONE | CORE_VERIFIED | `SettingsController::storeTax`, `TaxService` |
| Import item (template CSV, preview CSV/Excel, perform validasi) | R1 | DONE | CORE_UPDATE_VERIFIED | `ImportController`; validasi header/kolom/harga/duplikat, perform skip duplikat, XLSX terbaca + audit (`MasterInventoryImportTest`) |
| Backup download | R1 | DONE | CORE_UPDATE_VERIFIED | `ReportsTest::backup_download_full_sql_and_restore_rejected`; wajib izin `settings.backup` (`AccessControlTest`) |
| Restore via web | R1 | PARTIAL | PROJECT_DESIGN | Sengaja dinonaktifkan; restore hanya manual ke DB disposable terpisah |
| Audit log global UI | R1 | PARTIAL | EXTENSION | `AuditService` merekam event penting; belum ada halaman daftar audit log |

## Extension / Tidak Wajib (tidak diimplementasikan)

| Fitur | Status | Label | Catatan |
|---|---|---|---|
| Assembly / BOM | GAP | EXTENSION | Belum dibuat; tipe `ASM` ada di validasi master |
| Delivery Order | GAP | EXTENSION | Belum dibuat |
| Customer credit ledger UI penuh | PARTIAL | EXTENSION | Tabel credit + alokasi ke invoice + credit memo ada; laporan khusus belum |
| BG / Cek | GAP | EXTENSION | Belum dibuat |
| Trade-in | GAP | EXTENSION | Belum dibuat |
| Konsinyasi | NOT_IN_SCOPE | EXTENSION | Tidak wajib menurut keputusan pemilik |
| Approval workflow opname/void | GAP | BLOCKED | Butuh desain pemilik |

## Referensi

- [R1] https://inspirasi.biz/produk/detail/KBKAT-20140814230831
- [R2] https://inspirasi.biz/knowledgebase/detail/KB-20151115211103/KBKAT-20140814230831
- [R3] https://inspirasi.biz/downloads/detail/KBKAT-20140814230831
- [R4] https://inspirasi.biz/knowledgebase/detail/KB-20140820160802/KBKAT-20140814230831
- [R5] https://inspirasi.biz/knowledgebase/detail/KB-20170309130348/KBKAT-20140814230831
