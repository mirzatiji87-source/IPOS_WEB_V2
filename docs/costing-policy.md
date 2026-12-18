# Costing Policy - iPOS Web V2

Kebijakan penilaian persediaan yang diimplementasikan pada `App\Services\StockService` dan dipakai lintas transaksi.

## FIFO Cost Layers

- Setiap stok masuk (purchase posted, stock-in manual, retur penjualan dengan restore cost, opname lebih) membuat/menambah layer biaya FIFO yang immutable (`stock_layers`).
- Stok keluar mengonsumsi layer dari yang tertua (`received_at`/id) secara berurutan. Layer tidak diubah nilainya; hanya qty tersisa yang berkurang.
- Biaya keluar = total biaya layer yang terpakai, dibulatkan skala 2 (total_cost); unit cost per baris = total_cost / qty_base skala 4.
- Mutasi stok menyimpan `qty_unit`, `conversion_factor` snapshot pada opsi (`opts`) agar histori tetap konsisten bila konversi berubah.

Label: `CORE_VERIFIED` (`InventoryTest::fifo_consumes_oldest_layer_first`).

## Barang non-inventory

- Hanya item yang `managesStock()` (tipe `INV`) yang membuat stock movement/layer. `SRV`, `NON-INV` tidak memengaruhi stok maupun COGS. Label: `CORE_VERIFIED` (`service_item_no_stock_movement`).

## Kebijakan stok negatif

- Default sistem menolak stok negatif (saldo tidak cukup -> `ValidationException`). Tidak ada opsi override di UI. Label: `PROJECT_DESIGN`, `CORE_VERIFIED` (`negative_stock_rejected_by_default`).

## Retur penjualan dan restorasi biaya

- Retur penjualan tidak memakai harga jual item sebagai cost. Sistem mencari stock movement asal penjualan via idempotency key `sale:{invoice}:sii:{item}`.
- Alokasi layer asal dikembalikan proporsional berdasarkan urutan konsumsi terakhir (reverse) setelah memperhitungkan `returned_qty_base` sebelumnya, sehingga retur berulang tidak mengembalikan layer yang sama dua kali.
- Bila movement asal tidak ditemukan atau cost tidak tersedia, dipakai `unit_cogs` baris invoice atau `cost_price` item sebagai fallback.
- Jurnal retur membalik COGS sebesar cost restoration aktual (Dr Inventory, Cr HPP). Label: `CORE_VERIFIED`.

## Retur pembelian

- Retur pembelian mengeluarkan stok memakai FIFO cost layer saat retur (bukan harga beli historis) untuk item inventory; biaya HPP/retur yang dibukukan mengikuti nilai layer yang keluar.
- Pajak masukan retur dihitung proporsional terhadap qty retur, dan jurnal AP dikurangi sebesar grand total retur. Label: `CORE_VERIFIED`.

## Stock adjustment / opname

- Selisih opname lebih membuat layer baru dengan biaya `cost_price`/unit cost yang tersedia; selisih kurang mengonsumsi FIFO. Nilai penyesuaian dijurnal ke beban/akun penyesuaian sesuai mapping.
- Opname hanya menerima item `INV`; item non-inventory ditolak. Label: `CORE_VERIFIED`.

## Transfer gudang

- Transfer tidak mengubah total nilai persediaan: keluar dari gudang asal dan masuk ke gudang tujuan dengan biaya yang sama, dua movement dalam satu transaksi.
- Serial number dipindahkan mengikuti gudang tujuan (`SerialMovement`). Label: `CORE_VERIFIED`.

## Pembulatan & presisi

- Qty/base: 4 desimal; nominal uang: 2 desimal; perhitungan qty_base = qty_unit * factor dibulatkan 4 desimal via bcmul.
- Harga satuan cost disimpan 4 desimal (`bcdiv(total, qty_base, 4)`); total biaya dihitung dari total layer (bcmul/penjumlahan bcmath), bukan float.
- Semua akumulasi memakai bcmath (`bcadd`, `bcsub`, `bcmul`, `bcdiv`, `bccomp`).

## Batas / BLOCKED

- Metode penilaian selain FIFO (average/standard costing) tidak diimplementasikan dan tidak diminta. Label: `NOT_IN_SCOPE`.
- Kebijakan write-off/obsolete stock belum ada aturannya. Label: `BLOCKED`.
