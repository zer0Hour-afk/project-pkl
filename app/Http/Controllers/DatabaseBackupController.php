<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use PDO;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DatabaseBackupController extends Controller
{
    public function download(Request $request): StreamedResponse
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

        return response()->streamDownload(function () use ($connection): void {
            $pdo = $connection->getPdo();
            $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');
            try {
                echo "-- SIREMON MySQL backup generated " . now()->toIso8601String() . "\n";
                echo "SET FOREIGN_KEY_CHECKS=0;\n\n";

                $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
                if ($tables === false) {
                    throw new RuntimeException('Tidak dapat membaca daftar tabel untuk backup.');
                }

                foreach ($tables->fetchAll(PDO::FETCH_NUM) as $tableRow) {
                    $table = (string) $tableRow[0];
                    $quotedTable = $this->quoteIdentifier($table);
                    $create = $pdo->query("SHOW CREATE TABLE {$quotedTable}");
                    $createRow = $create === false ? false : $create->fetch(PDO::FETCH_NUM);
                    if (!is_array($createRow) || !isset($createRow[1])) {
                        throw new RuntimeException("Tidak dapat membaca struktur tabel {$table}.");
                    }

                    echo "DROP TABLE IF EXISTS {$quotedTable};\n{$createRow[1]};\n";

                    $columnsQuery = $pdo->query("SHOW COLUMNS FROM {$quotedTable}");
                    if ($columnsQuery === false) {
                        throw new RuntimeException("Tidak dapat membaca kolom tabel {$table}.");
                    }
                    $columns = [];
                    foreach ($columnsQuery->fetchAll(PDO::FETCH_ASSOC) as $column) {
                        if (!str_contains(strtolower((string) $column['Extra']), 'generated')) {
                            $columns[] = (string) $column['Field'];
                        }
                    }

                    $columnList = implode(', ', array_map($this->quoteIdentifier(...), $columns));
                    $rows = $pdo->query("SELECT {$columnList} FROM {$quotedTable}");
                    if ($rows === false) {
                        throw new RuntimeException("Tidak dapat membaca data tabel {$table}.");
                    }
                    while ($row = $rows->fetch(PDO::FETCH_NUM)) {
                        $values = array_map(
                            fn ($value) => $value === null ? 'NULL' : $this->quoteValue($pdo, $value),
                            $row,
                        );
                        echo "INSERT INTO {$quotedTable} ({$columnList}) VALUES (" . implode(', ', $values) . ");\n";
                    }
                    echo "\n";
                }

                echo "SET FOREIGN_KEY_CHECKS=1;\n";
            } finally {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
            }
        }, 'siremon-backup-' . now()->format('Ymd-His') . '.sql', [
            'Content-Type' => 'application/sql; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }

    private function quoteValue(PDO $pdo, mixed $value): string
    {
        $quoted = $pdo->quote((string) $value);
        if ($quoted === false) {
            throw new RuntimeException('Tidak dapat mengodekan nilai untuk file backup.');
        }

        return $quoted;
    }
}
