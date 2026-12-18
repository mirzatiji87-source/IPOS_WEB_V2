import { SimpleCrud } from '../../Components/Crud';
export default function Salespeople({ salespeople, filters }: any) {
  return <SimpleCrud title="Sales / Salesperson" subtitle="Maks 4 per transaksi. Komisi: konfigurasi fleksibel, formula BLOCKED sampai aturan pemilik tersedia." itemsProp={salespeople} endpoint="/master/salespeople" filters={filters}
    fields={[{ name: 'code', label: 'Kode' }, { name: 'name', label: 'Nama' }, { name: 'phone', label: 'Telepon' }, { name: 'email', label: 'Email', type: 'email' }, { name: 'is_active', label: 'Aktif', type: 'checkbox' }]}
    columns={[{ key: 'code', label: 'Kode' }, { key: 'name', label: 'Nama' }, { key: 'phone', label: 'Telepon' }]} />;
}
