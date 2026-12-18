import { useState } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { Badge, Btn, Card, Empty, FormError, Input, PageHeader, Pagination, Select, StatusBadge, Table, TableWrap, Tbody, Td, Th, Thead, Tr, Textarea } from '../../Components/ui';
import { LinesEditor } from '../../Components/LineEditor';
import { Plus } from 'lucide-react';
import { fmtIDR } from '../../lib/utils';

export { LinesEditor };

export default function Orders({ orders, suppliers, items, warehouses, units, filters }: any) {
  const [lines, setLines] = useState<any[]>([]);
  const form = useForm({ transaction_date: new Date().toISOString().slice(0, 10), expected_date: '', supplier_id: '', warehouse_id: '', note: '', items: lines });
  const submit = (e: any) => {
    e.preventDefault();
    form.transform(() => ({ ...form.data, items: lines }));
    form.post('/purchases/orders', { preserveScroll: true, onSuccess: () => { setLines([]); form.reset('expected_date', 'note'); } });
  };
  const data = orders?.data ?? [];
  const meta = orders?.meta;
  const hasError = Object.keys(form.errors || {}).length > 0;

  return (
    <div className="space-y-5">
      <Head title="Pesanan Pembelian (PO) — iPOS Web V2" />
      <PageHeader
        title="Pesanan Pembelian (PO)"
        subtitle="PO adalah rencana pembelian dan tidak menambah stok sampai dokumen Pembelian diposting."
      />

      <Card className="p-4 sm:p-5">
        <form onSubmit={submit} className="space-y-4">
          <div className="flex items-center gap-2 border-b border-slate-100 pb-3">
            <span className="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><Plus className="h-4 w-4" /></span>
            <h2 className="text-sm font-semibold text-slate-800">Buat Pesanan Pembelian Baru</h2>
          </div>
          {hasError && <FormError errors={form.errors} />}
          <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <Input label="Tanggal" type="date" required value={form.data.transaction_date} onChange={(e: any) => form.setData('transaction_date', e.target.value)} error={form.errors.transaction_date} />
            <Input label="Estimasi Terima" type="date" value={form.data.expected_date} onChange={(e: any) => form.setData('expected_date', e.target.value)} error={form.errors.expected_date} />
            <Select label="Supplier" required value={form.data.supplier_id} onChange={(e: any) => form.setData('supplier_id', e.target.value)} error={form.errors.supplier_id}>
              <option value="">— Pilih supplier —</option>
              {(suppliers || []).map((s: any) => <option key={s.id} value={s.id}>{s.code} — {s.name}</option>)}
            </Select>
            <Select label="Gudang" value={form.data.warehouse_id} onChange={(e: any) => form.setData('warehouse_id', e.target.value)} error={form.errors.warehouse_id}>
              <option value="">— Pilih gudang —</option>
              {(warehouses || []).map((s: any) => <option key={s.id} value={s.id}>{s.name}</option>)}
            </Select>
          </div>
          <LinesEditor items={items} units={units} warehouses={warehouses} lines={lines} setLines={setLines} />
          <Textarea label="Catatan" rows={2} value={form.data.note} onChange={(e: any) => form.setData('note', e.target.value)} placeholder="Catatan tambahan untuk pesanan ini (opsional)" error={form.errors.note} />
          <div className="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4">
            <p className="text-xs text-slate-400">Total akhir dihitung oleh sistem saat PO disimpan.</p>
            <Btn type="submit" loading={form.processing} disabled={lines.length === 0}>Buat PO</Btn>
          </div>
        </form>
      </Card>

      <Card>
        <div className="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 sm:px-5">
          <h2 className="text-sm font-semibold text-slate-800">Daftar Pesanan Pembelian</h2>
          <span className="text-xs text-slate-400">{meta?.total ?? data.length} dokumen</span>
        </div>
        <TableWrap>
          <Table className="min-w-[760px]">
            <Thead>
              <tr>
                <Th>Nomor</Th>
                <Th>Tanggal</Th>
                <Th>Supplier</Th>
                <Th>Total</Th>
                <Th>Status</Th>
              </tr>
            </Thead>
            <Tbody>
              {data.length === 0 && (
                <tr>
                  <td colSpan={5}>
                    <Empty title="Belum ada pesanan pembelian" description="Buat PO pertama melalui formulir di atas." />
                  </td>
                </tr>
              )}
              {data.map((o: any) => (
                <Tr key={o.id}>
                  <Td>
                    <Link className="font-medium text-indigo-600 hover:text-indigo-800 hover:underline" href={`/purchases/orders/${o.id}`}>{o.document_number}</Link>
                  </Td>
                  <Td className="whitespace-nowrap text-slate-500">{String(o.transaction_date || '').slice(0, 10) || '—'}</Td>
                  <Td>{o.supplier_name || o.supplier?.name || '—'}</Td>
                  <Td className="whitespace-nowrap font-medium tabular-nums">Rp {fmtIDR(o.grand_total)}</Td>
                  <Td><StatusBadge status={o.status} /></Td>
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
