import { SimpleCrud } from '../../Components/Crud';
export default function Accounts({ accounts, filters }: any) {
  return <SimpleCrud title="Chart of Accounts" subtitle="Template generik Indonesia — bukan COA wajib resmi. Ubah via Settings." itemsProp={accounts} endpoint="/accounting/accounts" filters={filters}
    fields={[
      { name: 'code', label: 'Kode' }, { name: 'name', label: 'Nama' },
      { name: 'type', label: 'Jenis', type: 'select', options: [{ value: 'asset', label: 'Aset' }, { value: 'liability', label: 'Liabilitas' }, { value: 'equity', label: 'Ekuitas' }, { value: 'revenue', label: 'Pendapatan' }, { value: 'cogs', label: 'HPP' }, { value: 'expense', label: 'Beban' }] },
      { name: 'normal_balance', label: 'Saldo Normal', type: 'select', options: [{ value: 'debit', label: 'Debit' }, { value: 'credit', label: 'Kredit' }] },
      { name: 'subledger_type', label: 'Subledger (ar/ap/inventory)', type: 'select', options: [{ value: '', label: '—' }, { value: 'ar', label: 'AR' }, { value: 'ap', label: 'AP' }, { value: 'inventory', label: 'Inventory' }] },
      { name: 'is_control', label: 'Akun Kontrol', type: 'checkbox' }, { name: 'is_active', label: 'Aktif', type: 'checkbox' },
    ]}
    columns={[{ key: 'code', label: 'Kode' }, { key: 'name', label: 'Nama' }, { key: 'type', label: 'Jenis' }, { key: 'normal_balance', label: 'Normal' }, { key: 'subledger_type', label: 'Subledger' }]} />;
}
