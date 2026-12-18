# iPOS Business Rules - iPOS Web V2

Dokumen ini mencatat aturan bisnis yang sudah diimplementasikan dan aturan yang sengaja `BLOCKED` (tidak boleh dikarang). Label: `CORE_VERIFIED`, `PROJECT_DESIGN`, `BLOCKED`, `EXTENSION`.

## 1. Aturan umum dokumen & posting

- Semua dokumen transaksi posted dalam satu transaksi database (`DB::transaction`) dan memakai idempotency key deterministik per dokumen/baris. Label: `CORE_VERIFIED`.
- Dokumen posted tidak diedit/dihapus diam-diam. PO/SO `destroy` ditolak; pembatalan hanya lewat cancel dengan guard status. Label: `PROJECT_DESIGN`.
- Nomor dokumen dihasilkan `DocumentNumberService` (format prefix + sequence). Label: `CORE_VERIFIED`.
- Posting ke periode yang sudah `closed` ditolak `JournalService` (`AccountingTest::closed_period_blocks_posting`). Label: `CORE_VERIFIED`.
- Semua perhitungan uang memakai bcmath / helper `Money` dengan skala 2 untuk nominal dan skala 4 untuk qty/base cost. Tidak memakai float untuk posting. Label: `PROJECT_DESIGN`.
- Mapping akun wajib fail-loud: bila mapping belum ada, transaksi gagal dengan `ValidationException` (`mapping`). Label: `CORE_VERIFIED`.

## 2. Master & harga

- Tipe item: `INV` (inventory), `SRV` (jasa), `NON-INV` (non-inventory), `ASM` (assembly, EXTENSION). Hanya `INV` yang mengelola stok. Label: `CORE_VERIFIED`.
- Konversi satuan: `qty_base = qty_unit * factor(unit -> base)`. Snapshot `qty_unit` dan `conversion_factor` disimpan pada baris dokumen dan stock movement. Label: `CORE_VERIFIED`.
- Diskon bertingkat diterapkan sekuensial (bukan dijumlah): manual percent -> tier qty -> period discount -> customer group discount memakai `Money::applyPercentChain`. Label: `CORE_VERIFIED`.
- Pajak penjualan/pembelian memakai tarif efektif `TaxService` berdasarkan `tax_code` dan tanggal transaksi; komponen PPN dihitung per baris setelah diskon. Label: `CORE_VERIFIED`.
- Price level customer bersifat resolusi konfigurasi yang tersedia di master; harga transaksi tetap berasal dari input user. Label: `CORE_VERIFIED`.

## 3. Pembelian

- PO tidak menambah stok dan tidak membuat jurnal. Status awal `open`. Label: `CORE_VERIFIED`.
- Cancel PO: hanya status `open`, tidak ada purchase posted dan supplier payment posted; status menjadi `cancelled`. Label: `CORE_VERIFIED`.
- Purchase invoice posted:
  - Pembelian dari PO wajib membawa `purchase_order_item_id` per baris; item harus milik PO dan supplier sama; `purchase_order_id` header diturunkan dari baris bila tidak dikirim. Qty diterima tidak boleh melebihi sisa PO. Label: `CORE_VERIFIED`.
  - Stok masuk FIFO untuk item inventory (key idempotency per baris purchase item).
  - `received_qty_base` baris PO bertambah `qty_base` dan `received_amount` PO bertambah grand total.
  - Jurnal: Dr Inventory (net), Dr PPN Masukan, Cr AP (grand total). Label: `CORE_VERIFIED`.
- DP pembelian:
  - Pembayaran DP supplier yang terhubung PO membentuk saldo uang muka (`purchase_supplier_advance`) dan tidak mengurangi nilai barang.
  - Alokasi DP ke invoice dibangun ulang deterministik per PO (FIFO), `dp_amount` PO = total payment posted PO. Label: `CORE_VERIFIED`.
  - Settlement jurnal: Dr AP, Cr Uang Muka Pembelian sebesar delta efektif teralokasi; idempotent. Label: `CORE_VERIFIED`.
- Pembayaran supplier:
  - Manual allocation wajib purchase posted milik supplier sama, nominal <= outstanding (grand - paid) dan total <= amount; auto allocation FIFO. Label: `CORE_VERIFIED`.
  - Jurnal pembayaran: Dr Uang Muka Pembelian, Cr Kas/Bank. Label: `CORE_VERIFIED`.
- Retur pembelian:
  - Retur dari pembelian wajib membawa `purchase_item_id` per baris; `purchase_id` header diturunkan dari baris bila tidak dikirim; semua baris harus milik purchase dan supplier sama. Label: `CORE_VERIFIED`.
  - Qty retur <= qty beli - returned_qty_base; hanya item milik purchase; supplier harus cocok. Label: `CORE_VERIFIED`.
  - Pajak proporsional terhadap rasio qty retur; stok keluar memakai FIFO/cost fallback; jurnal: Dr AP (grand), Cr Inventory (net), Cr PPN Masukan. Label: `CORE_VERIFIED`.
- Aging AP mengurangi outstanding dengan `PurchaseReturn` posted per purchase. Label: `CORE_VERIFIED`.

## 4. Penjualan

- Sales Order tidak mengurangi stok; quotation tersedia. Cancel SO hanya jika status `open`, tidak ada SalesInvoice posted dan tidak ada SalesOrderPayment posted. Label: `CORE_VERIFIED`.
- Sales Invoice posted (backoffice/POS):
  - Stok keluar FIFO per baris, key `sale:{invoice}:sii:{item}`; `unit_cogs` dan `cogs_amount` dihitung dari cost aktual FIFO. Label: `CORE_VERIFIED`.
  - Jurnal penjualan: Dr AR (grand), Cr Revenue (net), Cr PPN Keluaran; jurnal COGS: Dr HPP, Cr Inventory. Label: `CORE_VERIFIED`.
  - Idempotency: `idempotency_key` invoice dicek ulang di dalam lock customer. Label: `CORE_VERIFIED`.
- Sales Order fulfillment: invoice dari SO wajib membawa `sales_order_item_id` per baris; item harus milik SO, pelanggan sama, status SO `open`; `sales_order_id`/`customer_id` header diturunkan dari SO bila tidak dikirim; qty invoice tidak boleh melebihi sisa `qty_base - invoiced_qty_base` SO item. Label: `CORE_VERIFIED`.
- Salesperson: maksimal 4 per invoice. Komisi hanya dihitung jika konfigurasi salesperson lengkap (basis `revenue_excl_tax`/`revenue_incl_tax`, `rate_percent`, `share_percent`, atau `shares`); jika tidak lengkap hasil `null` (BLOCKED). Label: `CORE_VERIFIED`/`BLOCKED`.
- Pembayaran langsung POS (cash/bank_transfer/card/e_money/other):
  - Total tidak boleh melebihi grand total.
  - Jurnal: Dr Kas/Bank sesuai metode, Cr AR. Label: `CORE_VERIFIED`.
- DP pelanggan (order payment):
  - Pembayaran DP tidak langsung mengurangi AR invoice sampai dialokasikan.
  - Saat invoice posted, DP dialokasikan FIFO (transaction_date, id) ke outstanding invoice (posted_at, id); `dp_applied_amount` dihitung ulang.
  - Jurnal DP: Dr Kas/Bank, Cr Uang Muka Pelanggan. Settlement: Dr Uang Muka Pelanggan, Cr AR (delta efektif). Label: `CORE_VERIFIED`.
- Sales payment:
  - Invoice harus posted milik customer sama; alokasi tidak boleh duplikat; outstanding = grand - paid - dp_applied - credit_applied; auto FIFO ke invoice posted. Label: `CORE_VERIFIED`.
  - Jurnal: Dr Kas/Bank, Cr AR. Label: `CORE_VERIFIED`.
- Customer credit (credit memo) dan penggunaan kredit:
  - Retur dengan `refund_method=credit_memo` membuat `CustomerCredit` idempotent `credit:{return_id}`; credit dapat dipakai di invoice (`use_customer_credit`) secara FIFO. Label: `CORE_VERIFIED`.
  - Jurnal settlement kredit: Dr Kredit Pelanggan, Cr AR. Label: `CORE_VERIFIED`.
- Credit limit / exposure pelanggan:
  - Exposure = total outstanding invoice posted milik pelanggan + grand total invoice baru - paid/credit/DP yang diterapkan pada invoice baru (cek dilakukan sebelum/ketika posting). Label: `CORE_VERIFIED`.
  - Jika `credit_limit` pelanggan > 0 dan exposure melebihi limit, transaksi ditolak. Label: `CORE_VERIFIED` (detail implementasi di `SalesInvoiceController`).
- Redeem point:
  - Nilai redeem memakai `PointService::redeemValue` (konfigurasi). Nilai point tidak boleh melebihi `grand - paid_amount - credit_applied_amount`. Label: `BLOCKED` untuk aturan kurs/expiry/refund; guard teknis `CORE_VERIFIED`.
  - Jurnal bagian point: Dr Beban Program Point, Cr AR (masuk dalam `salesInvoicePaymentPosted`). Label: `CORE_VERIFIED`.
- Earn point: dicatat `PointService` setelah invoice posted jika `earn_points` item aktif; pembalikan proporsional saat retur (`point-reverse:{return_id}`). Label: `CORE_VERIFIED`.
- Retur penjualan:
  - Retur dari invoice wajib membawa `sales_invoice_item_id` per baris; `sales_invoice_id` header diturunkan dari baris bila tidak dikirim; semua baris harus milik invoice yang sama dan qty <= qty_base - returned_qty_base. Label: `CORE_VERIFIED`.
  - Restorasi stok memakai cost layer asal (origin allocations efektif setelah retur sebelumnya, urutan reverse) dengan fallback unit cost. Label: `CORE_VERIFIED`.
  - Refund method: `credit_memo` (menambah CustomerCredit), `cash`, `e_money`, `bank_transfer` (jurnal kredit kas/bank). Label: `CORE_VERIFIED`.
  - Jurnal retur: Dr Revenue (proporsional net), Dr PPN Keluaran (proporsional), Cr Kredit Pelanggan / Kas / Bank (grand); COGS reversal Dr Inventory, Cr HPP. Label: `CORE_VERIFIED`.

## 5. Inventory

- Default tolak stok negatif; FIFO cost layers immutable (layer dikonsumsi berurutan, sisa layer tetap). Label: `CORE_VERIFIED`.
- Saldo stok = agregasi mutasi `qty_base` (bcmath loop). Label: `CORE_VERIFIED`.
- Stock in/out/transfer/opname membuat stock movement dengan idempotency key per dokumen+baris:
  - `stockin:{doc}:line:{id}`, `stockout:{doc}:line:{id}`, `transfer:{doc}:out:{id}`, `transfer:{doc}:in:{id}`, `opname-in:{doc}:line:{id}`, `opname-out:{doc}:line:{id}`. Label: `CORE_VERIFIED`.
- Transfer antar gudang membuat dua movement ekual (keluar gudang asal, masuk gudang tujuan) dan memindahkan serial number (status `sold` -> `in_stock`, source `WarehouseTransfer` untuk movement serial manual). Label: `CORE_VERIFIED`.
- Stock opname hanya untuk item inventory; selisih positif/menyesuaikan stok dan menjurnal penyesuaian (`StockOpname:in`/`StockOpname:out` memakai mapping `stock_adjustment_*`). Label: `CORE_VERIFIED`.
- Retur penjualan mengembalikan stok ke gudang asal (warehouse baris invoice atau gudang invoice). Label: `CORE_VERIFIED`.

## 6. Akuntansi & periode

- Semua jurnal otomatis memakai `AccountingIntegrationService`; mapping inti: lihat `DatabaseSeeder` (akun 1111, 1112, 1121, 1131, 1141, 1151, 2111, 2121, 2131, 2132, 3111, 4111, 5111, 6111, 6112, 6113). Label: `CORE_VERIFIED`.
- Settlement DP/advance/credit dihitung berdasarkan delta `effectiveSettled` (total alokasi posted pada akun terkait), sehingga posting ulang tidak menggandakan jurnal. Label: `CORE_VERIFIED`.
- Jurnal manual wajib seimbang (debit = kredit); reversal membuat jurnal balik. Label: `CORE_VERIFIED`.
- Proses bulanan:
  - Periode sebelumnya wajib `closed` berurutan.
  - Snapshot menyimpan opening, movement, closing per akun memakai bcmath.
  - Idempotent: jika run success dan periode closed, panggilan ulang tidak membuat run baru; jika gagal/retry tercatat run berikutnya (`monthly:{y}:{m}:run:{n}`). Label: `CORE_VERIFIED`.
- Proses tahunan: wajib 12 bulan closed; memvalidasi snapshot Desember lengkap dan konsisten (`closing = opening + movement`). Closing laba ditahan tidak dijurnal karena `BLOCKED_NO_APPROVED_MAPPING`. Label: `CORE_VERIFIED`/`BLOCKED`.
- Mark reprocess: menandai periode target ke atas berstatus `needs_reprocess` dan mencatat audit per periode. Label: `CORE_VERIFIED`.
- Saldo awal laporan: `OpeningBalance` + mutasi jurnal posted sebelum tanggal mulai. Label: `CORE_VERIFIED`.

## 7. Aturan BLOCKED (tidak boleh dikarang tanpa keputusan pemilik)

- Formula pembagian/komisi default jika konfigurasi salesperson tidak diisi. Label: `BLOCKED`.
- Rasio earn/redeem point, expiry, pembulatan, dan perlakuan pajak point. Label: `BLOCKED`.
- Format XML Coretax/e-Faktur. Label: `BLOCKED`.
- Akun closing entry laba ditahan dan periode tutup buku tahunan. Label: `BLOCKED`.
- Workflow approval stock opname dan void/reversal dokumen transaksi. Label: `BLOCKED`.
- Settlement credit memo lanjutan (refund sebagian, kompensasi lintas dokumen) di luar alokasi invoice. Label: `BLOCKED`.
- Fitur ekstensi (BOM/Assembly, Delivery, BG/Cek, Trade-in, wilayah/sandi) membutuhkan aturan rinci. Label: `EXTENSION`.
