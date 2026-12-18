<?php
namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Unit;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class ImportController extends Controller
{
    private const HEADERS = ['code', 'name', 'type', 'base_unit_code', 'sale_price', 'cost_price', 'barcode'];

    public function template()
    {
        $this->authorize('settings.manage');
        $csv = "code,name,type,base_unit_code,sale_price,cost_price,barcode\nITM001,Contoh Barang,INV,PCS,10000,7000,\n";
        return response($csv)->header('Content-Type', 'text/csv')->header('Content-Disposition', 'attachment; filename="template-item.csv"');
    }

    public function preview(Request $request)
    {
        $this->authorize('settings.manage');
        $request->validate(['file' => 'required|file|mimes:csv,txt,xlsx,xls|max:5120']);
        $ext = strtolower($request->file('file')->getClientOriginalExtension());
        try {
            $matrix = in_array($ext, ['csv', 'txt']) ? $this->readCsv($request->file('file')->getRealPath()) : $this->readSpreadsheet($request->file('file'));
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['file' => 'File tidak dapat dibaca. Pastikan format CSV/XLSX valid dan tidak rusak.']);
        }
        [$rows, $errors] = $this->parseMatrix($matrix);
        return Inertia::render('Settings/Import', ['preview' => $rows, 'errors' => $errors, 'warehouses' => [], 'items' => []]);
    }

    public function perform(Request $request)
    {
        $this->authorize('settings.manage');
        $request->validate([
            'rows' => 'required|array|min:1|max:5000',
            'rows.*.code' => 'required|string|max:50',
            'rows.*.name' => 'required|string|max:255',
            'rows.*.type' => 'nullable|in:INV,SRV,NON-INV,ASM',
            'rows.*.base_unit_code' => 'nullable|string|max:50',
            'rows.*.sale_price' => 'nullable|numeric|min:0',
            'rows.*.cost_price' => 'nullable|numeric|min:0',
            'rows.*.barcode' => 'nullable|string|max:100',
        ]);
        $created = 0; $skipped = 0; $errors = [];
        DB::beginTransaction();
        try {
            foreach ($request->rows as $idx => $row) {
                $code = trim((string) $row['code']);
                if (Item::withTrashed()->where('code', $code)->exists()) {
                    $skipped++;
                    $errors[] = ['row' => $idx + 2, 'message' => "code {$code} sudah ada, skip"];
                    continue;
                }
                $unit = null;
                if (!empty($row['base_unit_code'])) {
                    $unit = Unit::withTrashed()->where('code', $row['base_unit_code'])->first();
                    if (!$unit) {
                        $unit = Unit::create(['code' => $row['base_unit_code'], 'name' => $row['base_unit_code'], 'is_active' => true]);
                    }
                }
                Item::create([
                    'code' => $code, 'name' => trim((string) $row['name']),
                    'type' => $row['type'] ?? 'INV',
                    'base_unit_id' => $unit?->id,
                    'sale_price' => $row['sale_price'] ?? 0,
                    'cost_price' => $row['cost_price'] ?? 0,
                    'barcode' => ($row['barcode'] ?? null) !== '' ? ($row['barcode'] ?? null) : null,
                    'is_active' => true,
                ]);
                $created++;
            }
            DB::commit();
            app(AuditService::class)->log('items_import', null, [], ['created' => $created, 'skipped' => $skipped, 'errors' => $errors]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->backWith('Import gagal diproses. Periksa kembali data preview lalu coba lagi.', 'error');
        }
        return redirect()->route('settings.import')->with('message', ['type' => 'success', 'text' => "Import selesai. Dibuat {$created}, skip {$skipped}."]);
    }

    public function index()
    {
        $this->authorize('settings.manage');
        return Inertia::render('Settings/Import', ['preview' => [], 'errors' => []]);
    }

    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new \RuntimeException('CSV tidak dapat dibuka.');
        }
        $matrix = [];
        try {
            while (($line = fgetcsv($handle)) !== false) {
                $matrix[] = $line;
            }
        } finally {
            fclose($handle);
        }
        return $matrix;
    }

    private function readSpreadsheet($file): array
    {
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getRealPath());
        try {
            return $spreadsheet->getActiveSheet()->toArray(null, true, false, false);
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    /**
     * @return array{0: array, 1: array}
     */
    private function parseMatrix(array $matrix): array
    {
        while (!empty($matrix) && $this->isBlankRow($matrix[0])) {
            array_shift($matrix);
        }
        if (empty($matrix)) {
            throw ValidationException::withMessages(['file' => 'File kosong atau header tidak ditemukan.']);
        }
        $rawHeader = array_shift($matrix);
        if (isset($rawHeader[0])) {
            $rawHeader[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $rawHeader[0]);
        }
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $rawHeader);
        while (!empty($header) && end($header) === '') {
            array_pop($header);
        }
        if (empty($header) || in_array('', $header, true)) {
            throw ValidationException::withMessages(['file' => 'Header kolom tidak valid atau ada kolom tanpa nama.']);
        }
        $missingHeaders = array_diff(['code', 'name'], $header);
        if (!empty($missingHeaders)) {
            throw ValidationException::withMessages(['file' => 'Kolom wajib tidak ditemukan pada header: ' . implode(', ', $missingHeaders) . '.']);
        }
        $rows = [];
        $errors = [];
        $seenCodes = [];
        $colCount = count($header);
        $line = 1;
        foreach ($matrix as $raw) {
            $line++;
            if ($this->isBlankRow($raw)) continue;
            if ($line > 5002) {
                $errors[] = ['row' => $line, 'message' => 'Maksimal 5000 baris data. Pecah file menjadi beberapa bagian.'];
                break;
            }
            $cells = array_values($raw);
            if (count($cells) !== $colCount) {
                $errors[] = ['row' => $line, 'message' => 'Jumlah kolom (' . count($cells) . ") tidak sesuai header ({$colCount})."];
                continue;
            }
            $data = [];
            foreach ($header as $i => $h) {
                $value = $cells[$i] ?? null;
                $data[$h] = is_string($value) ? trim($value) : $value;
            }
            if (!in_array('type', $header, true) || $data['type'] === null || $data['type'] === '') {
                $data['type'] = 'INV';
            }
            $rowMessage = null;
            if (($data['code'] ?? '') === '' || $data['code'] === null) $rowMessage = 'code kosong';
            elseif (!in_array($data['type'], ['INV', 'SRV', 'NON-INV', 'ASM'], true)) $rowMessage = 'type tidak valid';
            elseif (($data['name'] ?? '') === '' || $data['name'] === null) $rowMessage = 'name kosong';
            elseif (!empty($data['base_unit_code']) && mb_strlen((string) $data['base_unit_code']) > 50) $rowMessage = 'base_unit_code maksimal 50 karakter';
            elseif (($data['sale_price'] ?? '') !== '' && $data['sale_price'] !== null && (!is_numeric($data['sale_price']) || (float) $data['sale_price'] < 0)) $rowMessage = 'sale_price harus angka >= 0';
            elseif (($data['cost_price'] ?? '') !== '' && $data['cost_price'] !== null && (!is_numeric($data['cost_price']) || (float) $data['cost_price'] < 0)) $rowMessage = 'cost_price harus angka >= 0';
            elseif (!empty($data['barcode']) && mb_strlen((string) $data['barcode']) > 100) $rowMessage = 'barcode maksimal 100 karakter';
            elseif (isset($seenCodes[strtolower((string) $data['code'])])) $rowMessage = 'code duplikat di dalam file';
            if ($rowMessage !== null) {
                $errors[] = ['row' => $line, 'message' => $rowMessage];
                continue;
            }
            $seenCodes[strtolower((string) $data['code'])] = true;
            $rows[] = ['row' => $line, 'data' => $data];
        }
        return [$rows, $errors];
    }

    private function isBlankRow(array $row): bool
    {
        foreach ($row as $cell) {
            if ($cell !== null && trim((string) $cell) !== '') return false;
        }
        return true;
    }
}
