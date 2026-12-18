import { StockDoc } from '../../Components/StockDoc';
export default function StockOuts({ warehouses, items, units, stockOuts }: any) {
  return <StockDoc title="Item Keluar" endpoint="/inventory/stock-outs" warehouses={warehouses} items={items} units={units} isOut records={stockOuts} recordsMeta={stockOuts?.meta} subtitle="Catat item keluar dari gudang dengan alasan. Posting mengurangi ledger stok sesuai FIFO." />;
}
