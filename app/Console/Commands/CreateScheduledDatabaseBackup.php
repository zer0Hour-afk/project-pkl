<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\BackupRun;
use App\Models\User;
use App\Notifications\BackupStatusNotification;
use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Throwable;

class CreateScheduledDatabaseBackup extends Command
{
    protected $signature = 'siremon:backup';

    protected $description = 'Membuat backup database terjadwal dan mencatat hasilnya';

    public function handle(DatabaseBackupService $backupService): int
    {
        $run = BackupRun::create([
            'status' => 'running',
            'started_at' => now(),
        ]);

        $directory = rtrim((string) config('siremon.backup.path'), '/\\');
        $fileName = 'siremon-backup-' . now()->format('Ymd-His') . '.sql';
        $filePath = $directory . DIRECTORY_SEPARATOR . $fileName;

        try {
            if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
                throw new \RuntimeException('Direktori backup tidak dapat dibuat.');
            }

            $handle = fopen($filePath, 'wb');
            if ($handle === false) {
                throw new \RuntimeException('File backup tidak dapat dibuat.');
            }

            try {
                $tableCount = $backupService->dump(function (string $sql) use ($handle): void {
                    if (fwrite($handle, $sql) === false) {
                        throw new \RuntimeException('Tidak dapat menulis file backup.');
                    }
                });
            } finally {
                fclose($handle);
            }

            $size = filesize($filePath);
            if ($size === false) {
                throw new \RuntimeException('Ukuran file backup tidak dapat dibaca.');
            }

            $run->update([
                'status' => 'success',
                'file_name' => $fileName,
                'file_path' => $filePath,
                'table_count' => $tableCount,
                'size_bytes' => $size,
                'completed_at' => now(),
            ]);
            $this->applyRetention($directory);
            $this->recordAudit($run);
            $this->notifyAdmins($run);

            $this->info("Backup berhasil dibuat: {$fileName}");
            return self::SUCCESS;
        } catch (Throwable $exception) {
            report($exception);
            if (is_file($filePath)) {
                unlink($filePath);
            }

            $run->update([
                'status' => 'failed',
                'file_name' => $fileName,
                'file_path' => null,
                'error' => $exception->getMessage(),
                'completed_at' => now(),
            ]);
            $this->recordAudit($run);
            $this->notifyAdmins($run);

            $this->error('Backup database gagal: ' . $exception->getMessage());
            return self::FAILURE;
        }
    }

    private function applyRetention(string $directory): void
    {
        $retention = max(1, (int) config('siremon.backup.retention', 30));
        $files = collect(File::files($directory))
            ->filter(fn ($file) => str_starts_with($file->getFilename(), 'siremon-backup-')
                && $file->getExtension() === 'sql')
            ->sortByDesc(fn ($file) => $file->getMTime())
            ->values();

        $files->slice($retention)->each(fn ($file) => unlink($file->getPathname()));
    }

    private function recordAudit(BackupRun $run): void
    {
        AuditLog::create([
            'event' => 'backup',
            'auditable_type' => 'Database',
            'auditable_id' => null,
            'changes' => [
                'status' => $run->status,
                'file_name' => $run->file_name,
                'table_count' => $run->table_count,
                'size_bytes' => $run->size_bytes,
                'error' => $run->error,
            ],
        ]);
    }

    private function notifyAdmins(BackupRun $run): void
    {
        $errors = [];
        foreach (User::where('role', 'admin')->get() as $admin) {
            try {
                $admin->notify(new BackupStatusNotification($run));
            } catch (Throwable $exception) {
                report($exception);
                $errors[] = $admin->email . ': ' . $exception->getMessage();
            }
        }

        if ($errors !== []) {
            $run->update(['notification_error' => implode("\n", $errors)]);
        }
    }
}
