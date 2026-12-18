import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, FileText } from 'lucide-react';
import {
  Btn, Card, Empty, PageHeader, SectionCard, StatusBadge, Table, TableWrap, Tbody, Td, Th, Thead, Tr, btnClass,
} from '../../Components/ui';
import { fmtIDR, fmtNum } from '../../lib/utils';

export default function OrderDetail({ order, canUpdate = false }: any) {
  const cancelForm = useForm({});
  const cancelOrder = (e: any) => {
    e.preventDefault();
    if (window.confirm(`Batalkan Sales Order ${order.document_number}?`)) {
      cancelForm.post(`/sales/orders/${order.id}/cancel`, { preserveScroll: true });
    }
  };
  return (
    <div className="space-y-5">
      <Head title={`SO ${order.document_number} — iPOS Web V2`} />
      <PageHeader
        title={`Sales Order ${order.document_number}`}
        subtitle="Dokumen quotation/pesanan jual. Tidak mengurangi stok sampai invoice penjualan diposting."
        breadcrumbs={[{ label: 'Penjualan', href: '/sales/orders' }, { label: 'Pesanan Jual (SO)', href: '/sales/orders' }, { label: order.document_number }]}
        action={(
          <>
            {order.status === 'open' && canUpdate && (
              <form onSubmit={cancelOrder}>
                <Btn type="submit" variant="outline" loading={cancelForm.processing}>Batalkan SO</Btn>
              </form>
            )}
            <a href={`/sales/orders/${order.id}/quotation`} className={btnClass('primary')}><FileText className="h-4 w-4" /> Quotation PDF</a>
            <Link href="/sales/orders" className={btnClass('outline')}><ArrowLeft className="h-4 w-4" /> Kembali</Link>
          </>
        )}
      />

      <Card className="p-4 sm:p-5">
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <div>
            <div className="text-xs text-slate-500">Pelanggan</div>
            <div className="mt-1 text-sm font-semibold text-slate-900">{order.customer_name || order.customer?.name || 'Umum'}</div>
          </div>
          <div>
            <div className="text-xs text-slate-500">Tanggal</div>
            <div className="mt-1 text-sm font-medium text-slate-800">{String(order.transaction_date || '').slice(0, 10) || '—'}</div>
          </div>
          <div>
            <div className="text-xs text-slate-500">Status</div>
            <div className="mt-1"><StatusBadge status={order.status} /></div>
          </div>
          <div>
            <div className="text-xs text-slate-500">Total</div>
            <div className="mt-1 text-base font-bold tabular-nums text-slate-900">Rp {fmtIDR(order.grand_total)}</div>
          </div>
          <div>
            <div className="text-xs text-slate-500">DP</div>
            <div className="mt-1 text-sm font-medium tabular-nums text-slate-800">Rp {fmtIDR(order.dp_amount)}</div>
          </div>
          {order.valid_until && (
            <div>
              <div className="text-xs text-slate-500">Berlaku s.d.</div>
              <div className="mt-1 text-sm font-medium text-slate-800">{String(order.valid_until).slice(0, 10)}</div>
            </div>
          )}
        </div>
      </Card>

      <SectionCard title="Item Pesanan" bodyClassName="p-0">
        <TableWrap>
          <Table className="min-w-[640px]">
            <Thead>
              <tr>
                <Th>Item</Th>
                <Th className="text-right">Qty</Th>
                <Th className="text-right">Harga Satuan</Th>
              </tr>
            </Thead>
            <Tbody>
              {(order.items || []).length === 0 && (
                <tr><td colSpan={3}><Empty title="Tidak ada item" /></td></tr>
              )}
              {(order.items || []).map((i: any) => (
                <Tr key={i.id}>
                  <Td className="font-medium text-slate-800">{i.item_name || i.item?.name || '—'}</Td>
                  <Td className="whitespace-nowrap text-right tabular-nums">{fmtNum(i.qty_unit)} <span className="text-xs text-slate-400">/ {fmtNum(i.qty_base)} base</span></Td>
                  <Td className="whitespace-nowrap text-right tabular-nums">Rp {fmtIDR(i.unit_price)}</Td>
                </Tr>
              ))}
            </Tbody>
          </Table>
        </TableWrap>
      </SectionCard>
    </div>
  );
}
