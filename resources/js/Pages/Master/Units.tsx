import { SimpleCrud } from '../../Components/Crud';
export default function Units({ units, filters }: any) {
  return <SimpleCrud title="Satuan" itemsProp={units} endpoint="/master/units" filters={filters}
    fields={[{ name: 'code', label: 'Kode' }, { name: 'name', label: 'Nama' }, { name: 'is_active', label: 'Aktif', type: 'checkbox' }]}
    columns={[{ key: 'code', label: 'Kode' }, { key: 'name', label: 'Nama' }]} />;
}
