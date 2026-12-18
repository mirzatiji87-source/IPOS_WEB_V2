import { Head, Link } from '@inertiajs/react';
import { Boxes, History, Search } from 'lucide-react';
import {
  Badge, Btn, Card, Empty, PageHeader, Pagination, Select, Table, TableWrap, Tbody, Td, Th, Thead, Tr, btnClass,
} from '../../Components/ui';
import { fmtNum } from '../../lib/utils';

export default function Balances({ items, warehouses, filters }: any) {
  const data = items?.data ?? [];
  const meta = items?.meta;
  const active = !!(filters?.search || filters?.warehouse_id);
  return (
    <div className="space-y-5">
      <Head title="Saldo Stok — iPOS Web V2" />
      <PageHeader
        title="Saldo Stok"
        subtitle="Sumber kebenaran saldo adalah ledger stock_movements, bukan kolom saldo bebas."
        icon={<Boxes className="h-4 w-4" />}
        action={<Link href="/inventory/movements" className={btnClass('outline')}><History className="h-4 w-4" /> Mutasi Stok</Link>}
      />
      <Card className="p-4">
        <form method="get" action="/inventory/balances" className="flex flex-col gap-2.5 lg:flex-row lg:items-end">
          <div className="min-w-0 flex-1">
            <label className="mb-1 block text-xs font-medium text-slate-600" htmlFor="balance-search">Cari item</label>
            <div className="relative">
              <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
              <input id="balance-search" name="search" defaultValue={filters?.search || ''} placeholder="Cari kode atau nama item..." className="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15" />
            </div>
          </div>
          <Select label="Gudang" name="warehouse_id" defaultValue={filters?.warehouse_id || ''} containerClassName="lg:w-56">
            <option value="">Semua Gudang</option>
            {(warehouses || []).map((w: any) => <option key={w.id} value={w.id}>{w.name}</option>)}
          </Select>
          <div className="flex gap-2">
            <Btn type="submit" variant="dark" icon={<Search className="h-4 w-4" />}>Filter</Btn>
            {active && <Link href="/inventory/balances" className={btnClass('outline')}>Reset</Link>}
          </div>
        </form>
      </Card>
      <Card>
        <div className="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 sm:px-5">
          <h2 className="text-sm font-semibold text-slate-800">Saldo per Item</h2>
          <span className="text-xs text-slate-400">{meta?.total ?? data.length} item</span>
        </div>
        <TableWrap>
          <Table className="min-w-[680px]">
            <Thead>
              <tr><Th>Kode</Th><Th>Nama</Th><Th>Satuan</Th><Th className="text-right">Saldo (base)</Th><Th className="text-right">Min</Th><Th>Status</Th></tr>
            </Thead>
            <Tbody>
              {data.length === 0 && (
                <tr><td colSpan={6}><Empty title={active ? 'Item tidak ditemukan' : 'Belum ada item persediaan'} description={active ? 'Coba ubah filter atau reset pencarian.' : 'Item bertipe INV akan tampil di sini.'} /></td></tr>
              )}
              {data.map((r: any) => (
                <Tr key={r.id}>
                  <Td className="font-mono text-xs font-medium text-slate-700">{r.code}</Td>
                  <Td className="font-medium text-slate-800">{r.name}</Td>
                  <Td className="text-slate-500">{r.base_unit || '—'}</Td>
                  <Td className="text-right font-semibold tabular-nums text-slate-800">{fmtNum(r.balance)}</Td>
                  <Td className="text-right tabular-nums text-slate-500">{fmtNum(r.min_stock)}</Td>
                  <Td>{r.below_min ? <Badge tone="amber">Di bawah minimum</Badge> : <Badge tone="green">Aman</Badge>}</Td>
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
