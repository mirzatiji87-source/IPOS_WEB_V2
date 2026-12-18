import { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import { ArrowLeft, History } from 'lucide-react';
import {
  Badge, Btn, Card, Empty, Input, PageHeader, Select, Table, TableWrap, Tbody, Td, Th, Thead, Tr, btnClass,
} from '../../Components/ui';
import { fmtNum } from '../../lib/utils';

export default function StockCard({ item, card, items, warehouses, filters }: any) {
  const [itemId, setItemId] = useState(item?.id || '');
  const [warehouseId, setWarehouseId] = useState(filters?.warehouse_id || '');
  const [from, setFrom] = useState(filters?.from || '');
  const [to, setTo] = useState(filters?.to || '');
  const go = (e: any) => {
    e?.preventDefault();
    if (!itemId) return;
    router.get('/inventory/stock-card', { item_id: itemId, warehouse_id: warehouseId, from, to }, { preserveState: true });
  };
  const rows = card?.rows || [];

  return (
    <div className="space-y-5">
      <Head title={`Kartu Stok ${item?.code || ''} — iPOS Web V2`} />
      <PageHeader
        title={`Kartu Stok — ${item?.code || ''} ${item?.name || ''}`}
        subtitle={`Mutasi saldo ${item?.name || 'item'} per tanggal beserta biaya satuan. Periode ${filters?.from || '—'} s.d. ${filters?.to || '—'}.`}
        icon={<History className="h-4 w-4" />}
        action={(
          <>
            <a href="/inventory/movements" className={btnClass('outline')}>Semua Mutasi</a>
            {item?.id && <a href={`/master/items/${item.id}`} className={btnClass('outline')}><ArrowLeft className="h-4 w-4" /> Detail Item</a>}
          </>
        )}
      />
      <Card className="p-4">
        <form onSubmit={go} className="flex flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-end">
          <Select label="Item" required value={itemId} onChange={(e: any) => setItemId(e.target.value)} containerClassName="min-w-[220px] flex-1">
            <option value="">— Pilih item —</option>
            {(items || []).map((i: any) => <option key={i.id} value={i.id}>{i.code} — {i.name}</option>)}
          </Select>
          <Select label="Gudang" value={warehouseId} onChange={(e: any) => setWarehouseId(e.target.value)} containerClassName="sm:w-44">
            <option value="">Semua Gudang</option>
            {(warehouses || []).map((w: any) => <option key={w.id} value={w.id}>{w.name}</option>)}
          </Select>
          <Input label="Dari Tanggal" type="date" value={from} onChange={(e: any) => setFrom(e.target.value)} containerClassName="sm:w-40" />
          <Input label="Sampai Tanggal" type="date" value={to} onChange={(e: any) => setTo(e.target.value)} containerClassName="sm:w-40" />
          <Btn type="submit" variant="dark" disabled={!itemId}>Tampilkan</Btn>
        </form>
      </Card>

      <Card>
        <div className="flex flex-col gap-2 border-b border-slate-100 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
          <h2 className="text-sm font-semibold text-slate-800">Mutasi Kartu Stok</h2>
          <div className="flex items-center gap-2 text-xs">
            <Badge tone="slate">Saldo awal: <b className="ml-1 tabular-nums">{fmtNum(card?.opening)}</b></Badge>
            <Badge tone="indigo">Baris: <b className="ml-1 tabular-nums">{rows.length}</b></Badge>
          </div>
        </div>
        <TableWrap>
          <Table className="min-w-[780px]">
            <Thead>
              <tr>
                <Th>Tanggal</Th>
                <Th>Sumber</Th>
                <Th className="text-right">Masuk</Th>
                <Th className="text-right">Keluar</Th>
                <Th className="text-right">Saldo Berjalan</Th>
                <Th className="text-right">Unit Cost</Th>
              </tr>
            </Thead>
            <Tbody>
              <Tr className="bg-slate-50/70">
                <Td className="font-medium text-slate-700">Saldo Awal</Td>
                <Td className="text-slate-400">—</Td>
                <Td className="text-right text-slate-300">—</Td>
                <Td className="text-right text-slate-300">—</Td>
                <Td className="text-right font-semibold tabular-nums text-slate-800">{fmtNum(card?.opening)}</Td>
                <Td className="text-right text-slate-300">—</Td>
              </Tr>
              {rows.length === 0 && (
                <tr><td colSpan={6}><Empty title="Tidak ada mutasi pada periode" description="Ubah rentang tanggal atau pilih item lain." /></td></tr>
              )}
              {rows.map((r: any, i: number) => (
                <Tr key={i}>
                  <Td className="whitespace-nowrap text-xs text-slate-500">{String(r.date).slice(0, 19)}</Td>
                  <Td className="font-mono text-xs text-slate-600">{r.source}</Td>
                  <Td className="text-right tabular-nums text-emerald-700">{r.in && Number(r.in) !== 0 ? fmtNum(r.in) : '—'}</Td>
                  <Td className="text-right tabular-nums text-red-600">{r.out && Number(r.out) !== 0 ? fmtNum(r.out) : '—'}</Td>
                  <Td className="text-right font-medium tabular-nums text-slate-800">{fmtNum(r.balance)}</Td>
                  <Td className="text-right tabular-nums text-slate-600">{fmtNum(r.unit_cost)}</Td>
                </Tr>
              ))}
            </Tbody>
          </Table>
        </TableWrap>
      </Card>
    </div>
  );
}
