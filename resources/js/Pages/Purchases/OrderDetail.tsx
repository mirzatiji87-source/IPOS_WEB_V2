import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import {
  Btn, Card, Empty, PageHeader, SectionCard, StatusBadge, Table, TableWrap, Tbody, Td, Th, Thead, Tr, btnClass,
} from '../../Components/ui';
import { fmtIDR, fmtNum } from '../../lib/utils';

export default function OrderDetail({ order, canUpdate = false }: any) {
  const cancelForm = useForm({});
  const cancelOrder = (e: any) => {
    e.preventDefault();
    if (window.confirm(`Batalkan Purchase Order ${order.document_number}?`)) {
      cancelForm.post(`/purchases/orders/${order.id}/cancel`, { preserveScroll: true });
    }
  };
  return (
    <div className="space-y-5">
      <Head title={`PO ${order.document_number} — iPOS Web V2`} />
      <PageHeader
        title={`Purchase Order ${order.document_number}`}
        subtitle="PO adalah rencana pembelian dan tidak menambah stok sampai dokumen pembelian diposting."
        breadcrumbs={[{ label: 'Pembelian', href: '/purchases/invoices' }, { label: 'Pesanan (PO)', href: '/purchases/orders' }, { label: order.document_number }]}
        action={(
          <>
            {order.status === 'open' && canUpdate && (
              <form onSubmit={cancelOrder}>
                <Btn type="submit" variant="outline" loading={cancelForm.processing}>Batalkan PO</Btn>
              </form>
            )}
            <Link href="/purchases/orders" className={btnClass('outline')}><ArrowLeft className="h-4 w-4" /> Kembali</Link>
          </>
        )}
      />

      <Card className="p-4 sm:p-5">
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <div>
            <div className="text-xs text-slate-500">Supplier</div>
            <div className="mt-1 text-sm font-semibold text-slate-900">{order.supplier_name || order.supplier?.name || '—'}</div>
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
        </div>
      </Card>

      <SectionCard title="Item Pesanan" bodyClassName="p-0">
        <TableWrap>
          <Table className="min-w-[720px]">
            <Thead>
              <tr>
                <Th>Item</Th>
                <Th className="text-right">Qty</Th>
                <Th className="text-right">Harga Satuan</Th>
                <Th className="text-right">Qty Diterima</Th>
              </tr>
            </Thead>
            <Tbody>
              {(order.items || []).length === 0 && (
                <tr><td colSpan={4}><Empty title="Tidak ada item" /></td></tr>
              )}
              {(order.items || []).map((i: any) => (
                <Tr key={i.id}>
                  <Td className="font-medium text-slate-800">{i.item_name || i.item?.name || '—'}</Td>
                  <Td className="whitespace-nowrap text-right tabular-nums">{fmtNum(i.qty_unit)} <span className="text-xs text-slate-400">/ {fmtNum(i.qty_base)} base</span></Td>
                  <Td className="whitespace-nowrap text-right tabular-nums">Rp {fmtIDR(i.unit_price)}</Td>
                  <Td className="whitespace-nowrap text-right tabular-nums">{fmtNum(i.received_qty_base)} <span className="text-xs text-slate-400">base</span></Td>
                </Tr>
              ))}
            </Tbody>
          </Table>
        </TableWrap>
      </SectionCard>
    </div>
  );
}
