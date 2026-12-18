import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Btn, Card, Checkbox, Empty, FormError, Input, Modal, PageHeader as UiPageHeader, Pagination, Select, Table, TableWrap, Tbody, Td, Textarea, Th, Thead, Tr, btnClass, useConfirm } from './ui';
import { Plus, Pencil, Trash2, Search, X } from 'lucide-react';

export type FieldDef = {
  name: string;
  label: string;
  type?: string;
  options?: { value: string; label: string }[];
  span?: boolean;
  placeholder?: string;
  required?: boolean;
  hint?: string;
  step?: string;
};

export function SimpleCrud({
  title,
  subtitle,
  itemsProp,
  endpoint,
  fields,
  columns,
  extra,
  filters,
}: {
  title: string;
  subtitle?: string;
  itemsProp: any;
  endpoint: string;
  fields: FieldDef[];
  columns: { key: string; label: string; render?: (row: any) => any }[];
  extra?: any;
  filters?: any;
}) {
  const confirm = useConfirm();
  const [editing, setEditing] = useState<any>(null);
  const [showForm, setShowForm] = useState(false);
  const [deletingId, setDeletingId] = useState<any>(null);
  const initial: Record<string, any> = {};
  fields.forEach((f) => (initial[f.name] = f.type === 'checkbox' ? true : ''));
  const form = useForm(initial);
  const data = itemsProp?.data ?? itemsProp ?? [];
  const meta = itemsProp?.meta;

  const openCreate = () => {
    setEditing(null);
    form.clearErrors();
    form.reset();
    fields.forEach((f) => form.setData(f.name, f.type === 'checkbox' ? true : ''));
    setShowForm(true);
  };
  const openEdit = (row: any) => {
    setEditing(row);
    form.clearErrors();
    const vals: Record<string, any> = {};
    fields.forEach((f) => {
      const val = row[f.name];
      vals[f.name] = f.type === 'checkbox' ? !!val : (val ?? '');
    });
    form.setData(vals as any);
    setShowForm(true);
  };
  const closeForm = () => {
    setShowForm(false);
    setEditing(null);
    form.clearErrors();
  };
  const submit = (e: any) => {
    e.preventDefault();
    if (editing) {
      form.put(`${endpoint}/${editing.id}`, {
        preserveScroll: true,
        onSuccess: () => { setShowForm(false); setEditing(null); },
      });
    } else {
      form.post(endpoint, {
        preserveScroll: true,
        onSuccess: () => { setShowForm(false); form.reset(); },
      });
    }
  };
  const destroy = async (row: any) => {
    const label = row.name || row.code || 'data ini';
    const ok = await confirm({
      title: 'Nonaktifkan data?',
      message: (
        <>
          <b>{label}</b> akan dinonaktifkan. Data historis dan relasi transaksi tetap tersimpan.
        </>
      ),
      confirmLabel: 'Nonaktifkan',
      tone: 'danger',
    });
    if (!ok) return;
    setDeletingId(row.id);
    router.delete(`${endpoint}/${row.id}`, {
      preserveScroll: true,
      onFinish: () => setDeletingId(null),
    });
  };

  const errorCount = Object.keys(form.errors || {}).length;

  return (
    <div className="space-y-5">
      <Head title={`${title} — iPOS Web V2`} />
      <UiPageHeader
        title={title}
        subtitle={subtitle}
        action={<Btn onClick={openCreate} icon={<Plus className="h-4 w-4" />}>Tambah</Btn>}
      />

      <Card>
        <form
          method="get"
          action={endpoint}
          className="flex flex-col gap-2.5 border-b border-slate-100 p-4 sm:flex-row sm:items-center"
        >
          <div className="relative min-w-0 flex-1">
            <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
            <input
              type="search"
              name="search"
              defaultValue={filters?.search || ''}
              placeholder="Cari kode atau nama..."
              aria-label="Cari data"
              className="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm text-slate-800 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15"
            />
          </div>
          <div className="flex items-center gap-2">
            <Btn type="submit" variant="dark" icon={<Search className="h-4 w-4" />}>Cari</Btn>
            {filters?.search && (
              <Link href={endpoint} className={btnClass('outline')}>
                <X className="h-4 w-4" /> Reset
              </Link>
            )}
          </div>
        </form>

        {extra && <div className="border-b border-slate-100 p-4">{extra}</div>}

        <TableWrap>
          <Table className="min-w-[720px]">
            <Thead>
              <tr>
                {columns.map((c) => <Th key={c.key}>{c.label}</Th>)}
                <Th>Status</Th>
                <Th className="text-right">Aksi</Th>
              </tr>
            </Thead>
            <Tbody>
              {data.length === 0 && (
                <tr>
                  <td colSpan={columns.length + 2}>
                    <Empty
                      title={filters?.search ? 'Data tidak ditemukan' : 'Belum ada data'}
                      description={filters?.search ? 'Coba gunakan kata kunci lain atau reset filter pencarian.' : 'Tambahkan data baru untuk mulai mengelola master ini.'}
                      action={<Btn onClick={openCreate} variant="outline" icon={<Plus className="h-4 w-4" />}>Tambah {title}</Btn>}
                    />
                  </td>
                </tr>
              )}
              {data.map((row: any) => (
                <Tr key={row.id}>
                  {columns.map((c) => <Td key={c.key}>{c.render ? c.render(row) : (row[c.key] ?? '—')}</Td>)}
                  <Td>{row.is_active === false ? <Badge tone="red">Nonaktif</Badge> : <Badge tone="green">Aktif</Badge>}</Td>
                  <Td className="text-right">
                    <div className="inline-flex items-center gap-1">
                      <button
                        type="button"
                        onClick={() => openEdit(row)}
                        className="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-600"
                        title="Ubah"
                        aria-label={`Ubah ${row.name || row.code || ''}`}
                      >
                        <Pencil className="h-3.5 w-3.5" />
                      </button>
                      <button
                        type="button"
                        onClick={() => destroy(row)}
                        disabled={row.is_active === false || deletingId === row.id}
                        className="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-red-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600 disabled:cursor-not-allowed disabled:opacity-35"
                        title={row.is_active === false ? 'Sudah nonaktif' : 'Nonaktifkan'}
                        aria-label={`Nonaktifkan ${row.name || row.code || ''}`}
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
        open={showForm}
        onClose={closeForm}
        title={editing ? `Ubah ${title}` : `Tambah ${title}`}
        description={editing ? 'Perbarui informasi data lalu simpan perubahan.' : 'Isi kolom bertanda * yang wajib diisi.'}
        size="lg"
        footer={(
          <>
            <Btn variant="outline" onClick={closeForm} disabled={form.processing}>Batal</Btn>
            <Btn type="submit" form="crud-form" loading={form.processing}>
              {form.processing ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Simpan'}
            </Btn>
          </>
        )}
      >
        <form id="crud-form" onSubmit={submit} className="grid gap-4 sm:grid-cols-2">
          {errorCount > 0 && <FormError errors={form.errors} className="sm:col-span-2" />}
          {fields.map((f) => (
            <div key={f.name} className={f.span ? 'sm:col-span-2' : ''}>
              {f.type === 'select' ? (
                <Select
                  label={f.label}
                  value={(form.data as any)[f.name] ?? ''}
                  onChange={(e: any) => form.setData(f.name, e.target.value)}
                  error={(form.errors as any)[f.name]}
                  required={f.required}
                  hint={f.hint}
                >
                  <option value="">— Pilih —</option>
                  {(f.options || []).map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
                </Select>
              ) : f.type === 'checkbox' ? (
                <div className="pt-2">
                  <Checkbox
                    label={f.label}
                    checked={!!(form.data as any)[f.name]}
                    onChange={(e: any) => form.setData(f.name, e.target.checked)}
                    hint={f.hint}
                  />
                  {(form.errors as any)[f.name] && <span className="mt-1 block text-xs text-red-600">{(form.errors as any)[f.name]}</span>}
                </div>
              ) : f.type === 'textarea' ? (
                <Textarea
                  label={f.label}
                  value={(form.data as any)[f.name] ?? ''}
                  onChange={(e: any) => form.setData(f.name, e.target.value)}
                  error={(form.errors as any)[f.name]}
                  placeholder={f.placeholder}
                  required={f.required}
                  hint={f.hint}
                />
              ) : (
                <Input
                  label={f.label}
                  type={f.type || 'text'}
                  value={(form.data as any)[f.name] ?? ''}
                  onChange={(e: any) => form.setData(f.name, e.target.value)}
                  error={(form.errors as any)[f.name]}
                  placeholder={f.placeholder}
                  required={f.required}
                  hint={f.hint}
                  step={f.step}
                />
              )}
            </div>
          ))}
        </form>
      </Modal>
    </div>
  );
}

export function PageHeader(props: any) {
  return <UiPageHeader {...props} />;
}

export { TableWrap };
