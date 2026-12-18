import { Head, Link } from '@inertiajs/react';
import { Building2, Database, Search, Users } from 'lucide-react';
import {
  Btn, Card, Empty, PageHeader, Pagination, SectionCard, Table, TableWrap, Tbody, Td, Th, Thead, Tr, btnClass,
} from '../../Components/ui';

export default function MasterReport({ items, suppliers, customers, filters }: any) {
  return (
    <div className="space-y-5">
      <Head title="Laporan Master Data — iPOS Web V2" />
      <PageHeader
        title="Laporan Master Data"
        subtitle="Daftar item, supplier, dan pelanggan untuk pemeriksaan data induk."
        icon={<Database className="h-4 w-4" />}
      />

      <Card className="p-4">
        <form method="get" action="/reports/master" className="flex flex-col gap-2.5 sm:flex-row sm:items-end">
          <div className="min-w-0 flex-1">
            <label className="mb-1 block text-xs font-medium text-slate-600" htmlFor="master-search">Cari item</label>
            <div className="relative">
              <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
              <input id="master-search" name="search" defaultValue={filters?.search || ''} placeholder="Cari nama item..." className="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15" />
            </div>
          </div>
          <div className="flex gap-2">
            <Btn type="submit" variant="dark" icon={<Search className="h-4 w-4" />}>Filter</Btn>
            {filters?.search && <Link href="/reports/master" className={btnClass('outline')}>Reset</Link>}
          </div>
        </form>
      </Card>

      <SectionCard title="Daftar Item" bodyClassName="p-0">
        {(items?.data || []).length === 0 ? (
          <Empty title={filters?.search ? 'Item tidak ditemukan' : 'Belum ada item'} description={filters?.search ? 'Coba kata kunci lain atau reset pencarian.' : 'Tambahkan item di menu Master Data.'} className="py-8" />
        ) : (
          <TableWrap>
            <Table className="min-w-[620px]">
              <Thead><tr><Th>Kode Item</Th><Th>Nama</Th><Th>Brand</Th><Th>Kategori</Th></tr></Thead>
              <Tbody>
                {items.data.map((r: any) => (
                  <Tr key={r.id}>
                    <Td><Link href={`/master/items/${r.id}`} className="font-mono text-xs font-medium text-indigo-600 hover:underline">{r.code}</Link></Td>
                    <Td className="font-medium text-slate-800">{r.name}</Td>
                    <Td className="text-slate-600">{r.brand?.name || '—'}</Td>
                    <Td className="text-slate-600">{r.category?.name || '—'}</Td>
                  </Tr>
                ))}
              </Tbody>
            </Table>
          </TableWrap>
        )}
        <Pagination meta={items?.meta} />
      </SectionCard>

      <div className="grid gap-4 lg:grid-cols-2">
        <SectionCard title={<span className="inline-flex items-center gap-1.5"><Building2 className="h-4 w-4 text-slate-400" /> Supplier ({suppliers?.total ?? (suppliers?.data || []).length})</span>} bodyClassName="p-0">
          {(suppliers?.data || []).length === 0 ? (
            <Empty title="Belum ada supplier" className="py-8" />
          ) : (
            <ul className="divide-y divide-slate-100 text-sm">
              {suppliers.data.map((s: any) => (
                <li key={s.id} className="px-4 py-2.5"><span className="font-mono text-xs text-slate-500">{s.code}</span> — <span className="font-medium text-slate-800">{s.name}</span></li>
              ))}
            </ul>
          )}
          <Pagination meta={suppliers?.meta} />
        </SectionCard>

        <SectionCard title={<span className="inline-flex items-center gap-1.5"><Users className="h-4 w-4 text-slate-400" /> Pelanggan ({customers?.total ?? (customers?.data || []).length})</span>} bodyClassName="p-0">
          {(customers?.data || []).length === 0 ? (
            <Empty title="Belum ada pelanggan" className="py-8" />
          ) : (
            <ul className="divide-y divide-slate-100 text-sm">
              {customers.data.map((s: any) => (
                <li key={s.id} className="px-4 py-2.5"><span className="font-mono text-xs text-slate-500">{s.code}</span> — <span className="font-medium text-slate-800">{s.name}</span></li>
              ))}
            </ul>
          )}
          <Pagination meta={customers?.meta} />
        </SectionCard>
      </div>
    </div>
  );
}
