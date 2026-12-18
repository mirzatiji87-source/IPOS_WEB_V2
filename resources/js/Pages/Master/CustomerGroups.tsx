import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Pencil, Plus, Trash2, Users } from 'lucide-react';
import {
  Btn, Card, Checkbox, Empty, FormError, Input, Modal, PageHeader, Pagination, StatusBadge,
  Table, TableWrap, Tbody, Td, Th, Thead, Tr, useConfirm,
} from '../../Components/ui';
import { fmtNum } from '../../lib/utils';

export default function CustomerGroups({ groups }: any) {
  const confirm = useConfirm();
  const [editing, setEditing] = useState<any>(null);
  const [deletingId, setDeletingId] = useState<any>(null);
  const form = useForm({ code: '', name: '', discount_percent: '', price_level: '', is_active: true });
  const editForm = useForm({ code: '', name: '', discount_percent: '', price_level: '', is_active: true });
  const data = groups?.data ?? groups ?? [];
  const meta = groups?.meta;
  const submit = (e: any) => {
    e.preventDefault();
    form.post('/master/customer-groups', { preserveScroll: true, onSuccess: () => form.reset() });
  };
  const openEdit = (g: any) => {
    setEditing(g);
    editForm.clearErrors();
    editForm.setData({
      code: g.code || '',
      name: g.name || '',
      discount_percent: g.discount_percent != null ? String(Number(g.discount_percent)) : '',
      price_level: g.price_level || '',
      is_active: g.is_active !== false,
    });
  };
  const closeEdit = () => {
    setEditing(null);
    editForm.clearErrors();
  };
  const submitEdit = (e: any) => {
    e.preventDefault();
    if (!editing) return;
    editForm.put(`/master/customer-groups/${editing.id}`, {
      preserveScroll: true,
      onSuccess: () => setEditing(null),
    });
  };
  const deactivate = async (g: any) => {
    const ok = await confirm({
      title: 'Nonaktifkan grup pelanggan?',
      message: <>Grup <b>{g.code} — {g.name}</b> akan dinonaktifkan. Pelanggan yang sudah memakai grup ini tetap tersimpan.</>,
      confirmLabel: 'Nonaktifkan',
      tone: 'danger',
    });
    if (!ok) return;
    setDeletingId(g.id);
    router.delete(`/master/customer-groups/${g.id}`, { preserveScroll: true, onFinish: () => setDeletingId(null) });
  };
  const hasError = Object.keys(form.errors || {}).length > 0;
  const editHasError = Object.keys(editForm.errors || {}).length > 0;

  return (
    <div className="space-y-5">
      <Head title="Grup Pelanggan — iPOS Web V2" />
      <PageHeader
        title="Grup Pelanggan"
        subtitle="Kelompokkan pelanggan dengan diskon default dan level harga tertentu."
        icon={<Users className="h-4 w-4" />}
      />

      <Card className="p-4 sm:p-5">
        <form onSubmit={submit} className="space-y-4">
          <div className="flex items-center gap-2 border-b border-slate-100 pb-3">
            <span className="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><Plus className="h-4 w-4" /></span>
            <h2 className="text-sm font-semibold text-slate-800">Tambah Grup Baru</h2>
          </div>
          {hasError && <FormError errors={form.errors} />}
          <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <Input label="Kode" required value={form.data.code} onChange={(e: any) => form.setData('code', e.target.value)} error={form.errors.code} placeholder="Contoh: GRP01" />
            <Input label="Nama Grup" required value={form.data.name} onChange={(e: any) => form.setData('name', e.target.value)} error={form.errors.name} placeholder="Contoh: Grosir" />
            <Input label="Diskon % default" type="number" inputMode="decimal" min="0" max="100" step="0.01" value={form.data.discount_percent} onChange={(e: any) => form.setData('discount_percent', e.target.value)} error={form.errors.discount_percent} placeholder="0" />
            <Input label="Level Harga" value={form.data.price_level} onChange={(e: any) => form.setData('price_level', e.target.value)} error={form.errors.price_level} placeholder="Opsional" />
            <div className="flex items-end justify-between gap-3 sm:col-span-2 lg:col-span-4">
              <Checkbox label="Aktif" checked={form.data.is_active} onChange={(e: any) => form.setData('is_active', e.target.checked)} />
              <Btn type="submit" loading={form.processing}>Simpan Grup</Btn>
            </div>
          </div>
        </form>
      </Card>

      <Card>
        <div className="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 sm:px-5">
          <h2 className="text-sm font-semibold text-slate-800">Daftar Grup Pelanggan</h2>
          <span className="text-xs text-slate-400">{meta?.total ?? data.length} grup</span>
        </div>
        <TableWrap>
          <Table className="min-w-[680px]">
            <Thead>
              <tr>
                <Th>Kode</Th>
                <Th>Nama</Th>
                <Th className="text-right">Diskon %</Th>
                <Th>Level Harga</Th>
                <Th>Status</Th>
                <Th className="text-right">Aksi</Th>
              </tr>
            </Thead>
            <Tbody>
              {data.length === 0 && (
                <tr><td colSpan={6}><Empty title="Belum ada grup pelanggan" description="Tambahkan grup melalui formulir di atas." /></td></tr>
              )}
              {data.map((g: any) => (
                <Tr key={g.id}>
                  <Td className="font-medium text-slate-800">{g.code}</Td>
                  <Td>{g.name}</Td>
                  <Td className="text-right tabular-nums">{fmtNum(g.discount_percent)}%</Td>
                  <Td>{g.price_level || '—'}</Td>
                  <Td><StatusBadge status={g.is_active === false ? 'inactive' : 'active'}>{g.is_active === false ? 'Nonaktif' : 'Aktif'}</StatusBadge></Td>
                  <Td className="text-right">
                    <div className="inline-flex items-center gap-1">
                      <button type="button" onClick={() => openEdit(g)} className="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-600" title="Ubah" aria-label={`Ubah ${g.name}`}>
                        <Pencil className="h-3.5 w-3.5" />
                      </button>
                      <button type="button" onClick={() => deactivate(g)} disabled={g.is_active === false || deletingId === g.id} className="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-red-500 transition hover:border-red-200 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-35" title={g.is_active === false ? 'Sudah nonaktif' : 'Nonaktifkan'} aria-label={`Nonaktifkan ${g.name}`}>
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
        open={!!editing}
        onClose={closeEdit}
        title="Ubah Grup Pelanggan"
        description="Perbarui data grup lalu simpan perubahan."
        footer={(
          <>
            <Btn variant="outline" onClick={closeEdit} disabled={editForm.processing}>Batal</Btn>
            <Btn type="submit" form="group-edit-form" loading={editForm.processing}>Simpan Perubahan</Btn>
          </>
        )}
      >
        <form id="group-edit-form" onSubmit={submitEdit} className="grid gap-4 sm:grid-cols-2">
          {editHasError && <FormError errors={editForm.errors} className="sm:col-span-2" />}
          <Input label="Kode" required value={editForm.data.code} onChange={(e: any) => editForm.setData('code', e.target.value)} error={editForm.errors.code} />
          <Input label="Nama Grup" required value={editForm.data.name} onChange={(e: any) => editForm.setData('name', e.target.value)} error={editForm.errors.name} />
          <Input label="Diskon % default" type="number" inputMode="decimal" min="0" max="100" step="0.01" value={editForm.data.discount_percent} onChange={(e: any) => editForm.setData('discount_percent', e.target.value)} error={editForm.errors.discount_percent} />
          <Input label="Level Harga" value={editForm.data.price_level} onChange={(e: any) => editForm.setData('price_level', e.target.value)} error={editForm.errors.price_level} />
          <div className="sm:col-span-2">
            <Checkbox label="Aktif" checked={editForm.data.is_active} onChange={(e: any) => editForm.setData('is_active', e.target.checked)} />
          </div>
        </form>
      </Modal>
    </div>
  );
}
