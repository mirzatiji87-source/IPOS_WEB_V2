import { StockDoc } from '../../Components/StockDoc';
export default function Transfers({ warehouses, items, units, transfers }: any) {
  return <StockDoc title="Transfer Gudang" endpoint="/inventory/transfers" warehouses={warehouses} items={items} units={units} isTransfer records={transfers} recordsMeta={transfers?.meta} subtitle="Pindahkan stok antar gudang. Total stok perusahaan tidak berubah; biaya mengikuti FIFO gudang asal." />;
}
