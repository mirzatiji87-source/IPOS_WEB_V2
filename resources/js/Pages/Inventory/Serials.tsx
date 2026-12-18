import { Head, Link } from '@inertiajs/react';
import { Hash, Search } from 'lucide-react';
import {
  Badge, Btn, Card, Empty, PageHeader, Pagination, Select, Table, TableWrap, Tbody, Td, Th, Thead, Tr, btnClass,
} from '../../Components/ui';

const statusToneMap: Record<string, string> = { in_stock: 'green', sold: 'slate', returned: 'amber' };
const statusLabel: Record<string, string> = { in_stock: 'In Stock', sold: 'Sold', returned: 'Returned' };

export default function Serials({ serials, filters }: any) {
  const data = serials?.data ?? [];
  const meta = serials?.meta;
  const active = !!(filters?.search || filters?.status);
  return (
    <div className="space-y-5">
      <Head title="Serial Numbers — iPOS Web V2" />
      <PageHeader
        title="Serial Numbers"
        subtitle="Lacak nomor serial per item, status kepemilikan, dan gudang asal."
        icon={<Hash className="h-4 w-4" />}
      />
      <Card className="p-4">
        <form method="get" action="/inventory/serials" className="flex flex-col gap-2.5 sm:flex-row sm:items-end">
          <div className="min-w-0 flex-1">
            <label className="mb-1 block text-xs font-medium text-slate-600" htmlFor="serial-search">Cari serial</label>
            <div className="relative">
              <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
              <input id="serial-search" name="search" defaultValue={filters?.search || ''} placeholder="Cari nomor serial..." className="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15" />
            </div>
          </div>
          <Select label="Status" name="status" defaultValue={filters?.status || ''} containerClassName="sm:w-48">
            <option value="">Semua Status</option>
            <option value="in_stock">In Stock</option>
            <option value="sold">Sold</option>
            <option value="returned">Returned</option>
          </Select>
          <div className="flex gap-2">
            <Btn type="submit" variant="dark" icon={<Search className="h-4 w-4" />}>Filter</Btn>
            {active && <Link href="/inventory/serials" className={btnClass('outline')}>Reset</Link>}
          </div>
        </form>
      </Card>
      <Card>
        <div className="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 sm:px-5">
          <h2 className="text-sm font-semibold text-slate-800">Daftar Serial</h2>
          <span className="text-xs text-slate-400">{meta?.total ?? data.length} serial</span>
        </div>
        <TableWrap>
          <Table className="min-w-[700px]">
            <Thead>
              <tr><Th>Serial</Th><Th>Item</Th><Th>Status</Th><Th>Gudang</Th><Th>Sumber</Th></tr>
            </Thead>
            <Tbody>
              {data.length === 0 && (
                <tr><td colSpan={5}><Empty title={active ? 'Serial tidak ditemukan' : 'Belum ada serial number'} description="Serial tercatat saat Stock In atau pembelian item serial diposting." /></td></tr>
              )}
              {data.map((r: any) => (
                <Tr key={r.id}>
                  <Td className="font-mono text-xs font-medium text-slate-800">{r.serial_number}</Td>
                  <Td>
                    {r.item?.code ? (
                      <span><span className="font-mono text-xs text-slate-500">{r.item.code}</span> — <span className="font-medium text-slate-800">{r.item.name}</span></span>
                    ) : '—'}
                  </Td>
                  <Td><Badge tone={statusToneMap[r.status] || 'slate'}>{statusLabel[r.status] || r.status || '—'}</Badge></Td>
                  <Td className="text-slate-500">{r.warehouse?.name || '—'}</Td>
                  <Td className="font-mono text-xs text-slate-500">{r.source_type || '—'}{r.source_id ? `#${r.source_id}` : ''}</Td>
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
