# Initial Audit — iPOS Web V2

Tanggal: 2026-12-16. Sumber: inspeksi langsung folder V2 + query READ-ONLY.

## Kondisi awal project

- Working directory: `D:\Tugas_Project\PKL\ipos-web-v2` (skeleton Laravel 12.77.0 baru, bukan git repo).
- PHP 8.2.12 (XAMPP D:\xampp). Ekstensi: bcmath, mbstring, pdo_mysql, zip, exif, gd (baru diaktifkan di php.ini).
- Node v25.1.0, npm 11.6.2.
- Isi awal: hanya skeleton Laravel default (User model, welcome.blade, ExampleTest). Tidak ada modul bisnis sama sekali.
- package.json awal: Tailwind 4 + Vite 7 saja.

## Referensi V1 (read-only)

`D:\Tugas_Project\PKL\ipos-web` berisi implementasi Blade lama dengan banyak modul (items, purchases, sales, accounting, BOM, BG/cek, customer credit, dll).
Keputusan: V1 hanya bahan pembanding. Tidak disalin mentah, tidak diubah. V2 dibangun ulang dengan arsitektur services + Inertia React.

## Database safety (WAJIB)

- `.env` lama menunjuk `DB_DATABASE=ipos_webv2` di MySQL 5.7.33 (Laragon D:\laragon).
- Verifikasi READ-ONLY via PDO `information_schema`: database aktif `ipos_webv2`, 0 tabel terlihat saat audit ulang (klaim awal 115 tabel tidak terverifikasi; tetap diperlakukan tidak aman).
- Keputusan pemilik: buat DB khusus V2.
  - Development: `ipos_web_v2_dev` (dibuat, kosong) — `.env` diarahkan ke sini.
  - Testing: `ipos_web_v2_test` (dibuat, kosong) — `phpunit.xml` diarahkan ke sini.
- DB lama `ipos_webv2` TIDAK disentuh: tidak ada migration, seeder, truncate, drop.
- `migrate:fresh` hanya terikat pada database test khusus V2.
- Guard di TestCase: test abort bila nama database aktif tidak berakhiran `_test`.

## Stack terpasang

- Backend: Laravel 12.77, PHP 8.2.
- Frontend: Inertia.js (`inertiajs/inertia-laravel` v3) + React 19 + TypeScript + Tailwind CSS 4 + Vite 7.
- Permission: `spatie/laravel-permission` v6 (v8 butuh PHP 8.3 → tidak dipakai).
- Excel import/export: `maatwebsite/excel` 3.1.70.
- PDF: `barryvdh/laravel-dompdf` 3.1.
- Icon: lucide-react.

## Status awal fitur

Semua modul: GAP (belum ada). Dokumen ini titik awal; status di `docs/ipos4-feature-coverage.md`.
