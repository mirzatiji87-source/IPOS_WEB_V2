import { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Download, FileSpreadsheet, Upload } from 'lucide-react';
import {
  Alert, Btn, Card, Empty, FormError, Input, PageHeader, SectionCard, Table, TableWrap, Tbody, Td, Th, Thead, Tr, btnClass, useConfirm,
} from '../../Components/ui';

export default function ImportPage({ preview, errors }: any) {
  const confirm = useConfirm();
  const [performing, setPerforming] = useState(false);
  const form = useForm({ file: null as any });
  const submitPreview = (e: any) => {
    e.preventDefault();
    form.post('/settings/import/preview', { forceFormData: true, preserveScroll: true });
  };
  const doImport = async () => {
    if ((errors || []).length > 0) return;
    const ok = await confirm({
      title: 'Import item sekarang?',
      message: <>Sebanyak <b>{(preview || []).length} baris</b> akan diproses secara transaksional. Baris dengan kode duplikat dilewati. Lanjutkan?</>,
      confirmLabel: 'Import Sekarang',
    });
    if (!ok) return;
    setPerforming(true);
    router.post('/settings/import/perform', { rows: (preview || []).map((r: any) => r.data) }, {
      preserveScroll: true,
      onFinish: () => setPerforming(false),
    });
  };
  const hasError = Object.keys(form.errors || {}).length > 0;

  return (
    <div className="space-y-5">
      <Head title="Import Item — iPOS Web V2" />
      <PageHeader
        title="Import Excel / CSV (Item)"
        subtitle="Unggah file, validasi melalui preview, lalu import baris yang valid."
        icon={<FileSpreadsheet className="h-4 w-4" />}
        action={<a href="/settings/import/template" className={btnClass('primary')}><Download className="h-4 w-4" /> Unduh Template CSV</a>}
      />

      <Card className="p-4 sm:p-5">
        <form onSubmit={submitPreview} className="space-y-3">
          {hasError && <FormError errors={form.errors} />}
          <div className="flex flex-col gap-3 sm:flex-row sm:items-end">
            <Input label="File CSV/XLSX (maks 5MB)" type="file" accept=".csv,.xlsx,.xls" onChange={(e: any) => form.setData('file', e.target.files?.[0] || null)} error={form.errors.file} hint="Gunakan template CSV agar kolom sesuai." containerClassName="min-w-0 flex-1" />
            <Btn type="submit" loading={form.processing} disabled={form.processing || !form.data.file} icon={<Upload className="h-4 w-4" />} className="sm:shrink-0">Preview &amp; Validasi</Btn>
          </div>
        </form>
      </Card>

      {errors && errors.length > 0 && (
        <Alert tone="error" title={`Error validasi (${errors.length})`}>
          <ul className="mt-1 max-h-56 space-y-1 overflow-y-auto text-xs">
            {errors.map((e: any, i: number) => <li key={i}><b>Baris {e.row}:</b> {e.message}</li>)}
          </ul>
        </Alert>
      )}

      {preview && preview.length > 0 ? (
        <SectionCard
          title={`Preview Import (${preview.length} baris)`}
          action={(
            <Btn onClick={doImport} loading={performing} disabled={performing || (errors || []).length > 0} icon={<Upload className="h-4 w-4" />}>
              {performing ? 'Mengimport...' : 'Import Sekarang'}
            </Btn>
          )}
          bodyClassName="p-0"
        >
          <TableWrap>
            <Table className="min-w-[640px]">
              <Thead><tr><Th>Baris</Th><Th>Kode</Th><Th>Nama</Th><Th>Tipe</Th></tr></Thead>
              <Tbody>
                {preview.map((r: any) => (
                  <Tr key={r.row}>
                    <Td className="tabular-nums text-slate-500">{r.row}</Td>
                    <Td className="font-mono text-xs font-medium text-slate-800">{r.data.code}</Td>
                    <Td className="font-medium text-slate-800">{r.data.name}</Td>
                    <Td>{r.data.type}</Td>
                  </Tr>
                ))}
              </Tbody>
            </Table>
          </TableWrap>
          <div className="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 p-4">
            <p className="text-xs text-slate-500">{(errors || []).length > 0 ? 'Perbaiki error validasi pada file lalu unggah ulang sebelum import.' : 'Import bersifat transaksional dan melewati kode duplikat.'}</p>
            <Btn onClick={doImport} loading={performing} disabled={performing || (errors || []).length > 0} icon={<Upload className="h-4 w-4" />}>Import Sekarang</Btn>
          </div>
        </SectionCard>
      ) : (
        !errors?.length && (
          <Card><Empty icon={<FileSpreadsheet className="h-5 w-5" />} title="Belum ada data preview" description="Pilih file CSV/XLSX lalu klik Preview & Validasi untuk memeriksa baris sebelum import." /></Card>
        )
      )}

      <Alert tone="warning" title="Import dari iPos 3.x masih EXTENSION">
        Import langsung dari database iPos 3.x memerlukan mapping dan preview terpisah, belum otomatis.
      </Alert>
    </div>
  );
}
