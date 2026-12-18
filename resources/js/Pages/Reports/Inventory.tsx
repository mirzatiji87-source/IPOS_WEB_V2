import { Head } from '@inertiajs/react';
import { Boxes, Download } from 'lucide-react';
import {
  Badge, Card, Empty, PageHeader, Pagination, SectionCard, Table, TableWrap, Tbody, Td, Th, Thead, Tr, btnClass,
} from '../../Components/ui';
import { ReportFilters, buildQuery } from '../../Components/ReportFilters';
import { fmtNum } from '../../lib/utils';

const serialStatusLabel: Record<string, string> = { in_stock: 'In Stock', sold: 'Sold', returned: 'Returned' };

export default function InventoryReport({ ins, outs, transfers, serials, serialHistory, lowStock, filters }: any) {
  const q = buildQuery(filters);
  return (
    <div className="space-y-5">
      <Head title="Laporan Persediaan — iPOS Web V2" />
      <PageHeader
        title="Laporan Persediaan"
        subtitle={`Mutasi item masuk/keluar, transfer gudang, serial, dan stok minimum periode ${filters?.from || '—'} s.d. ${filters?.to || '—'}.`}
        icon={<Boxes className="h-4 w-4" />}
        action={<a className={btnClass('outline')} href={`/reports/export/stock-movements?${q}`}><Download className="h-4 w-4" /> Export Mutasi Stok (CSV)</a>}
      />
      <ReportFilters filters={filters} />

      <div className="grid gap-4 lg:grid-cols-2">
        <SectionCard title="Item Masuk" bodyClassName="p-0">
          {(ins?.data || []).length === 0 ? (
            <Empty title="Tidak ada item masuk" className="py-8" />
          ) : (
            <TableWrap>
              <Table className="min-w-[520px]">
                <Thead><tr><Th>Tanggal</Th><Th>Item</Th><Th className="text-right">Qty Base</Th><Th>Sumber</Th></tr></Thead>
                <Tbody>
                  {ins.data.map((r: any) => (
                    <Tr key={r.id}>
                      <Td className="whitespace-nowrap text-xs text-slate-500">{String(r.movement_date || '').slice(0, 10)}</Td>
                      <Td><span className="font-mono text-xs text-slate-500">{r.item?.code}</span> {r.item?.name ? `— ${r.item.name}` : ''}</Td>
                      <Td className="text-right font-medium tabular-nums text-emerald-700">+{fmtNum(r.qty_base)}</Td>
                      <Td className="font-mono text-xs text-slate-500">{r.source_type}#{r.source_id}</Td>
                    </Tr>
                  ))}
                </Tbody>
              </Table>
            </TableWrap>
          )}
          <Pagination meta={ins?.meta} />
        </SectionCard>

        <SectionCard title="Item Keluar" bodyClassName="p-0">
          {(outs?.data || []).length === 0 ? (
            <Empty title="Tidak ada item keluar" className="py-8" />
          ) : (
            <TableWrap>
              <Table className="min-w-[520px]">
                <Thead><tr><Th>Tanggal</Th><Th>Item</Th><Th className="text-right">Qty Base</Th><Th>Sumber</Th></tr></Thead>
                <Tbody>
                  {outs.data.map((r: any) => (
                    <Tr key={r.id}>
                      <Td className="whitespace-nowrap text-xs text-slate-500">{String(r.movement_date || '').slice(0, 10)}</Td>
                      <Td><span className="font-mono text-xs text-slate-500">{r.item?.code}</span> {r.item?.name ? `— ${r.item.name}` : ''}</Td>
                      <Td className="text-right font-medium tabular-nums text-red-600">{fmtNum(r.qty_base)}</Td>
                      <Td className="font-mono text-xs text-slate-500">{r.source_type}#{r.source_id}</Td>
                    </Tr>
                  ))}
                </Tbody>
              </Table>
            </TableWrap>
          )}
          <Pagination meta={outs?.meta} />
        </SectionCard>

        <SectionCard title="Transfer Gudang" bodyClassName="p-0">
          {(transfers?.data || []).length === 0 ? (
            <Empty title="Tidak ada transfer gudang" className="py-8" />
          ) : (
            <ul className="divide-y divide-slate-100 text-sm">
              {transfers.data.map((r: any) => (
                <li key={r.id} className="flex items-center justify-between gap-2 px-4 py-2.5">
                  <span className="font-medium text-slate-800">{r.document_number}</span>
                  <span className="text-xs text-slate-500">{String(r.transaction_date || '').slice(0, 10)} • {(r.items || []).length} item</span>
                </li>
              ))}
            </ul>
          )}
          <Pagination meta={transfers?.meta} />
        </SectionCard>

        <SectionCard title="Stok Minimum" subtitle="Item INV aktif dengan saldo di bawah atau sama dengan stok minimum." bodyClassName="p-0">
          {(lowStock || []).length === 0 ? (
            <Empty title="Semua stok aman" description="Tidak ada item yang berada di bawah stok minimum." className="py-8" />
          ) : (
            <TableWrap>
              <Table className="min-w-[420px]">
                <Thead><tr><Th>Item</Th><Th className="text-right">Min Stok</Th></tr></Thead>
                <Tbody>
                  {lowStock.map((r: any) => (
                    <Tr key={r.id}>
                      <Td><span className="font-mono text-xs text-slate-500">{r.code}</span> — <span className="font-medium text-slate-800">{r.name}</span></Td>
                      <Td className="text-right tabular-nums text-amber-700">{fmtNum(r.min_stock)}</Td>
                    </Tr>
                  ))}
                </Tbody>
              </Table>
            </TableWrap>
          )}
        </SectionCard>

        <SectionCard title="Serial Numbers" bodyClassName="p-0">
          {(serials?.data || []).length === 0 ? (
            <Empty title="Belum ada serial number" className="py-8" />
          ) : (
            <TableWrap>
              <Table className="min-w-[400px]">
                <Thead><tr><Th>Serial</Th><Th>Item</Th><Th>Status</Th></tr></Thead>
                <Tbody>
                  {(serials.data || []).slice(0, 20).map((r: any) => (
                    <Tr key={r.id}>
                      <Td className="font-mono text-xs font-medium text-slate-800">{r.serial_number}</Td>
                      <Td className="text-xs text-slate-500">{r.item?.code || '—'}</Td>
                      <Td><Badge tone={r.status === 'in_stock' ? 'green' : r.status === 'returned' ? 'amber' : 'slate'}>{serialStatusLabel[r.status] || r.status}</Badge></Td>
                    </Tr>
                  ))}
                </Tbody>
              </Table>
            </TableWrap>
          )}
          <Pagination meta={serials?.meta} />
        </SectionCard>

        <SectionCard title="Mutasi Serial" bodyClassName="p-0">
          {(serialHistory?.data || []).length === 0 ? (
            <Empty title="Belum ada mutasi serial" className="py-8" />
          ) : (
            <ul className="divide-y divide-slate-100 text-sm">
              {(serialHistory.data || []).slice(0, 20).map((r: any) => (
                <li key={r.id} className="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5">
                  <span className="font-mono text-xs font-medium text-slate-800">{r.serial_number?.serial_number || r.serialNumber?.serial_number || '—'}</span>
                  <span className="text-xs text-slate-500">{serialStatusLabel[r.from_status] || r.from_status || '—'} → <b className="text-slate-700">{serialStatusLabel[r.to_status] || r.to_status}</b></span>
                </li>
              ))}
            </ul>
          )}
          <Pagination meta={serialHistory?.meta} />
        </SectionCard>
      </div>
    </div>
  );
}
