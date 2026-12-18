import { SimpleCrud } from '../../Components/Crud';
export default function Suppliers({ suppliers, filters }: any) {
  return <SimpleCrud title="Supplier" itemsProp={suppliers} endpoint="/master/suppliers" filters={filters}
    fields={[
      { name: 'code', label: 'Kode' }, { name: 'name', label: 'Nama' }, { name: 'contact_person', label: 'Kontak' },
      { name: 'phone', label: 'Telepon' }, { name: 'email', label: 'Email', type: 'email' }, { name: 'address', label: 'Alamat', type: 'textarea', span: true },
      { name: 'npwp', label: 'NPWP' }, { name: 'credit_limit', label: 'Limit Kredit', type: 'number' }, { name: 'payment_term_days', label: 'Tempo (hari)', type: 'number' },
      { name: 'opening_balance', label: 'Saldo Awal Hutang', type: 'number' }, { name: 'is_active', label: 'Aktif', type: 'checkbox' },
    ]}
    columns={[{ key: 'code', label: 'Kode' }, { key: 'name', label: 'Nama' }, { key: 'phone', label: 'Telepon' }, { key: 'email', label: 'Email' }]} />;
}
