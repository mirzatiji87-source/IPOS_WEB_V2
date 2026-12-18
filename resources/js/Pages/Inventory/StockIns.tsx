import { StockDoc } from '../../Components/StockDoc';
export default function StockIns({ warehouses, items, units, stockIns }: any) {
  return <StockDoc title="Item Masuk / Saldo Awal" endpoint="/inventory/stock-ins" warehouses={warehouses} items={items} units={units} records={stockIns} recordsMeta={stockIns?.meta} subtitle="Catat item masuk atau saldo awal ke gudang. Posting menambah ledger stok dan jurnal penyesuaian." />;
}
