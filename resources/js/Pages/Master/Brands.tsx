import { SimpleCrud } from '../../Components/Crud';

export default function Brands({ brands, filters }: any) {
  return <SimpleCrud title="Brand / Merek" subtitle="Master merek item (CORE_UPDATE_VERIFIED)" itemsProp={brands} endpoint="/master/brands" filters={filters}
    fields={[{ name: 'code', label: 'Kode' }, { name: 'name', label: 'Nama' }, { name: 'is_active', label: 'Aktif', type: 'checkbox' }]}
    columns={[{ key: 'code', label: 'Kode' }, { key: 'name', label: 'Nama' }]} />;
}
