import { SimpleCrud } from '../../Components/Crud';
export default function Customers({ customers, groups, salespeople, filters }: any) {
  return <SimpleCrud title="Pelanggan" itemsProp={customers} endpoint="/master/customers" filters={filters}
    fields={[
      { name: 'code', label: 'Kode' }, { name: 'name', label: 'Nama' },
      { name: 'customer_group_id', label: 'Grup', type: 'select', options: (groups || []).map((g: any) => ({ value: String(g.id), label: `${g.code} — ${g.name}` })) },
      { name: 'phone', label: 'Telepon' }, { name: 'email', label: 'Email', type: 'email' },
      { name: 'address', label: 'Alamat', type: 'textarea', span: true }, { name: 'npwp', label: 'NPWP' },
      { name: 'credit_limit', label: 'Limit Kredit', type: 'number' }, { name: 'opening_balance', label: 'Saldo Awal Piutang', type: 'number' },
      { name: 'default_salesperson_id', label: 'Sales Default', type: 'select', options: (salespeople || []).map((s: any) => ({ value: String(s.id), label: `${s.code} — ${s.name}` })) },
      { name: 'is_active', label: 'Aktif', type: 'checkbox' },
    ]}
    columns={[{ key: 'code', label: 'Kode' }, { key: 'name', label: 'Nama' }, { key: 'phone', label: 'Telepon' }, { key: 'point_balance', label: 'Saldo Point' }]} />;
}
