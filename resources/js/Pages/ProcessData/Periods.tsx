import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { CalendarClock, CalendarRange, Eye, Play, RefreshCw } from 'lucide-react';
import {
  Alert, Badge, Btn, Card, Empty, FormError, Input, PageHeader, SectionCard, StatusBadge, Table, TableWrap, Tbody, Td, Th, Thead, Tr, btnClass, useConfirm,
} from '../../Components/ui';
import type { PageProps } from '../../types';

const statusLabel: Record<string, string> = { open: 'Open', closed: 'Closed', needs_reprocess: 'Perlu Proses Ulang' };
const runStatusLabel: Record<string, string> = { success: 'Sukses', failed: 'Gagal', running: 'Berjalan', pending: 'Menunggu' };

export default function Periods({ periods, runs }: any) {
  const confirm = useConfirm();
  const page = usePage<PageProps>();
  const canUpdate = (page.props.auth?.user?.permissions || []).includes('accounting.update');
  const today = new Date();
  const form = useForm({ year: today.getFullYear(), month: today.getMonth() + 1 });
  const yform = useForm({ year: today.getFullYear() });

  const submitMonthly = async (e: any) => {
    e.preventDefault();
    const ok = await confirm({
      title: `Proses bulanan ${form.data.month}/${form.data.year}?`,
      message: <>Proses bulanan berurutan dan idempotent. Jalankan <b>Preview</b> terlebih dahulu bila belum yakin. Lanjutkan?</>,
      confirmLabel: 'Proses Bulanan',
    });
    if (ok) form.post('/process-data/monthly', { preserveScroll: true });
  };

  const submitYearly = async (e: any) => {
    e.preventDefault();
    const ok = await confirm({
      title: `Proses tahunan ${yform.data.year}?`,
      message: 'Proses tahunan membutuhkan seluruh 12 bulan pada tahun tersebut sudah closed. Lanjutkan?',
      confirmLabel: 'Proses Tahunan',
      tone: 'danger',
    });
    if (ok) yform.post('/process-data/yearly', { preserveScroll: true });
  };

  const rform = useForm({ year: today.getFullYear(), month: today.getMonth() + 1 });

  const markReprocess = async (p: any) => {
    const ok = await confirm({
      title: `Tandai proses ulang ${p.year}-${String(p.month).padStart(2, '0')}?`,
      message: 'Periode ini dan periode sesudahnya akan ditandai Perlu Proses Ulang. Jalankan proses bulanan berurutan untuk memperbarui snapshot.',
      confirmLabel: 'Tandai Proses Ulang',
      tone: 'danger',
    });
    if (!ok) return;
    rform.transform(() => ({ year: p.year, month: p.month }));
    rform.post('/process-data/reprocess', {
      preserveScroll: true,
      onFinish: () => rform.transform((data) => data),
    });
  };

  const mErr = Object.keys(form.errors || {}).length > 0;
  const yErr = Object.keys(yform.errors || {}).length > 0;
  const rErr = Object.keys(rform.errors || {}).length > 0;

  return (
    <div className="space-y-5">
      <Head title="Proses Data — Periode — iPOS Web V2" />
      <PageHeader
        title="Proses Data — Periode"
        subtitle="Proses bulanan wajib berurutan dan idempotent. Preview terlebih dahulu sebelum eksekusi."
        icon={<CalendarRange className="h-4 w-4" />}
      />
      <Alert tone="info">
        Periode sebelumnya harus closed. Re-run tidak menggandakan jurnal. Closing entry laba ditahan masih <b>BLOCKED</b> sampai mapping disetujui.
      </Alert>

      <div className="grid gap-4 lg:grid-cols-2">
        <Card className="p-4 sm:p-5">
          <div className="mb-3 flex items-center gap-2 border-b border-slate-100 pb-3">
            <span className="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><CalendarClock className="h-4 w-4" /></span>
            <h2 className="text-sm font-semibold text-slate-800">Proses Bulanan</h2>
          </div>
          <form onSubmit={submitMonthly} className="space-y-3">
            {mErr && <FormError errors={form.errors} />}
            <div className="grid gap-3 sm:grid-cols-2">
              <Input label="Tahun" type="number" min="2000" max="2100" value={form.data.year} onChange={(e: any) => form.setData('year', parseInt(e.target.value) || 0)} error={form.errors.year} />
              <Input label="Bulan" type="number" min="1" max="12" value={form.data.month} onChange={(e: any) => form.setData('month', parseInt(e.target.value) || 0)} error={form.errors.month} />
            </div>
            <div className="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
              <a href={`/process-data/preview?year=${form.data.year}&month=${form.data.month}`} className={btnClass('outline')}><Eye className="h-4 w-4" /> Preview</a>
              {canUpdate && <Btn type="submit" loading={form.processing} disabled={form.processing} icon={<Play className="h-4 w-4" />}>Proses Bulanan</Btn>}
            </div>
            <p className="text-xs text-slate-400">Periode sebelumnya harus closed. Re-run tidak menggandakan jurnal.{!canUpdate && ' Proses membutuhkan izin accounting.update.'}</p>
          </form>
        </Card>

        <Card className="p-4 sm:p-5">
          <div className="mb-3 flex items-center gap-2 border-b border-slate-100 pb-3">
            <span className="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-50 text-amber-600"><RefreshCw className="h-4 w-4" /></span>
            <h2 className="text-sm font-semibold text-slate-800">Proses Tahunan</h2>
          </div>
          <form onSubmit={submitYearly} className="space-y-3">
            {yErr && <FormError errors={yform.errors} />}
            <Input label="Tahun" type="number" min="2000" max="2100" value={yform.data.year} onChange={(e: any) => yform.setData('year', parseInt(e.target.value) || 0)} error={yform.errors.year} containerClassName="sm:w-40" />
            <div className="border-t border-slate-100 pt-3">
              {canUpdate ? <Btn type="submit" loading={yform.processing} disabled={yform.processing} icon={<Play className="h-4 w-4" />}>Proses Tahunan</Btn> : <span className="text-xs text-slate-400">Proses tahunan membutuhkan izin accounting.update.</span>}
            </div>
            <p className="text-xs text-slate-400">Membutuhkan 12 bulan pada tahun tersebut sudah closed.</p>
          </form>
        </Card>
      </div>

      <SectionCard title="Daftar Periode" bodyClassName="p-0">
        {rErr && <div className="p-4"><FormError errors={rform.errors} /></div>}
        {(periods || []).length === 0 ? (
          <Empty title="Belum ada periode diproses" description="Periode akan tercatat setelah proses bulanan dijalankan." className="py-8" />
        ) : (
          <TableWrap>
            <Table className="min-w-[520px]">
              <Thead><tr><Th>Periode</Th><Th>Status</Th><Th>Diproses</Th><Th className="text-right">Aksi</Th></tr></Thead>
              <Tbody>
                {(periods || []).map((p: any) => (
                  <Tr key={p.id}>
                    <Td className="font-medium text-slate-800">{p.year}-{String(p.month).padStart(2, '0')}</Td>
                    <Td><StatusBadge status={p.status}>{statusLabel[p.status] || p.status}</StatusBadge></Td>
                    <Td className="text-slate-500">{p.processed_at || '—'}</Td>
                    <Td className="text-right">
                      {canUpdate && (p.status === 'closed' || p.status === 'needs_reprocess') && (
                        <Btn type="button" variant="outline" size="sm" loading={rform.processing} disabled={rform.processing} onClick={() => markReprocess(p)} icon={<RefreshCw className="h-3.5 w-3.5" />}>Proses Ulang</Btn>
                      )}
                    </Td>
                  </Tr>
                ))}
              </Tbody>
            </Table>
          </TableWrap>
        )}
      </SectionCard>

      <SectionCard title="Riwayat Run" bodyClassName="p-0">
        {(runs || []).length === 0 ? (
          <Empty title="Belum ada riwayat run" description="Aktivitas proses bulanan dan tahunan tercatat di sini." className="py-8" />
        ) : (
          <ul className="divide-y divide-slate-100 text-sm">
            {(runs || []).map((r: any) => (
              <li key={r.id} className="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5">
                <span className="font-medium text-slate-800">
                  {r.type} — {r.year}-{String(r.month).padStart(2, '0')}
                </span>
                <span className="flex flex-wrap items-center gap-2">
                  {r.error_message && <span className="text-xs text-red-600">{r.error_message}</span>}
                  <Badge tone={r.status === 'success' ? 'green' : r.status === 'failed' ? 'red' : 'slate'}>{runStatusLabel[r.status] || r.status}</Badge>
                </span>
              </li>
            ))}
          </ul>
        )}
      </SectionCard>
    </div>
  );
}
