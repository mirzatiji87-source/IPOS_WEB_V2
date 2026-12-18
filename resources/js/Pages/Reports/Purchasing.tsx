import { Head } from '@inertiajs/react';
import { ShoppingCart } from 'lucide-react';
import {
  Empty, PageHeader, Pagination, SectionCard, StatusBadge, Table, TableWrap, Tbody, Td, Th, Thead, Tr,
} from '../../Components/ui';
import { ReportFilters } from '../../Components/ReportFilters';
import { fmtIDR } from '../../lib/utils';

function DocTable({ rows, columns, emptyText }: any) {
  if (!rows || rows.length === 0) return <Empty title={emptyText} description="Tidak ada data pada periode yang dipilih." className="py-8" />;
  return (
    <TableWrap>
      <Table className="min-w-[620px]">
        <Thead>
          <tr>
            {columns.map((c: any) => <Th key={c.key} className={c.align === 'right' ? 'text-right' : ''}>{c.label}</Th>)}
          </tr>
        </Thead>
        <Tbody>
          {rows.map((r: any, i: number) => (
            <Tr key={r.id ?? i}>
              {columns.map((c: any) => (
                <Td key={c.key} className={c.align === 'right' ? 'text-right tabular-nums' : ''}>
                  {c.render ? c.render(r) : (r[c.key] ?? '—')}
                </Td>
              ))}
            </Tr>
          ))}
        </Tbody>
      </Table>
    </TableWrap>
  );
}

export default function PurchasingReport({ orders, purchases, returns, filters }: any) {
  return (
    <div className="space-y-5">
      <Head title="Laporan Pembelian — iPOS Web V2" />
      <PageHeader
        title="Laporan Pembelian"
        subtitle={`Dokumen pesanan, pembelian terposting, dan retur pembelian periode ${filters?.from || '—'} s.d. ${filters?.to || '—'}.`}
        icon={<ShoppingCart className="h-4 w-4" />}
      />
      <ReportFilters filters={filters} />

      <SectionCard title="Pesanan Pembelian" bodyClassName="p-0">
        <DocTable
          rows={orders?.data}
          emptyText="Belum ada pesanan pembelian"
          columns={[
            { key: 'document_number', label: 'Nomor' },
            { key: 'supplier_name', label: 'Supplier' },
            { key: 'grand_total', label: 'Total', align: 'right', render: (r: any) => `Rp ${fmtIDR(r.grand_total)}` },
            { key: 'status', label: 'Status', render: (r: any) => <StatusBadge status={r.status}>{r.status}</StatusBadge> },
          ]}
        />
        <Pagination meta={orders?.meta} />
      </SectionCard>

      <SectionCard title="Pembelian" bodyClassName="p-0">
        <DocTable
          rows={purchases?.data}
          emptyText="Belum ada pembelian terposting"
          columns={[
            { key: 'document_number', label: 'Nomor' },
            { key: 'supplier_name', label: 'Supplier' },
            { key: 'grand_total', label: 'Total', align: 'right', render: (r: any) => `Rp ${fmtIDR(r.grand_total)}` },
            { key: 'payment_status', label: 'Status Bayar', render: (r: any) => <StatusBadge status={r.payment_status}>{r.payment_status}</StatusBadge> },
          ]}
        />
        <Pagination meta={purchases?.meta} />
      </SectionCard>

      <SectionCard title="Retur Pembelian" bodyClassName="p-0">
        <DocTable
          rows={returns?.data}
          emptyText="Belum ada retur pembelian"
          columns={[
            { key: 'document_number', label: 'Nomor' },
            { key: 'supplier_name', label: 'Supplier', render: (r: any) => r.supplier_name || r.supplier?.name || '—' },
            { key: 'grand_total', label: 'Total', align: 'right', render: (r: any) => `Rp ${fmtIDR(r.grand_total)}` },
          ]}
        />
        <Pagination meta={returns?.meta} />
      </SectionCard>
    </div>
  );
}
