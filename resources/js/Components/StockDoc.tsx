import { useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { Boxes, Plus } from 'lucide-react';
import {
  Btn, Card, Empty, FormError, Input, PageHeader, Pagination, Select, StatusBadge, Table, TableWrap, Tbody, Td, Th, Thead, Tr,
} from './ui';
import { LinesEditor } from './LineEditor';

export function StockDoc({ title, endpoint, warehouses, items, units, isTransfer = false, isOut = false, subtitle, records, recordsMeta }: any) {
  const [lines, setLines] = useState<any[]>([]);
  const form = useForm({ transaction_date: new Date().toISOString().slice(0, 10), warehouse_id: '', from_warehouse_id: '', to_warehouse_id: '', note: '', reason: '', items: [] as any[] });
  const submit = (e: any) => {
    e.preventDefault();
    form.transform((d) => ({
      ...d,
      items: lines.map((l: any) => ({ item_id: l.item_id, unit_id: l.unit_id, qty_unit: l.qty_unit, unit_cost: l.unit_price, serial_numbers: l.serial_numbers })),
    }));
    form.post(endpoint, {
      preserveScroll: true,
      onSuccess: () => { setLines([]); form.reset('note', 'reason'); },
    });
  };
  const hasError = Object.keys(form.errors || {}).length > 0;
  const history = records?.data ?? [];
  const meta = recordsMeta ?? records?.meta;

  return (
    <div className="space-y-5">
      <Head title={`${title} — iPOS Web V2`} />
      <PageHeader
        title={title}
        subtitle={subtitle || (isTransfer ? 'Pindahkan stok antar gudang. Total stok perusahaan tidak berubah.' : 'Posting dokumen persediaan untuk memperbarui saldo stok dan kartu stok.')}
        icon={<Boxes className="h-4 w-4" />}
      />
      <Card className="p-4 sm:p-5">
        <form onSubmit={submit} className="space-y-4">
          <div className="flex items-center gap-2 border-b border-slate-100 pb-3">
            <span className="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><Boxes className="h-4 w-4" /></span>
            <h2 className="text-sm font-semibold text-slate-800">Form {title}</h2>
          </div>
          {hasError && <FormError errors={form.errors} />}
          <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <Input label="Tanggal" type="date" required value={form.data.transaction_date} onChange={(e: any) => form.setData('transaction_date', e.target.value)} error={form.errors.transaction_date} />
            {isTransfer ? (
              <>
                <Select label="Dari Gudang" required value={form.data.from_warehouse_id} onChange={(e: any) => form.setData('from_warehouse_id', e.target.value)} error={form.errors.from_warehouse_id}>
                  <option value="">— Pilih gudang asal —</option>
                  {(warehouses || []).map((w: any) => <option key={w.id} value={w.id}>{w.name}</option>)}
                </Select>
                <Select label="Ke Gudang" required value={form.data.to_warehouse_id} onChange={(e: any) => form.setData('to_warehouse_id', e.target.value)} error={form.errors.to_warehouse_id}>
                  <option value="">— Pilih gudang tujuan —</option>
                  {(warehouses || []).map((w: any) => <option key={w.id} value={w.id}>{w.name}</option>)}
                </Select>
              </>
            ) : (
              <Select label="Gudang" required value={form.data.warehouse_id} onChange={(e: any) => form.setData('warehouse_id', e.target.value)} error={form.errors.warehouse_id}>
                <option value="">— Pilih gudang —</option>
                {(warehouses || []).map((w: any) => <option key={w.id} value={w.id}>{w.name}</option>)}
              </Select>
            )}
            {isOut
              ? <Input label="Alasan" value={form.data.reason} onChange={(e: any) => form.setData('reason', e.target.value)} error={form.errors.reason} placeholder="Contoh: pemakaian internal" />
              : <Input label="Catatan" value={form.data.note} onChange={(e: any) => form.setData('note', e.target.value)} error={form.errors.note} placeholder="Catatan dokumen (opsional)" />}
          </div>
          <LinesEditor
            items={items}
            units={units}
            lines={lines}
            setLines={setLines}
            priceLabel={isOut ? 'Harga Satuan' : 'Harga Satuan / Biaya'}
            serialLabel="Serial (pisah koma)"
          />
          <p className="text-xs text-slate-400">Harga Satuan = biaya per satuan transaksi. Serial dipisah koma bila item serial.</p>
          <div className="flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
            <Btn type="submit" loading={form.processing} disabled={lines.length === 0 || form.processing} icon={<Plus className="h-4 w-4" />}>Posting {title}</Btn>
          </div>
        </form>
      </Card>

      {records !== undefined && (
        <Card>
          <div className="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 sm:px-5">
            <h2 className="text-sm font-semibold text-slate-800">Riwayat {title}</h2>
            <span className="text-xs text-slate-400">{meta?.total ?? history.length} dokumen</span>
          </div>
          <TableWrap>
            <Table className="min-w-[720px]">
              <Thead>
                <tr>
                  <Th>Nomor</Th>
                  <Th>Tanggal</Th>
                  <Th>{isTransfer ? 'Rute Gudang' : 'Gudang'}</Th>
                  <Th>{isOut ? 'Alasan' : 'Catatan'}</Th>
                  <Th>Status</Th>
                </tr>
              </Thead>
              <Tbody>
                {history.length === 0 && (
                  <tr><td colSpan={5}><Empty title={`Belum ada dokumen ${title.toLowerCase()}`} description="Dokumen yang diposting akan tercatat di sini." /></td></tr>
                )}
                {history.map((r: any) => (
                  <Tr key={r.id}>
                    <Td className="font-medium text-slate-800">{r.document_number}</Td>
                    <Td className="whitespace-nowrap text-slate-500">{String(r.transaction_date || '').slice(0, 10)}</Td>
                    <Td className="text-slate-700">
                      {isTransfer
                        ? `${r.from_warehouse?.name || r.fromWarehouse?.name || '—'} → ${r.to_warehouse?.name || r.toWarehouse?.name || '—'}`
                        : (r.warehouse?.name || '—')}
                    </Td>
                    <Td className="text-slate-500">{(isOut ? r.reason : r.note) || '—'}</Td>
                    <Td><StatusBadge status={r.status}>{r.status}</StatusBadge></Td>
                  </Tr>
                ))}
              </Tbody>
            </Table>
          </TableWrap>
          <Pagination meta={meta} />
        </Card>
      )}
    </div>
  );
}
