import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Plus, Printer } from 'lucide-react';
import {
  Card, Empty, PageHeader, SectionCard, StatusBadge, Table, TableWrap, Tbody, Td, Th, Thead, Tr, btnClass,
} from '../../Components/ui';
import { fmtIDR, fmtNum } from '../../lib/utils';

export default function InvoiceDetail({ invoice }: any) {
  const meta = [
    { label: 'Pelanggan', value: invoice.customer_name || invoice.customer?.name || 'Umum' },
    { label: 'Tanggal', value: String(invoice.transaction_date || '').slice(0, 10) || '—' },
    { label: 'Total', value: `Rp ${fmtIDR(invoice.grand_total)}`, strong: true },
    { label: 'Sisa Piutang', value: `Rp ${fmtIDR(invoice.outstanding)}`, strong: true },
    { label: 'Status Bayar', value: <StatusBadge status={invoice.payment_status} /> },
    { label: 'HPP', value: `Rp ${fmtIDR(invoice.cogs_amount)}` },
    { label: 'DP Terpakai', value: `Rp ${fmtIDR(invoice.dp_applied_amount)}` },
    { label: 'Credit Terpakai', value: `Rp ${fmtIDR(invoice.credit_applied_amount)}` },
  ];

  return (
    <div className="space-y-5">
      <Head title={`Invoice ${invoice.document_number} — iPOS Web V2`} />
      <PageHeader
        title={`Invoice ${invoice.document_number}`}
        subtitle="Rincian invoice penjualan, status pembayaran, dan komisi salesperson."
        breadcrumbs={[{ label: 'Penjualan', href: '/sales/invoices' }, { label: 'Penjualan', href: '/sales/invoices' }, { label: invoice.document_number }]}
        action={(
          <>
            {invoice.channel === 'pos' && (
              <Link href="/sales/pos" className={btnClass('success')}><Plus className="h-4 w-4" /> Transaksi Baru</Link>
            )}
            <a href={`/sales/invoices/${invoice.id}/receipt`} className={btnClass('primary')}><Printer className="h-4 w-4" /> Reprint Struk</a>
            <Link href="/sales/invoices" className={btnClass('outline')}><ArrowLeft className="h-4 w-4" /> Kembali</Link>
          </>
        )}
      />

      <Card className="p-4 sm:p-5">
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          {meta.map((m) => (
            <div key={m.label}>
              <div className="text-xs text-slate-500">{m.label}</div>
              <div className={`mt-1 ${m.strong ? 'text-base font-bold tabular-nums text-slate-900' : 'text-sm font-medium text-slate-800'}`}>{m.value}</div>
            </div>
          ))}
        </div>
      </Card>

      <SectionCard title="Item Penjualan" bodyClassName="p-0">
        <TableWrap>
          <Table className="min-w-[820px]">
            <Thead>
              <tr>
                <Th>Item</Th>
                <Th className="text-right">Qty</Th>
                <Th className="text-right">Harga</Th>
                <Th className="text-right">Diskon</Th>
                <Th className="text-right">Total</Th>
                <Th className="text-right">HPP</Th>
              </tr>
            </Thead>
            <Tbody>
              {(invoice.items || []).length === 0 && (
                <tr><td colSpan={6}><Empty title="Tidak ada item" /></td></tr>
              )}
              {(invoice.items || []).map((i: any) => (
                <Tr key={i.id}>
                  <Td className="font-medium text-slate-800">{i.item_name || i.item?.name || '—'}</Td>
                  <Td className="whitespace-nowrap text-right tabular-nums">{fmtNum(i.qty_unit)} <span className="text-xs text-slate-400">({fmtNum(i.qty_base)} base)</span></Td>
                  <Td className="whitespace-nowrap text-right tabular-nums">Rp {fmtIDR(i.unit_price)}</Td>
                  <Td className="whitespace-nowrap text-right tabular-nums">Rp {fmtIDR(i.discount_amount)}</Td>
                  <Td className="whitespace-nowrap text-right font-medium tabular-nums">Rp {fmtIDR(i.line_total)}</Td>
                  <Td className="whitespace-nowrap text-right tabular-nums text-slate-500">Rp {fmtIDR(i.cogs_amount)}</Td>
                </Tr>
              ))}
            </Tbody>
          </Table>
        </TableWrap>
      </SectionCard>

      <SectionCard title="Salesperson & Komisi" bodyClassName="p-0">
        {(invoice.salespeople || []).length === 0 ? (
          <Empty title="Tidak ada salesperson" description="Invoice ini tidak memiliki data salesperson." />
        ) : (
          <ul className="divide-y divide-slate-100">
            {(invoice.salespeople || []).map((s: any) => (
              <li key={s.id} className="flex flex-col gap-1 px-4 py-3 text-sm sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <span className="font-medium text-slate-800">Slot {s.slot}: {s.salesperson?.name || '—'}</span>
                <span className="text-slate-600">
                  Komisi: {s.commission_amount !== null && s.commission_amount !== undefined ? `Rp ${fmtIDR(s.commission_amount)}` : <span className="text-amber-700">BLOCKED (belum dikonfigurasi)</span>}
                </span>
              </li>
            ))}
          </ul>
        )}
      </SectionCard>
    </div>
  );
}
