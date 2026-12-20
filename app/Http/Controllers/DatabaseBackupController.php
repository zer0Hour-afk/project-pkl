<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\DatabaseBackupService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DatabaseBackupController extends Controller
{
    public function download(Request $request, DatabaseBackupService $backupService): StreamedResponse
    {
        $connection = \DB::connection();
        abort_unless($connection->getDriverName() === 'mysql', 501, 'Unduhan backup saat ini hanya mendukung MySQL.');

        AuditLog::create([
            'user_id' => $request->user()->id,
            'event' => 'backup',
            'auditable_type' => 'Database',
            'auditable_id' => null,
            'changes' => ['format' => 'mysql-sql'],
        ]);

        return response()->streamDownload(function () use ($backupService): void {
            $backupService->dump(fn (string $sql) => print($sql));
        }, 'siremon-backup-' . now()->format('Ymd-His') . '.sql', [
            'Content-Type' => 'application/sql; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
        ]);
    }

}
