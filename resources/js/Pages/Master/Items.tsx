import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Barcode, Pencil, Plus, Search, Trash2 } from 'lucide-react';
import {
  Badge, Btn, Card, Checkbox, Empty, FormError, Input, ItemPhoto, Modal, PageHeader, Pagination, Select, StatusBadge,
  Table, TableWrap, Tbody, Td, Textarea, Th, Thead, Tr, btnClass, useConfirm,
} from '../../Components/ui';
import { fmtIDR } from '../../lib/utils';

function FormSection({ title, description, children }: any) {
  return (
    <section className="space-y-3">
      <div className="border-b border-slate-100 pb-2">
        <h3 className="text-sm font-semibold text-slate-800">{title}</h3>
        {description && <p className="mt-0.5 text-xs text-slate-500">{description}</p>}
      </div>
      {children}
    </section>
  );
}

const emptyItem = () => ({
  code: '', barcode: '', name: '', type: 'INV', brand_id: '', category_id: '',
  base_unit_id: '', purchase_unit_id: '', sale_unit_id: '', min_stock: '0',
  cost_price: '0', sale_price: '0', is_serialized: false, earn_points: true,
  datasheet: '', tax_code: '', is_active: true, image: null as any, manage_relations: true,
  conversions: [] as any[], prices: [] as any[], discount_tiers: [] as any[], discount_periods: [] as any[],
});

export default function Items({ items, brands, categories, units, filters }: any) {
  const confirm = useConfirm();
  const [show, setShow] = useState(false);
  const [editing, setEditing] = useState<any>(null);
  const [deletingId, setDeletingId] = useState<any>(null);
  const form = useForm(emptyItem());
  const data = items?.data ?? [];
  const meta = items?.meta;

  const openCreate = () => {
    setEditing(null);
    form.clearErrors();
    form.setData(emptyItem() as any);
    setShow(true);
  };

  const openEdit = (r: any) => {
    form.clearErrors();
    setEditing(r);
    const tiers = r.discount_tiers ?? r.discountTiers ?? [];
    const periods = r.discount_periods ?? r.discountPeriods ?? [];
    form.setData({
      code: r.code || '', barcode: r.barcode || '', name: r.name || '', type: r.type || 'INV',
      brand_id: r.brand_id ? String(r.brand_id) : '', category_id: r.category_id ? String(r.category_id) : '',
      base_unit_id: r.base_unit_id ? String(r.base_unit_id) : '', purchase_unit_id: r.purchase_unit_id ? String(r.purchase_unit_id) : '',
      sale_unit_id: r.sale_unit_id ? String(r.sale_unit_id) : '',
      min_stock: r.min_stock != null ? String(r.min_stock) : '0', cost_price: r.cost_price != null ? String(r.cost_price) : '0',
      sale_price: r.sale_price != null ? String(r.sale_price) : '0',
      is_serialized: !!r.is_serialized, earn_points: r.earn_points !== false,
      datasheet: r.datasheet || '', tax_code: r.tax_code || '', is_active: r.is_active !== false,
      image: null, manage_relations: true,
      conversions: (r.conversions || []).map((c: any) => ({ from_unit_id: String(c.from_unit_id), to_unit_id: String(c.to_unit_id), factor: String(c.factor) })),
      prices: (r.prices || []).map((p: any) => ({ unit_id: p.unit_id ? String(p.unit_id) : '', min_qty: p.min_qty != null ? String(p.min_qty) : '', level: p.level || '', price: String(p.price ?? '0') })),
      discount_tiers: tiers.map((d: any) => ({ min_qty: String(d.min_qty), discount_percent: String(d.discount_percent), sequence: d.sequence })),
      discount_periods: periods.map((d: any) => ({ start_date: String(d.start_date || '').slice(0, 10), end_date: String(d.end_date || '').slice(0, 10), discount_percent: String(d.discount_percent) })),
    } as any);
    setShow(true);
  };

  const closeModal = () => {
    setShow(false);
    setEditing(null);
    form.clearErrors();
  };

  const submit = (e: any) => {
    e.preventDefault();
    const options = {
      forceFormData: true,
      preserveScroll: true,
      onSuccess: () => { setShow(false); setEditing(null); form.setData(emptyItem() as any); },
    };
    if (editing) {
      form.transform((data: any) => ({ ...data, _method: 'put' }));
      form.post(`/master/items/${editing.id}`, options);
    } else {
      form.transform((data: any) => data);
      form.post('/master/items', options);
    }
  };

  const destroy = async (row: any) => {
    const ok = await confirm({
      title: 'Nonaktifkan item?',
      message: <>Item <b>{row.code} — {row.name}</b> akan dinonaktifkan. Riwayat transaksi dan stok tetap tersimpan.</>,
      confirmLabel: 'Nonaktifkan',
      tone: 'danger',
    });
    if (!ok) return;
    setDeletingId(row.id);
    router.delete(`/master/items/${row.id}`, { preserveScroll: true, onFinish: () => setDeletingId(null) });
  };

  const hasError = Object.keys(form.errors || {}).length > 0;

  return (
    <div className="space-y-5">
      <Head title="Master Item — iPOS Web V2" />
      <PageHeader
        title="Master Item"
        subtitle="INV = barang, SRV = jasa, NON-INV = non-persediaan, ASM = rakitan (kode internal proyek). Qty transaksi tersimpan dalam satuan dasar."
        action={<Btn onClick={openCreate} icon={<Plus className="h-4 w-4" />}>Item Baru</Btn>}
      />

      <Card>
        <form method="get" action="/master/items" className="flex flex-col gap-2.5 p-4 lg:flex-row lg:items-end">
          <div className="min-w-0 flex-1">
            <label className="mb-1 block text-xs font-medium text-slate-600" htmlFor="item-search">Cari item</label>
            <div className="relative">
              <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
              <input id="item-search" name="search" defaultValue={filters?.search || ''} placeholder="Cari kode, nama, atau barcode..." className="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15" />
            </div>
          </div>
          <Select label="Tipe" name="type" defaultValue={filters?.type || ''} containerClassName="lg:w-40">
            <option value="">Semua Tipe</option>
            <option value="INV">INV — Barang</option>
            <option value="SRV">SRV — Jasa</option>
            <option value="NON-INV">NON-INV</option>
            <option value="ASM">ASM — Rakitan</option>
          </Select>
          <Select label="Brand" name="brand_id" defaultValue={filters?.brand_id || ''} containerClassName="lg:w-44">
            <option value="">Semua Brand</option>
            {(brands || []).map((b: any) => <option key={b.id} value={b.id}>{b.name}</option>)}
          </Select>
          <div className="flex gap-2">
            <Btn type="submit" variant="dark" icon={<Search className="h-4 w-4" />}>Filter</Btn>
            {(filters?.search || filters?.type || filters?.brand_id) && <Link href="/master/items" className={btnClass('outline')}>Reset</Link>}
          </div>
        </form>
      </Card>

      <Card>
        <div className="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 sm:px-5">
          <h2 className="text-sm font-semibold text-slate-800">Daftar Item</h2>
          <span className="text-xs text-slate-400">{meta?.total ?? data.length} item</span>
        </div>
        <TableWrap>
          <Table className="min-w-[860px]">
            <Thead>
              <tr>
                <Th>Kode</Th>
                <Th>Nama Item</Th>
                <Th>Tipe</Th>
                <Th>Barcode</Th>
                <Th className="text-right">Harga Jual</Th>
                <Th>Status</Th>
                <Th className="text-right">Aksi</Th>
              </tr>
            </Thead>
            <Tbody>
              {data.length === 0 && (
                <tr>
                  <td colSpan={7}>
                    <Empty
                      title={filters?.search || filters?.type || filters?.brand_id ? 'Item tidak ditemukan' : 'Belum ada item'}
                      description={filters?.search || filters?.type || filters?.brand_id ? 'Coba ubah kata kunci atau reset filter.' : 'Tambahkan item baru untuk mulai membuat transaksi.'}
                      action={<Btn onClick={openCreate} variant="outline" icon={<Plus className="h-4 w-4" />}>Tambah Item</Btn>}
                    />
                  </td>
                </tr>
              )}
              {data.map((r: any) => (
                <Tr key={r.id}>
                  <Td>
                    <Link href={`/master/items/${r.id}`} className="font-medium text-indigo-600 hover:text-indigo-800 hover:underline">{r.code}</Link>
                  </Td>
                  <Td>
                    <div className="flex items-center gap-2.5">
                      <ItemPhoto
                        path={r.image_path}
                        alt={`Foto ${r.name}`}
                        className="h-9 w-9 shrink-0 rounded-lg object-cover ring-1 ring-slate-200"
                        iconClassName="h-3.5 w-3.5"
                      />
                      <Link href={`/master/items/${r.id}`} className="font-medium text-slate-800 hover:text-indigo-700">{r.name}</Link>
                    </div>
                  </Td>
                  <Td><Badge tone={r.type === 'INV' ? 'blue' : r.type === 'SRV' ? 'violet' : r.type === 'ASM' ? 'amber' : 'slate'}>{r.type}</Badge></Td>
                  <Td className="font-mono text-xs text-slate-500">{r.barcode || '—'}</Td>
                  <Td className="whitespace-nowrap text-right font-medium tabular-nums">Rp {fmtIDR(r.sale_price)}</Td>
                  <Td>{r.is_active ? <Badge tone="green">Aktif</Badge> : <Badge tone="red">Nonaktif</Badge>}</Td>
                  <Td className="text-right">
                    <div className="inline-flex items-center gap-1">
                      <button
                        type="button"
                        onClick={() => openEdit(r)}
                        className="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-600"
                        title="Ubah"
                        aria-label={`Ubah ${r.code}`}
                      >
                        <Pencil className="h-3.5 w-3.5" />
                      </button>
                      <a href={`/master/items/${r.id}/barcode`} className="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-600" title="Cetak Barcode" aria-label={`Cetak barcode ${r.code}`}>
                        <Barcode className="h-3.5 w-3.5" />
                      </a>
                      <button
                        type="button"
                        onClick={() => destroy(r)}
                        disabled={!r.is_active || deletingId === r.id}
                        className="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-red-500 transition hover:border-red-200 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-35"
                        title={r.is_active ? 'Nonaktifkan' : 'Sudah nonaktif'}
                        aria-label={`Nonaktifkan ${r.code}`}
                      >
                        <Trash2 className="h-3.5 w-3.5" />
                      </button>
                    </div>
                  </Td>
                </Tr>
              ))}
            </Tbody>
          </Table>
        </TableWrap>
        <Pagination meta={meta} />
      </Card>

      <Modal
        open={show}
        onClose={closeModal}
        title={editing ? `Ubah Item — ${editing.code}` : 'Tambah Item Baru'}
        description={editing ? 'Perbarui data item, satuan, harga, dan diskon lalu simpan perubahan.' : 'Isi data pokok item. Kolom bertanda tidak wajib dapat dilengkapi kemudian.'}
        size="xl"
        footer={(
          <>
            <Btn variant="outline" onClick={closeModal} disabled={form.processing}>Batal</Btn>
            <Btn type="submit" form="item-form" loading={form.processing}>{form.processing ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Simpan Item'}</Btn>
          </>
        )}
      >
        <form id="item-form" onSubmit={submit} className="space-y-5">
          {hasError && <FormError errors={form.errors} />}

          <FormSection title="Identitas Item">
            <div className="grid gap-3 sm:grid-cols-2">
              <Input label="Kode Item" required value={form.data.code} onChange={(e: any) => form.setData('code', e.target.value)} error={form.errors.code} placeholder="Contoh: BRG-001" />
              <Input label="Barcode" value={form.data.barcode} onChange={(e: any) => form.setData('barcode', e.target.value)} error={form.errors.barcode} placeholder="Opsional" />
              <Input label="Nama Item" required value={form.data.name} onChange={(e: any) => form.setData('name', e.target.value)} error={form.errors.name} containerClassName="sm:col-span-2" placeholder="Nama lengkap item" />
              <Select label="Tipe Item" required value={form.data.type} onChange={(e: any) => form.setData('type', e.target.value)} error={form.errors.type}>
                <option value="INV">INV — Barang</option>
                <option value="SRV">SRV — Jasa</option>
                <option value="NON-INV">NON-INV</option>
                <option value="ASM">ASM — Rakitan</option>
              </Select>
              <Input label="Kode Pajak" value={form.data.tax_code} onChange={(e: any) => form.setData('tax_code', e.target.value)} error={form.errors.tax_code} placeholder="Opsional, snapshot konfigurasi" />
              <Select label="Brand" value={form.data.brand_id} onChange={(e: any) => form.setData('brand_id', e.target.value)} error={form.errors.brand_id}>
                <option value="">— Pilih brand —</option>
                {(brands || []).map((b: any) => <option key={b.id} value={b.id}>{b.name}</option>)}
              </Select>
              <Select label="Kategori" value={form.data.category_id} onChange={(e: any) => form.setData('category_id', e.target.value)} error={form.errors.category_id}>
                <option value="">— Pilih kategori —</option>
                {(categories || []).map((b: any) => <option key={b.id} value={b.id}>{b.name}</option>)}
              </Select>
            </div>
          </FormSection>

          <FormSection title="Satuan & Harga">
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
              <Select label="Satuan Dasar" value={form.data.base_unit_id} onChange={(e: any) => form.setData('base_unit_id', e.target.value)} error={form.errors.base_unit_id}>
                <option value="">— Pilih satuan —</option>
                {(units || []).map((b: any) => <option key={b.id} value={b.id}>{b.code} — {b.name}</option>)}
              </Select>
              <Select label="Satuan Beli" value={form.data.purchase_unit_id} onChange={(e: any) => form.setData('purchase_unit_id', e.target.value)} error={form.errors.purchase_unit_id}>
                <option value="">— Pilih satuan —</option>
                {(units || []).map((b: any) => <option key={b.id} value={b.id}>{b.code} — {b.name}</option>)}
              </Select>
              <Select label="Satuan Jual" value={form.data.sale_unit_id} onChange={(e: any) => form.setData('sale_unit_id', e.target.value)} error={form.errors.sale_unit_id}>
                <option value="">— Pilih satuan —</option>
                {(units || []).map((b: any) => <option key={b.id} value={b.id}>{b.code} — {b.name}</option>)}
              </Select>
              <Input label="Stok Minimum" type="number" inputMode="decimal" min="0" step="0.0001" value={form.data.min_stock} onChange={(e: any) => form.setData('min_stock', e.target.value)} error={form.errors.min_stock} />
              <Input label="Harga Pokok Master (referensi)" type="number" inputMode="decimal" min="0" step="0.01" value={form.data.cost_price} onChange={(e: any) => form.setData('cost_price', e.target.value)} error={form.errors.cost_price} />
              <Input label="Harga Jual Default" type="number" inputMode="decimal" min="0" step="0.01" value={form.data.sale_price} onChange={(e: any) => form.setData('sale_price', e.target.value)} error={form.errors.sale_price} />
            </div>
          </FormSection>

          <FormSection title="Atribut & Media">
            <div className="grid gap-3 sm:grid-cols-2">
              <Input label="Foto Item" type="file" accept="image/*" onChange={(e: any) => form.setData('image', e.target.files?.[0] || null)} error={form.errors.image} hint={editing ? 'Biarkan kosong untuk mempertahankan foto saat ini. JPG, PNG, atau WEBP maksimal 2MB.' : 'JPG, PNG, atau WEBP maksimal 2MB.'} />
              <div className="flex flex-wrap items-center gap-x-5 gap-y-2 sm:pt-6">
                <Checkbox label="Pakai Serial" checked={form.data.is_serialized} onChange={(e: any) => form.setData('is_serialized', e.target.checked)} />
                <Checkbox label="Berhak Point" checked={form.data.earn_points} onChange={(e: any) => form.setData('earn_points', e.target.checked)} />
                <Checkbox label="Aktif" checked={form.data.is_active} onChange={(e: any) => form.setData('is_active', e.target.checked)} />
              </div>
              <Textarea label="Datasheet / Deskripsi" rows={3} value={form.data.datasheet} onChange={(e: any) => form.setData('datasheet', e.target.value)} error={form.errors.datasheet} containerClassName="sm:col-span-2" />
            </div>
          </FormSection>

          <FormSection title="Konversi Satuan" description="1 satuan asal = faktor × satuan tujuan (satuan dasar).">
            <div className="space-y-2">
              {form.data.conversions.map((c: any, i: number) => (
                <div key={i} className="grid grid-cols-1 gap-2 sm:grid-cols-12 sm:items-end">
                  <Select aria-label={`Dari satuan baris ${i + 1}`} value={c.from_unit_id} onChange={(e: any) => { const a = [...form.data.conversions]; a[i] = { ...a[i], from_unit_id: e.target.value }; form.setData('conversions', a); }} containerClassName="sm:col-span-4" error={(form.errors as any)[`conversions.${i}.from_unit_id`]}>
                    <option value="">Dari satuan</option>
                    {(units || []).map((u: any) => <option key={u.id} value={u.id}>{u.code} — {u.name}</option>)}
                  </Select>
                  <Select aria-label={`Ke satuan baris ${i + 1}`} value={c.to_unit_id} onChange={(e: any) => { const a = [...form.data.conversions]; a[i] = { ...a[i], to_unit_id: e.target.value }; form.setData('conversions', a); }} containerClassName="sm:col-span-4" error={(form.errors as any)[`conversions.${i}.to_unit_id`]}>
                    <option value="">Ke satuan (dasar)</option>
                    {(units || []).map((u: any) => <option key={u.id} value={u.id}>{u.code} — {u.name}</option>)}
                  </Select>
                  <Input aria-label={`Faktor baris ${i + 1}`} type="number" step="0.000001" min="0" placeholder="Faktor" value={c.factor} onChange={(e: any) => { const a = [...form.data.conversions]; a[i] = { ...a[i], factor: e.target.value }; form.setData('conversions', a); }} containerClassName="sm:col-span-3" error={(form.errors as any)[`conversions.${i}.factor`]} />
                  <div className="sm:col-span-1">
                    <button type="button" onClick={() => form.setData('conversions', form.data.conversions.filter((_: any, x: number) => x !== i))} className="inline-flex h-10 w-full items-center justify-center rounded-lg border border-slate-200 bg-white text-red-500 transition hover:bg-red-50 sm:w-10" aria-label="Hapus konversi"><Trash2 className="h-4 w-4" /></button>
                  </div>
                </div>
              ))}
              <Btn variant="outline" size="sm" icon={<Plus className="h-3.5 w-3.5" />} onClick={() => form.setData('conversions', [...form.data.conversions, { from_unit_id: '', to_unit_id: '', factor: '1' }])}>Tambah Konversi</Btn>
            </div>
          </FormSection>

          <FormSection title="Harga Bertingkat" description="Harga khusus berdasarkan jumlah minimum / level pelanggan.">
            <div className="space-y-2">
              {form.data.prices.map((p: any, i: number) => (
                <div key={i} className="grid grid-cols-2 gap-2 sm:grid-cols-12 sm:items-end">
                  <Select aria-label={`Satuan harga baris ${i + 1}`} value={p.unit_id} onChange={(e: any) => { const a = [...form.data.prices]; a[i] = { ...a[i], unit_id: e.target.value }; form.setData('prices', a); }} containerClassName="sm:col-span-3">
                    <option value="">Satuan</option>
                    {(units || []).map((u: any) => <option key={u.id} value={u.id}>{u.code}</option>)}
                  </Select>
                  <Input aria-label={`Min qty harga baris ${i + 1}`} type="number" min="0" step="0.0001" value={p.min_qty} onChange={(e: any) => { const a = [...form.data.prices]; a[i] = { ...a[i], min_qty: e.target.value }; form.setData('prices', a); }} placeholder="Min Qty" containerClassName="sm:col-span-2" />
                  <Input aria-label={`Level harga baris ${i + 1}`} value={p.level} onChange={(e: any) => { const a = [...form.data.prices]; a[i] = { ...a[i], level: e.target.value }; form.setData('prices', a); }} placeholder="Level" containerClassName="sm:col-span-2" />
                  <Input aria-label={`Harga baris ${i + 1}`} type="number" min="0" step="0.01" value={p.price} onChange={(e: any) => { const a = [...form.data.prices]; a[i] = { ...a[i], price: e.target.value }; form.setData('prices', a); }} placeholder="Harga" containerClassName="sm:col-span-3" error={(form.errors as any)[`prices.${i}.price`]} />
                  <div className="sm:col-span-2">
                    <button type="button" onClick={() => form.setData('prices', form.data.prices.filter((_: any, x: number) => x !== i))} className="inline-flex h-10 w-full items-center justify-center rounded-lg border border-slate-200 bg-white text-red-500 transition hover:bg-red-50 sm:w-10" aria-label="Hapus harga"><Trash2 className="h-4 w-4" /></button>
                  </div>
                </div>
              ))}
              <Btn variant="outline" size="sm" icon={<Plus className="h-3.5 w-3.5" />} onClick={() => form.setData('prices', [...form.data.prices, { unit_id: '', min_qty: '0', level: '', price: '0' }])}>Tambah Harga Bertingkat</Btn>
            </div>
          </FormSection>

          <FormSection title="Diskon Bertingkat" description="Diskon berurutan, contoh 10 → 5 → 2. Urutan mengikuti baris.">
            <div className="space-y-2">
              {form.data.discount_tiers.map((d: any, i: number) => (
                <div key={i} className="grid grid-cols-2 gap-2 sm:grid-cols-12 sm:items-end">
                  <Input aria-label={`Min qty diskon baris ${i + 1}`} type="number" min="0" step="0.0001" value={d.min_qty} onChange={(e: any) => { const a = [...form.data.discount_tiers]; a[i] = { ...a[i], min_qty: e.target.value }; form.setData('discount_tiers', a); }} containerClassName="sm:col-span-4" error={(form.errors as any)[`discount_tiers.${i}.min_qty`]} hint="Min Qty" />
                  <Input aria-label={`Diskon persen baris ${i + 1}`} type="number" min="0" max="100" step="0.01" value={d.discount_percent} onChange={(e: any) => { const a = [...form.data.discount_tiers]; a[i] = { ...a[i], discount_percent: e.target.value }; form.setData('discount_tiers', a); }} containerClassName="sm:col-span-4" error={(form.errors as any)[`discount_tiers.${i}.discount_percent`]} hint="Diskon %" />
                  <div className="flex items-center justify-between gap-2 sm:col-span-4">
                    <span className="text-xs text-slate-400">Urutan {i + 1}</span>
                    <button type="button" onClick={() => form.setData('discount_tiers', form.data.discount_tiers.filter((_: any, x: number) => x !== i).map((t: any, idx: number) => ({ ...t, sequence: idx + 1 })))} className="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 bg-white text-red-500 transition hover:bg-red-50" aria-label="Hapus tier diskon"><Trash2 className="h-4 w-4" /></button>
                  </div>
                </div>
              ))}
              <Btn variant="outline" size="sm" icon={<Plus className="h-3.5 w-3.5" />} onClick={() => form.setData('discount_tiers', [...form.data.discount_tiers, { min_qty: '0', discount_percent: '0', sequence: form.data.discount_tiers.length + 1 }])}>Tambah Tier Diskon</Btn>
            </div>
          </FormSection>
        </form>
      </Modal>
    </div>
  );
}
