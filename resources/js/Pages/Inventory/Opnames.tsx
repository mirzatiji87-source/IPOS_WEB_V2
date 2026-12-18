import { useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { ClipboardCheck, Plus, Trash2 } from 'lucide-react';
import {
  Alert, Btn, Card, Empty, FormError, Input, PageHeader, Pagination, Select, StatusBadge, Table, TableWrap, Tbody, Td, Th, Thead, Tr,
} from '../../Components/ui';

export default function Opnames({ opnames, warehouses, items }: any) {
  const [rows, setRows] = useState<any[]>([{ item_id: '', physical_qty: '0', reason: '' }]);
  const form = useForm({ transaction_date: new Date().toISOString().slice(0, 10), warehouse_id: '', note: '', items: [] as any[] });
  const submit = (e: any) => {
    e.preventDefault();
    form.transform(() => ({ ...form.data, items: rows }));
    form.post('/inventory/opnames', {
      preserveScroll: true,
      onSuccess: () => { setRows([{ item_id: '', physical_qty: '0', reason: '' }]); form.reset('note'); },
    });
  };
  const upd = (i: number, k: string, v: string) => setRows(rows.map((r, idx) => (idx === i ? { ...r, [k]: v } : r)));
  const history = opnames?.data ?? [];
  const meta = opnames?.meta;
  const hasError = Object.keys(form.errors || {}).length > 0;

  return (
    <div className="space-y-5">
      <Head title="Opname Stok — iPOS Web V2" />
      <PageHeader
        title="Opname Stok"
        subtitle="Sistem membandingkan saldo ledger dengan hasil hitung fisik. Selisih diposting sebagai penyesuaian stok beserta alasan."
        icon={<ClipboardCheck className="h-4 w-4" />}
      />
      <Alert tone="warning" title="Approval berjenjang berstatus BLOCKED">
        Opname yang diposting langsung tercatat posted dan approved atas nama user saat ini. Alur approval/void/reversal dokumen belum tersedia.
      </Alert>

      <Card className="p-4 sm:p-5">
        <form onSubmit={submit} className="space-y-4">
          {hasError && <FormError errors={form.errors} />}
          <div className="grid gap-3 sm:grid-cols-3">
            <Input label="Tanggal" type="date" required value={form.data.transaction_date} onChange={(e: any) => form.setData('transaction_date', e.target.value)} error={form.errors.transaction_date} />
            <Select label="Gudang" value={form.data.warehouse_id} onChange={(e: any) => form.setData('warehouse_id', e.target.value)} error={form.errors.warehouse_id}>
              <option value="">— Pilih gudang —</option>
              {(warehouses || []).map((w: any) => <option key={w.id} value={w.id}>{w.name}</option>)}
            </Select>
            <Input label="Catatan" value={form.data.note} onChange={(e: any) => form.setData('note', e.target.value)} error={form.errors.note} placeholder="Catatan opname (opsional)" />
          </div>

          <div className="space-y-2 border-t border-slate-100 pt-4">
            <div className="flex items-center justify-between">
              <h3 className="text-sm font-semibold text-slate-800">Daftar Hitung Fisik</h3>
              <span className="text-xs text-slate-400">{rows.length} baris</span>
            </div>
            {rows.map((r, i) => (
              <div key={i} className="grid gap-2 rounded-xl border border-slate-200 bg-slate-50/60 p-3 sm:grid-cols-12 sm:items-end">
                <Select label="Item" required value={r.item_id} onChange={(e: any) => upd(i, 'item_id', e.target.value)} error={(form.errors as any)[`items.${i}.item_id`]} containerClassName="sm:col-span-5">
                  <option value="">— Pilih item —</option>
                  {(items || []).map((it: any) => <option key={it.id} value={it.id}>{it.code} — {it.name}</option>)}
                </Select>
                <Input label="Qty Fisik" type="number" inputMode="decimal" step="0.0001" min="0" required value={r.physical_qty} onChange={(e: any) => upd(i, 'physical_qty', e.target.value)} error={(form.errors as any)[`items.${i}.physical_qty`]} containerClassName="sm:col-span-3" />
                <Input label="Alasan Selisih" value={r.reason} onChange={(e: any) => upd(i, 'reason', e.target.value)} error={(form.errors as any)[`items.${i}.reason`]} placeholder="Opsional" containerClassName="sm:col-span-3" />
                <div className="sm:col-span-1">
                  <button type="button" onClick={() => setRows(rows.length > 1 ? rows.filter((_, x) => x !== i) : rows)} disabled={rows.length === 1} className="inline-flex h-10 w-full items-center justify-center rounded-lg border border-slate-200 bg-white text-red-500 transition hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-35 sm:w-10" aria-label="Hapus baris opname"><Trash2 className="h-4 w-4" /></button>
                </div>
              </div>
            ))}
            <Btn type="button" variant="outline" size="sm" icon={<Plus className="h-3.5 w-3.5" />} onClick={() => setRows([...rows, { item_id: '', physical_qty: '0', reason: '' }])}>Tambah Baris</Btn>
          </div>

          <div className="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4">
            <p className="text-xs text-slate-400">Item non-persediaan ditolak saat posting. Selisih dihitung terhadap saldo sistem.</p>
            <Btn type="submit" loading={form.processing} disabled={form.processing}>Posting Opname</Btn>
          </div>
        </form>
      </Card>

      <Card>
        <div className="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 sm:px-5">
          <h2 className="text-sm font-semibold text-slate-800">Riwayat Opname</h2>
          <span className="text-xs text-slate-400">{meta?.total ?? history.length} dokumen</span>
        </div>
        <TableWrap>
          <Table className="min-w-[680px]">
            <Thead>
              <tr><Th>Nomor</Th><Th>Tanggal</Th><Th>Gudang</Th><Th>Catatan</Th><Th>Status</Th></tr>
            </Thead>
            <Tbody>
              {history.length === 0 && (
                <tr><td colSpan={5}><Empty title="Belum ada riwayat opname" description="Dokumen opname yang diposting akan muncul di sini." /></td></tr>
              )}
              {history.map((o: any) => (
                <Tr key={o.id}>
                  <Td className="font-medium text-slate-800">{o.document_number}</Td>
                  <Td className="whitespace-nowrap text-slate-500">{String(o.transaction_date || '').slice(0, 10)}</Td>
                  <Td>{o.warehouse?.name || 'Semua gudang'}</Td>
                  <Td className="text-slate-500">{o.note || '—'}</Td>
                  <Td><StatusBadge status={o.status}>{o.status}</StatusBadge></Td>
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
