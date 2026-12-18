import { useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { Link2, Search } from 'lucide-react';
import {
  Alert, Badge, Btn, Card, Empty, FormError, PageHeader, Select,
} from '../../Components/ui';

export default function Mappings({ mappings, accounts, canManage = false }: any) {
  const [q, setQ] = useState('');
  const list = mappings || [];
  const filtered = list.filter((m: any) => {
    const term = q.trim().toLowerCase();
    if (!term) return true;
    return String(m.label || '').toLowerCase().includes(term) || String(m.key || '').toLowerCase().includes(term);
  });
  const unmapped = list.filter((m: any) => !m.account_id).length;

  return (
    <div className="space-y-5">
      <Head title="Account Mapping — iPOS Web V2" />
      <PageHeader
        title="Account Mapping"
        subtitle="Posting transaksi memakai mapping ini. Key yang belum dipetakan menghasilkan error jelas tanpa jurnal parsial."
        icon={<Link2 className="h-4 w-4" />}
      />
      <Alert tone={unmapped > 0 ? 'warning' : 'success'} title={unmapped > 0 ? `${unmapped} mapping belum dipetakan` : 'Semua mapping sudah dipetakan'}>
        {unmapped > 0
          ? 'Transaksi yang membutuhkan mapping kosong akan gagal diposting. Pilih akun lalu klik Simpan pada baris terkait.'
          : 'Mapping siap digunakan oleh proses posting transaksi.'}
      </Alert>

      <Card className="p-4">
        <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
          <div className="relative w-full sm:max-w-xs">
            <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
            <input value={q} onChange={(e) => setQ(e.target.value)} placeholder="Cari label atau key mapping..." aria-label="Cari mapping" className="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15" />
          </div>
          <div className="flex items-center gap-2 text-xs text-slate-500">
            <Badge tone="slate">{list.length} key</Badge>
            <Badge tone={unmapped > 0 ? 'amber' : 'green'}>{list.length - unmapped} terpetakan</Badge>
          </div>
        </div>
      </Card>

      {filtered.length === 0 ? (
        <Card><Empty title={q ? 'Mapping tidak ditemukan' : 'Belum ada key mapping'} description={q ? 'Coba kata kunci lain.' : 'Key mapping dibuat oleh seeder atau proses instalasi.'} /></Card>
      ) : (
        <div className="grid gap-3">
          {filtered.map((m: any) => <MappingRow key={m.id} mapping={m} accounts={accounts} canManage={canManage} />)}
        </div>
      )}
    </div>
  );
}

function MappingRow({ mapping, accounts, canManage }: any) {
  const form = useForm({ key: mapping.key, label: mapping.label, account_id: String(mapping.account_id || '') });
  const dirty = form.data.account_id !== String(mapping.account_id || '');
  const hasError = Object.keys(form.errors || {}).length > 0;
  return (
    <Card className="p-4">
      <form onSubmit={(e) => { e.preventDefault(); form.post('/accounting/mappings', { preserveScroll: true }); }} className="space-y-3">
        <div className="flex flex-wrap items-start justify-between gap-2">
          <div className="min-w-0">
            <div className="flex flex-wrap items-center gap-2">
              <span className="text-sm font-semibold text-slate-800">{mapping.label}</span>
              {mapping.account_id
                ? <Badge tone="green">Terpetakan</Badge>
                : <Badge tone="red">Belum dipetakan</Badge>}
            </div>
            <div className="mt-0.5 font-mono text-xs text-slate-500">{mapping.key}</div>
          </div>
          {mapping.account && <span className="text-xs text-slate-400">Akun saat ini: {mapping.account.code} — {mapping.account.name}</span>}
        </div>
        {hasError && <FormError errors={form.errors} />}
        <div className="flex flex-col gap-2 sm:flex-row sm:items-end">
          <Select aria-label={`Akun untuk ${mapping.label}`} value={form.data.account_id} onChange={(e: any) => form.setData('account_id', e.target.value)} error={form.errors.account_id} containerClassName="min-w-0 flex-1" disabled={!canManage}>
            <option value="">— Belum dipetakan —</option>
            {(accounts || []).map((a: any) => <option key={a.id} value={a.id}>{a.code} — {a.name}</option>)}
          </Select>
          <Btn type="submit" loading={form.processing} disabled={!canManage || !dirty || form.processing} className="sm:shrink-0">Simpan</Btn>
        </div>
      </form>
    </Card>
  );
}
