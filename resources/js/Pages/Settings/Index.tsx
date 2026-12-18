import { Head, useForm, usePage } from '@inertiajs/react';
import { Building2, Download, Percent, ShieldAlert, UserPlus, Users } from 'lucide-react';
import {
  Alert, Badge, Btn, Card, Empty, FormError, Input, PageHeader, Select, Table, TableWrap, Tbody, Td, Th, Thead, Tr, btnClass,
} from '../../Components/ui';
import { fmtNum } from '../../lib/utils';
import type { PageProps } from '../../types';

function UserRoleRow({ user, roles, canManageSuperadmin }: any) {
  const form = useForm({ role: user.roles?.[0]?.name || '' });
  const targetIsSuperadmin = (user.roles || []).some((r: any) => r.name === 'superadmin');
  const canEdit = !targetIsSuperadmin || canManageSuperadmin;
  const options = (roles || []).filter((r: any) => r.name !== 'superadmin' || canManageSuperadmin);
  const submit = (e: any) => {
    e.preventDefault();
    form.post(`/settings/users/${user.id}/role`, { preserveScroll: true });
  };
  return (
    <Tr>
      <Td className="font-medium text-slate-800">{user.name}</Td>
      <Td className="text-slate-600">{user.email}</Td>
      <Td>
        <div className="flex flex-wrap gap-1">
          {(user.roles || []).length === 0 ? '—' : (user.roles || []).map((r: any) => <Badge key={r.id} tone="indigo">{r.name}</Badge>)}
        </div>
      </Td>
      <Td>
        {canEdit ? (
          <form onSubmit={submit} className="flex flex-wrap items-start gap-2">
            <Select value={form.data.role} onChange={(e: any) => form.setData('role', e.target.value)} error={form.errors.role} containerClassName="min-w-[150px] flex-1">
              {(options || []).map((r: any) => <option key={r.id} value={r.name}>{r.name}</option>)}
            </Select>
            <Btn type="submit" variant="outline" size="sm" loading={form.processing} disabled={form.processing || !form.data.role}>Simpan</Btn>
          </form>
        ) : (
          <span className="text-xs text-slate-400">Hanya superadmin</span>
        )}
      </Td>
    </Tr>
  );
}

export default function SettingsIndex({ company, users, roles, permissions, taxes, canManageUsers = false, canManageSuperadmin = false, canBackup = false }: any) {
  const page = usePage<PageProps>();
  const perms = page.props.auth?.user?.permissions || [];
  const canManage = perms.includes('settings.manage') || perms.includes('*');
  const cform = useForm({ name: company?.name || '', address: company?.address || '', phone: company?.phone || '', email: company?.email || '', npwp: company?.npwp || '', currency: company?.currency || 'IDR', timezone: company?.timezone || 'Asia/Jakarta', theme_color: company?.theme_color || '', logo: null as any, background: null as any });
  const tform = useForm({ code: '', name: '', rate_percent: '', effective_from: new Date().toISOString().slice(0, 10), effective_to: '', notes: '' });
  const uform = useForm({ name: '', email: '', password: '', role: 'kasir' });
  const cErr = Object.keys(cform.errors || {}).length > 0;
  const tErr = Object.keys(tform.errors || {}).length > 0;
  const uErr = Object.keys(uform.errors || {}).length > 0;

  if (!canManage) {
    return (
      <div className="space-y-5">
        <Head title="Pengaturan — iPOS Web V2" />
        <PageHeader title="Pengaturan" subtitle="Konfigurasi perusahaan, pajak, dan pengguna." icon={<ShieldAlert className="h-4 w-4" />} />
        <Alert tone="error" title="Akses ditolak">
          Anda tidak memiliki izin <b>settings.manage</b>. Hubungi administrator untuk mengubah pengaturan.
        </Alert>
      </div>
    );
  }

  return (
    <div className="space-y-5">
      <Head title="Pengaturan — iPOS Web V2" />
      <PageHeader
        title="Pengaturan"
        subtitle="Data perusahaan, tarif pajak efektif, manajemen pengguna, dan backup database."
        icon={<Building2 className="h-4 w-4" />}
      />

      <div className="grid gap-4 lg:grid-cols-2">
        <Card className="p-4 sm:p-5">
          <div className="mb-3 flex items-center gap-2 border-b border-slate-100 pb-3">
            <span className="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><Building2 className="h-4 w-4" /></span>
            <h2 className="text-sm font-semibold text-slate-800">Data Perusahaan &amp; Umum</h2>
          </div>
          <form onSubmit={(e) => { e.preventDefault(); cform.post('/settings/company', { forceFormData: true, preserveScroll: true }); }} className="space-y-3">
            {cErr && <FormError errors={cform.errors} />}
            <div className="grid gap-3 sm:grid-cols-2">
              <Input label="Nama Perusahaan" value={cform.data.name} onChange={(e: any) => cform.setData('name', e.target.value)} error={cform.errors.name} />
              <Input label="Email" type="email" value={cform.data.email} onChange={(e: any) => cform.setData('email', e.target.value)} error={cform.errors.email} />
              <Input label="Telepon" value={cform.data.phone} onChange={(e: any) => cform.setData('phone', e.target.value)} error={cform.errors.phone} />
              <Input label="NPWP" value={cform.data.npwp} onChange={(e: any) => cform.setData('npwp', e.target.value)} error={cform.errors.npwp} />
              <Input label="Alamat" value={cform.data.address} onChange={(e: any) => cform.setData('address', e.target.value)} error={cform.errors.address} containerClassName="sm:col-span-2" />
              <Input label="Mata Uang" value={cform.data.currency} onChange={(e: any) => cform.setData('currency', e.target.value)} error={cform.errors.currency} />
              <Input label="Timezone" value={cform.data.timezone} onChange={(e: any) => cform.setData('timezone', e.target.value)} error={cform.errors.timezone} />
              <Input label="Warna Tema" value={cform.data.theme_color} onChange={(e: any) => cform.setData('theme_color', e.target.value)} placeholder="#4F46E5" error={cform.errors.theme_color} />
              <div className="hidden sm:block" />
              <Input label="Logo" type="file" accept="image/*" onChange={(e: any) => cform.setData('logo', e.target.files?.[0] || null)} error={cform.errors.logo} hint="Biarkan kosong untuk mempertahankan logo saat ini." />
              <Input label="Background" type="file" accept="image/*" onChange={(e: any) => cform.setData('background', e.target.files?.[0] || null)} error={cform.errors.background} hint="Gambar latar opsional." />
            </div>
            <div className="flex justify-end border-t border-slate-100 pt-3">
              <Btn type="submit" loading={cform.processing} disabled={cform.processing}>Simpan Perusahaan</Btn>
            </div>
          </form>

          {canBackup && (
            <div className="mt-5 rounded-xl border border-amber-200 bg-amber-50/70 p-3.5">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <div>
                  <h3 className="text-sm font-semibold text-amber-900">Backup SQL Penuh</h3>
                  <p className="mt-0.5 text-xs text-amber-800">Dump berisi seluruh skema dan data database aktif.</p>
                </div>
                <a href="/settings/backup/download" className={btnClass('outline', 'sm')}><Download className="h-4 w-4" /> Unduh Backup SQL</a>
              </div>
              <p className="mt-2 text-xs text-amber-800">Restore dari web sengaja diblokir; restore hanya ke database terpisah disposable. Mini printer/customer display: EXTENSION browser, uji perangkat nyata.</p>
            </div>
          )}
        </Card>

        <Card className="p-4 sm:p-5">
          <div className="mb-3 flex items-center gap-2 border-b border-slate-100 pb-3">
            <span className="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><Percent className="h-4 w-4" /></span>
            <h2 className="text-sm font-semibold text-slate-800">Tarif Pajak (effective date)</h2>
          </div>
          <form onSubmit={(e) => { e.preventDefault(); tform.post('/settings/taxes', { preserveScroll: true, onSuccess: () => tform.reset() }); }} className="space-y-3">
            {tErr && <FormError errors={tform.errors} />}
            <div className="grid gap-3 sm:grid-cols-2">
              <Input label="Kode" value={tform.data.code} onChange={(e: any) => tform.setData('code', e.target.value)} placeholder="PPN11" error={tform.errors.code} />
              <Input label="Nama" value={tform.data.name} onChange={(e: any) => tform.setData('name', e.target.value)} error={tform.errors.name} />
              <Input label="Tarif %" type="number" inputMode="decimal" step="0.0001" min="0" value={tform.data.rate_percent} onChange={(e: any) => tform.setData('rate_percent', e.target.value)} error={tform.errors.rate_percent} />
              <Input label="Berlaku Dari" type="date" value={tform.data.effective_from} onChange={(e: any) => tform.setData('effective_from', e.target.value)} error={tform.errors.effective_from} />
              <Input label="Berlaku Sampai" type="date" value={tform.data.effective_to} onChange={(e: any) => tform.setData('effective_to', e.target.value)} error={tform.errors.effective_to} hint="Kosongkan jika tanpa batas akhir." />
              <Input label="Catatan" value={tform.data.notes} onChange={(e: any) => tform.setData('notes', e.target.value)} error={tform.errors.notes} />
            </div>
            <div className="flex justify-end border-t border-slate-100 pt-3">
              <Btn type="submit" loading={tform.processing} disabled={tform.processing}>Simpan Tarif</Btn>
            </div>
          </form>

          <div className="mt-4 border-t border-slate-100 pt-4">
            <h3 className="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Riwayat Tarif</h3>
            {(taxes || []).length === 0 ? (
              <Empty title="Belum ada tarif pajak" description="Tambahkan tarif melalui formulir di atas." className="py-6" />
            ) : (
              <TableWrap>
                <Table className="min-w-[420px]">
                  <Thead><tr><Th>Kode</Th><Th>Nama</Th><Th className="text-right">Tarif</Th><Th>Berlaku</Th></tr></Thead>
                  <Tbody>
                    {taxes.map((t: any) => (
                      <Tr key={t.id}>
                        <Td className="font-medium text-slate-800">{t.code}</Td>
                        <Td className="text-slate-600">{t.name || '—'}</Td>
                        <Td className="text-right tabular-nums">{fmtNum(t.rate_percent)}%</Td>
                        <Td className="whitespace-nowrap text-xs text-slate-500">{String(t.effective_from).slice(0, 10)} s.d. {t.effective_to ? String(t.effective_to).slice(0, 10) : '∞'}</Td>
                      </Tr>
                    ))}
                  </Tbody>
                </Table>
              </TableWrap>
            )}
            <p className="mt-2 text-xs text-slate-400">XML Coretax: BLOCKED sampai spec resmi tersedia. Adapter hanya interface.</p>
          </div>
        </Card>

        {canManageUsers && (
          <Card className="p-4 sm:p-5 lg:col-span-2">
            <div className="mb-3 flex items-center gap-2 border-b border-slate-100 pb-3">
              <span className="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><Users className="h-4 w-4" /></span>
              <h2 className="text-sm font-semibold text-slate-800">User &amp; Role (Multi-Akses)</h2>
            </div>
            <form onSubmit={(e) => { e.preventDefault(); uform.post('/settings/users', { preserveScroll: true, onSuccess: () => uform.reset() }); }} className="space-y-3">
              {uErr && <FormError errors={uform.errors} />}
              <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <Input label="Nama" value={uform.data.name} onChange={(e: any) => uform.setData('name', e.target.value)} error={uform.errors.name} />
                <Input label="Email" type="email" value={uform.data.email} onChange={(e: any) => uform.setData('email', e.target.value)} error={uform.errors.email} />
                <Input label="Password" type="password" value={uform.data.password} onChange={(e: any) => uform.setData('password', e.target.value)} error={uform.errors.password} />
                <Select label="Role" value={uform.data.role} onChange={(e: any) => uform.setData('role', e.target.value)} error={uform.errors.role}>
                  <option value="kasir">Kasir</option>
                  <option value="admin">Admin</option>
                  <option value="staff">Staff</option>
                  {canManageSuperadmin && <option value="superadmin">Superadmin</option>}
                </Select>
                <div className="flex items-end">
                  <Btn type="submit" loading={uform.processing} disabled={uform.processing} icon={<UserPlus className="h-4 w-4" />} className="w-full">Buat User</Btn>
                </div>
              </div>
            </form>

            <div className="mt-4 border-t border-slate-100 pt-4">
              <h3 className="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Daftar Pengguna</h3>
              {(users || []).length === 0 ? (
                <Empty title="Belum ada pengguna" className="py-6" />
              ) : (
                <TableWrap>
                  <Table className="min-w-[680px]">
                    <Thead><tr><Th>Nama</Th><Th>Email</Th><Th>Role</Th><Th>Ubah Role</Th></tr></Thead>
                    <Tbody>
                      {users.map((u: any) => (
                        <UserRoleRow key={u.id} user={u} roles={roles || []} canManageSuperadmin={canManageSuperadmin} />
                      ))}
                    </Tbody>
                  </Table>
                </TableWrap>
              )}
            </div>
            <div className="mt-3 break-words text-xs text-slate-500">Permission tersedia: {(permissions || []).join(', ') || '—'}</div>
          </Card>
        )}
      </div>
    </div>
  );
}
