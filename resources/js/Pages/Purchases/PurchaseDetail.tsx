import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import {
  Card, Empty, PageHeader, SectionCard, StatusBadge, Table, TableWrap, Tbody, Td, Th, Thead, Tr, btnClass,
} from '../../Components/ui';
import { fmtIDR, fmtNum } from '../../lib/utils';

export default function PurchaseDetail({ purchase }: any) {
  return (
    <div className="space-y-5">
      <Head title={`Pembelian ${purchase.document_number} — iPOS Web V2`} />
      <PageHeader
        title={`Pembelian ${purchase.document_number}`}
        subtitle="Rincian dokumen pembelian dan status pembayaran ke supplier."
        breadcrumbs={[{ label: 'Pembelian', href: '/purchases/invoices' }, { label: 'Pembelian', href: '/purchases/invoices' }, { label: purchase.document_number }]}
        action={<Link href="/purchases/invoices" className={btnClass('outline')}><ArrowLeft className="h-4 w-4" /> Kembali</Link>}
      />

      <Card className="p-4 sm:p-5">
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <div>
            <div className="text-xs text-slate-500">Supplier</div>
            <div className="mt-1 text-sm font-semibold text-slate-900">{purchase.supplier_name || purchase.supplier?.name || '—'}</div>
          </div>
          <div>
            <div className="text-xs text-slate-500">Tanggal</div>
            <div className="mt-1 text-sm font-medium text-slate-800">{String(purchase.transaction_date || '').slice(0, 10) || '—'}</div>
          </div>
          <div>
            <div className="text-xs text-slate-500">Total</div>
            <div className="mt-1 text-base font-bold tabular-nums text-slate-900">Rp {fmtIDR(purchase.grand_total)}</div>
          </div>
          <div>
            <div className="text-xs text-slate-500">Status Bayar</div>
            <div className="mt-1 flex flex-wrap items-center gap-2">
              <StatusBadge status={purchase.payment_status} />
              <span className="text-xs tabular-nums text-slate-500">Dibayar Rp {fmtIDR(purchase.paid_amount)}</span>
            </div>
          </div>
        </div>
      </Card>

      <SectionCard title="Item Pembelian" bodyClassName="p-0">
        <TableWrap>
          <Table className="min-w-[720px]">
            <Thead>
              <tr>
                <Th>Item</Th>
                <Th className="text-right">Qty Base</Th>
                <Th className="text-right">Unit Cost</Th>
                <Th className="text-right">Total</Th>
              </tr>
            </Thead>
            <Tbody>
              {(purchase.items || []).length === 0 && (
                <tr><td colSpan={4}><Empty title="Tidak ada item" /></td></tr>
              )}
              {(purchase.items || []).map((i: any) => (
                <Tr key={i.id}>
                  <Td className="font-medium text-slate-800">{i.item_name || i.item?.name || '—'}</Td>
                  <Td className="whitespace-nowrap text-right tabular-nums">{fmtNum(i.qty_base)}</Td>
                  <Td className="whitespace-nowrap text-right tabular-nums">Rp {fmtIDR(i.unit_cost)}</Td>
                  <Td className="whitespace-nowrap text-right font-medium tabular-nums">Rp {fmtIDR(i.line_total)}</Td>
                </Tr>
              ))}
            </Tbody>
          </Table>
        </TableWrap>
      </SectionCard>
    </div>
  );
}
