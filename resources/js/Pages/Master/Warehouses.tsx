import { SimpleCrud } from '../../Components/Crud';
export default function Warehouses({ warehouses, filters }: any) {
  return <SimpleCrud title="Gudang" itemsProp={warehouses} endpoint="/master/warehouses" filters={filters}
    fields={[{ name: 'code', label: 'Kode' }, { name: 'name', label: 'Nama' }, { name: 'address', label: 'Alamat' }, { name: 'is_active', label: 'Aktif', type: 'checkbox' }, { name: 'is_default', label: 'Default', type: 'checkbox' }]}
    columns={[{ key: 'code', label: 'Kode' }, { key: 'name', label: 'Nama' }, { key: 'address', label: 'Alamat' }]} />;
}
