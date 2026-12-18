import { SimpleCrud } from '../../Components/Crud';
export default function Categories({ categories, filters }: any) {
  return <SimpleCrud title="Kategori Item" itemsProp={categories} endpoint="/master/categories" filters={filters}
    fields={[{ name: 'code', label: 'Kode' }, { name: 'name', label: 'Nama' }, { name: 'is_active', label: 'Aktif', type: 'checkbox' }]}
    columns={[{ key: 'code', label: 'Kode' }, { key: 'name', label: 'Nama' }]} />;
}
