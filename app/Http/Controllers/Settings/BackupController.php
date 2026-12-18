<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use App\Services\BackupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class BackupController extends Controller
{
    public function __construct(private AuditService $audit, private BackupService $backup) {}

    public function download(Request $request)
    {
        $this->authorize('settings.backup');
        $db = \Illuminate\Support\Facades\DB::connection()->getDatabaseName();
        $filename = 'ipos-full-backup-' . $db . '-' . now()->format('YmdHis') . '.sql';
        $this->audit->log('backup.download', null, [], ['by' => $request->user()->id, 'database' => $db, 'format' => 'sql-full']);

        return Response::streamDownload(function () use ($request) {
            foreach ($this->backup->dumpSqlLines() as $line) {
                echo $line;
            }
        }, $filename, ['Content-Type' => 'application/sql; charset=UTF-8']);
    }

    public function restore(Request $request)
    {
        $this->authorize('settings.backup');
        $request->validate(['confirm' => 'required|in:RESTORE']);

        return $this->backWith(
            'Restore via web dinonaktifkan permanen. Ikuti prosedur manual restore ke database terpisah (lihat docs/architecture.md).',
            'error'
        );
    }
}