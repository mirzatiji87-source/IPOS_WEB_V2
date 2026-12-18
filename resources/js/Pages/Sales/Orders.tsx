import { useState } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { FileText, Plus, Search } from 'lucide-react';
import {
  Btn, Card, Empty, FormError, Input, PageHeader, Pagination, Select, StatusBadge, Table, TableWrap, Tbody, Td, Th, Thead, Tr, Textarea, btnClass,
} from '../../Components/ui';
import { LinesEditor } from '../../Components/LineEditor';
import { fmtIDR } from '../../lib/utils';

export default function SalesOrders({ orders, customers, items, salespeople, warehouses, units, filters }: any) {
  const [lines, setLines] = useState<any[]>([]);
  const [sps, setSps] = useState<string[]>(['', '', '', '']);
  const form = useForm({
    transaction_date: new Date().toISOString().slice(0, 10), valid_until: '', customer_id: '', warehouse_id: '', note: '',
    salesperson_ids: [] as string[], items: [] as any[],
  });
  const data = orders?.data ?? [];
  const meta = orders?.meta;
  const hasError = Object.keys(form.errors || {}).length > 0;

  const submit = (e: any) => {
    e.preventDefault();
    form.transform(() => ({ ...form.data, salesperson_ids: Object.fromEntries(sps.map((v, idx) => [idx + 1, v]).filter(([, v]) => v)), items: lines }));
    form.post('/sales/orders', {
      preserveScroll: true,
      onSuccess: () => { setLines([]); setSps(['', '', '', '']); form.reset('customer_id', 'warehouse_id', 'note', 'valid_until'); },
    });
  };
  const setSlot = (slot: number, value: string) => {
    const a = [...sps];
    a[slot] = value;
    setSps(a);
  };

  return (
    <div className="space-y-5">
      <Head title="Pesanan Jual (SO) — iPOS Web V2" />
      <PageHeader
        title="Pesanan Jual / Quotation (SO)"
        subtitle={<>SO berfungsi sebagai quotation dan <b>tidak mengurangi stok</b>. Cetak SO untuk penawaran harga ke pelanggan.</>}
        icon={<FileText className="h-4 w-4" />}
      />

      <Card className="p-4 sm:p-5">
        <form onSubmit={submit} className="space-y-4">
          <div className="flex items-center gap-2 border-b border-slate-100 pb-3">
            <span className="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><Plus className="h-4 w-4" /></span>
            <h2 className="text-sm font-semibold text-slate-800">Buat Pesanan Jual Baru</h2>
          </div>
          {hasError && <FormError errors={form.errors} />}
          <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <Input label="Tanggal" type="date" required value={form.data.transaction_date} onChange={(e: any) => form.setData('transaction_date', e.target.value)} error={form.errors.transaction_date} />
            <Input label="Berlaku s.d." type="date" value={form.data.valid_until} onChange={(e: any) => form.setData('valid_until', e.target.value)} error={form.errors.valid_until} />
            <Select label="Pelanggan" required value={form.data.customer_id} onChange={(e: any) => form.setData('customer_id', e.target.value)} error={form.errors.customer_id}>
              <option value="">— Pilih pelanggan —</option>
              {(customers || []).map((s: any) => <option key={s.id} value={s.id}>{s.code} — {s.name}</option>)}
            </Select>
            <Select label="Gudang" value={form.data.warehouse_id} onChange={(e: any) => form.setData('warehouse_id', e.target.value)} error={form.errors.warehouse_id}>
              <option value="">— Pilih gudang —</option>
              {(warehouses || []).map((s: any) => <option key={s.id} value={s.id}>{s.name}</option>)}
            </Select>
          </div>

          <div>
            <span className="text-xs font-medium text-slate-600">Salesperson (maksimal 4)</span>
            <div className="mt-1.5 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
              {[0, 1, 2, 3].map((slot) => (
                <Select key={slot} aria-label={`Salesperson slot ${slot + 1}`} value={sps[slot] || ''} onChange={(e: any) => setSlot(slot, e.target.value)} error={(form.errors as any)[`salesperson_ids.${slot}`]}>
                  <option value="">— Slot {slot + 1} —</option>
                  {(salespeople || []).map((s: any) => (
                    <option key={s.id} value={s.id} disabled={sps.some((v, idx) => idx !== slot && v === String(s.id))}>{s.name}</option>
                  ))}
                </Select>
              ))}
            </div>
          </div>

          <LinesEditor items={items} units={units} warehouses={warehouses} lines={lines} setLines={setLines} />
          <Textarea label="Catatan" rows={2} value={form.data.note} onChange={(e: any) => form.setData('note', e.target.value)} error={form.errors.note} placeholder="Catatan untuk customer (opsional)" />
          <div className="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4">
            <p className="text-xs text-slate-400">Total dihitung sistem saat SO disimpan. Stok tidak berubah.</p>
            <Btn type="submit" loading={form.processing} disabled={lines.length === 0 || form.processing}>Buat SO</Btn>
          </div>
        </form>
      </Card>

      <Card>
        <div className="flex flex-col gap-2 border-b border-slate-100 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
          <div>
            <h2 className="text-sm font-semibold text-slate-800">Daftar Pesanan Jual</h2>
            <p className="text-xs text-slate-400">{meta?.total ?? data.length} dokumen</p>
          </div>
          <form method="get" action="/sales/orders" className="flex items-center gap-2">
            <div className="relative">
              <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
              <input name="search" defaultValue={filters?.search || ''} placeholder="Cari nomor SO..." aria-label="Cari nomor SO" className="w-48 rounded-lg border border-slate-300 bg-white py-1.5 pl-8 pr-3 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15" />
            </div>
            <Btn type="submit" variant="outline" size="sm">Cari</Btn>
            {filters?.search && <Link href="/sales/orders" className="text-xs text-slate-500 hover:text-slate-700">Reset</Link>}
          </form>
        </div>
        <TableWrap>
          <Table className="min-w-[760px]">
            <Thead>
              <tr>
                <Th>Nomor</Th>
                <Th>Tanggal</Th>
                <Th>Pelanggan</Th>
                <Th className="text-right">Total</Th>
                <Th>Status</Th>
                <Th className="text-right">Aksi</Th>
              </tr>
            </Thead>
            <Tbody>
              {data.length === 0 && (
                <tr><td colSpan={6}><Empty title="Belum ada pesanan jual" description="Buat SO melalui formulir di atas." /></td></tr>
              )}
              {data.map((o: any) => (
                <Tr key={o.id}>
                  <Td><Link className="font-medium text-indigo-600 hover:underline" href={`/sales/orders/${o.id}`}>{o.document_number}</Link></Td>
                  <Td className="whitespace-nowrap text-slate-500">{String(o.transaction_date || '').slice(0, 10)}</Td>
                  <Td className="font-medium text-slate-800">{o.customer_name || o.customer?.name || '—'}</Td>
                  <Td className="whitespace-nowrap text-right font-medium tabular-nums">Rp {fmtIDR(o.grand_total)}</Td>
                  <Td><StatusBadge status={o.status}>{o.status}</StatusBadge></Td>
                  <Td className="text-right">
                    <div className="inline-flex items-center justify-end gap-1.5">
                      <Link href={`/sales/orders/${o.id}`} className={btnClass('ghost', 'sm')}>Detail</Link>
                      <a className={btnClass('outline', 'sm')} href={`/sales/orders/${o.id}/quotation`}>Quotation PDF</a>
                    </div>
                  </Td>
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
