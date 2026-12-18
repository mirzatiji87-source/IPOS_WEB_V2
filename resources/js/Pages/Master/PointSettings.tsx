import { Head, useForm } from '@inertiajs/react';
import { Award } from 'lucide-react';
import {
  Alert, Btn, Card, Checkbox, Empty, FormError, Input, PageHeader, StatusBadge,
  Table, TableWrap, Tbody, Td, Th, Thead, Tr,
} from '../../Components/ui';
import { fmtNum } from '../../lib/utils';

export default function PointSettings({ setting, transactions }: any) {
  const form = useForm({
    earn_enabled: !!setting?.earn_enabled,
    earn_per_amount: setting?.earn_per_amount ?? '',
    earn_amount_basis: setting?.earn_amount_basis ?? '',
    redeem_value_per_point: setting?.redeem_value_per_point ?? '',
    expiry_days: setting?.expiry_days ?? '',
  });
  const submit = (e: any) => {
    e.preventDefault();
    form.put('/master/points', { preserveScroll: true });
  };
  const hasError = Object.keys(form.errors || {}).length > 0;

  return (
    <div className="space-y-5">
      <Head title="Pengaturan Point — iPOS Web V2" />
      <PageHeader
        title="Pengaturan Point Pelanggan"
        subtitle="Konfigurasi earn dan redeem point pelanggan."
        icon={<Award className="h-4 w-4" />}
      />

      <Alert tone="warning" title="Rasio dan expiry berstatus BLOCKED">
        Rasio, expiry, dan formula point belum ditetapkan pemilik. Biarkan kosong agar point tidak dihitung — sistem tidak mengarang aturan bisnis.
      </Alert>

      <Card className="p-4 sm:p-5">
        <form onSubmit={submit} className="space-y-4">
          {hasError && <FormError errors={form.errors} />}
          <Checkbox
            label="Aktifkan Earn Point"
            hint="Jika aktif, transaksi yang memenuhi syarat dapat menghasilkan point sesuai konfigurasi."
            checked={form.data.earn_enabled}
            onChange={(e: any) => form.setData('earn_enabled', e.target.checked)}
          />
          <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <Input label="Point per Basis" type="number" inputMode="decimal" step="0.01" min="0" value={form.data.earn_per_amount} onChange={(e: any) => form.setData('earn_per_amount', e.target.value)} error={form.errors.earn_per_amount} hint="BLOCKED — kosongkan bila belum ada ketetapan." placeholder="Kosong" />
            <Input label="Basis Nominal (Rp)" type="number" inputMode="decimal" step="0.01" min="0" value={form.data.earn_amount_basis} onChange={(e: any) => form.setData('earn_amount_basis', e.target.value)} error={form.errors.earn_amount_basis} placeholder="Kosong" />
            <Input label="Nilai Tukar per Point (Rp)" type="number" inputMode="decimal" step="0.01" min="0" value={form.data.redeem_value_per_point} onChange={(e: any) => form.setData('redeem_value_per_point', e.target.value)} error={form.errors.redeem_value_per_point} placeholder="Kosong" />
            <Input label="Expiry (hari)" type="number" min="0" value={form.data.expiry_days} onChange={(e: any) => form.setData('expiry_days', e.target.value)} error={form.errors.expiry_days} placeholder="Kosong" />
          </div>
          <div className="flex justify-end border-t border-slate-100 pt-4">
            <Btn type="submit" loading={form.processing}>Simpan Pengaturan</Btn>
          </div>
        </form>
      </Card>

      <Card>
        <div className="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 sm:px-5">
          <h2 className="text-sm font-semibold text-slate-800">Riwayat Transaksi Point</h2>
          <span className="text-xs text-slate-400">50 transaksi terbaru</span>
        </div>
        <TableWrap>
          <Table className="min-w-[700px]">
            <Thead>
              <tr>
                <Th>Pelanggan</Th>
                <Th>Tipe</Th>
                <Th className="text-right">Point</Th>
                <Th className="text-right">Saldo</Th>
                <Th>Sumber</Th>
              </tr>
            </Thead>
            <Tbody>
              {(transactions || []).length === 0 && (
                <tr><td colSpan={5}><Empty title="Belum ada transaksi point" description="Transaksi point pelanggan akan tercatat di sini." /></td></tr>
              )}
              {(transactions || []).map((t: any) => (
                <Tr key={t.id}>
                  <Td className="font-medium text-slate-800">{t.customer?.name || '—'}</Td>
                  <Td><StatusBadge status={t.type}>{String(t.type || '—').replace(/_/g, ' ')}</StatusBadge></Td>
                  <Td className="text-right tabular-nums">{fmtNum(t.points)}</Td>
                  <Td className="text-right font-medium tabular-nums">{fmtNum(t.balance_after)}</Td>
                  <Td className="text-xs text-slate-500">{t.source_type}#{t.source_id}</Td>
                </Tr>
              ))}
            </Tbody>
          </Table>
        </TableWrap>
      </Card>
    </div>
  );
}
