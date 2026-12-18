import { Head, Link } from '@inertiajs/react';
import { History, RotateCcw } from 'lucide-react';
import {
  Btn, Card, Empty, Input, PageHeader, Pagination, Select, Table, TableWrap, Tbody, Td, Th, Thead, Tr, btnClass,
} from '../../Components/ui';
import { fmtNum } from '../../lib/utils';

export default function Movements({ movements, items, filters }: any) {
  const data = movements?.data ?? [];
  const meta = movements?.meta;
  const active = !!(filters?.item_id || filters?.from || filters?.to);
  return (
    <div className="space-y-5">
      <Head title="Mutasi Stok — iPOS Web V2" />
      <PageHeader
        title="Mutasi Stok (Ledger)"
        subtitle="Semua pergerakan stok dari dokumen yang diposting, lengkap dengan biaya FIFO per baris."
        icon={<History className="h-4 w-4" />}
      />
      <Card className="p-4">
        <form method="get" action="/inventory/movements" className="flex flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-end">
          <Select label="Item" name="item_id" defaultValue={filters?.item_id || ''} containerClassName="min-w-[220px] flex-1">
            <option value="">Semua Item</option>
            {(items || []).map((i: any) => <option key={i.id} value={i.id}>{i.code} — {i.name}</option>)}
          </Select>
          <Input label="Dari Tanggal" type="date" name="from" defaultValue={filters?.from || ''} containerClassName="sm:w-40" />
          <Input label="Sampai Tanggal" type="date" name="to" defaultValue={filters?.to || ''} containerClassName="sm:w-40" />
          <div className="flex gap-2">
            <Btn type="submit" variant="dark">Filter</Btn>
            {active && <Link href="/inventory/movements" className={btnClass('outline')}><RotateCcw className="h-4 w-4" /> Reset</Link>}
          </div>
        </form>
      </Card>
      <Card>
        <div className="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 sm:px-5">
          <h2 className="text-sm font-semibold text-slate-800">Daftar Mutasi</h2>
          <span className="text-xs text-slate-400">{meta?.total ?? data.length} baris</span>
        </div>
        <TableWrap>
          <Table className="min-w-[820px]">
            <Thead>
              <tr><Th>Tanggal</Th><Th>Item</Th><Th className="text-right">Qty Base</Th><Th className="text-right">Unit Cost</Th><Th className="text-right">Total Cost</Th><Th>Sumber</Th></tr>
            </Thead>
            <Tbody>
              {data.length === 0 && (
                <tr><td colSpan={6}><Empty title="Belum ada mutasi stok" description={active ? 'Tidak ada mutasi pada filter yang dipilih.' : 'Mutasi muncul setelah dokumen persediaan atau transaksi diposting.'} /></td></tr>
              )}
              {data.map((r: any) => (
                <Tr key={r.id}>
                  <Td className="whitespace-nowrap text-xs text-slate-500">{String(r.movement_date || '').slice(0, 19)}</Td>
                  <Td>
                    <span className="font-mono text-xs text-slate-500">{r.item?.code || '—'}</span>
                    {r.item?.name && <span className="block text-xs font-medium text-slate-800">{r.item.name}</span>}
                  </Td>
                  <Td className={`text-right font-medium tabular-nums ${Number(r.qty_base) < 0 ? 'text-red-600' : 'text-emerald-700'}`}>{fmtNum(r.qty_base)}</Td>
                  <Td className="text-right tabular-nums text-slate-600">{fmtNum(r.unit_cost)}</Td>
                  <Td className="text-right tabular-nums text-slate-700">{fmtNum(r.total_cost)}</Td>
                  <Td className="font-mono text-xs text-slate-500">{r.source_type}{r.source_id ? `#${r.source_id}` : ''}</Td>
                </Tr>
              ))}
            </Tbody>
          </Table>
        </TableWrap>
        <Pagination meta={meta} />
      </Card>
    </div>
  );
}
