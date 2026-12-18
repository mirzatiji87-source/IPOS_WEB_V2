import { SimpleCrud } from '../../Components/Crud';
export default function Banks({ banks, filters }: any) {
  return <SimpleCrud title="Bank" itemsProp={banks} endpoint="/master/banks" filters={filters}
    fields={[{ name: 'code', label: 'Kode' }, { name: 'name', label: 'Nama' }, { name: 'account_number', label: 'No. Rekening' }, { name: 'account_name', label: 'Atas Nama' }, { name: 'branch', label: 'Cabang' }, { name: 'is_active', label: 'Aktif', type: 'checkbox' }]}
    columns={[{ key: 'code', label: 'Kode' }, { key: 'name', label: 'Nama' }, { key: 'account_number', label: 'Rekening' }]} />;
}
