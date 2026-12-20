<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;

class DatabaseBackupService
{
    public function dump(callable $write): int
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'mysql') {
            throw new RuntimeException('Backup terjadwal saat ini hanya mendukung MySQL.');
        }

        $pdo = $connection->getPdo();
        $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');
        $tableCount = 0;

        try {
            $write("-- SIREMON MySQL backup generated " . now()->toIso8601String() . "\n");
            $write("SET FOREIGN_KEY_CHECKS=0;\n\n");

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

                $write("DROP TABLE IF EXISTS {$quotedTable};\n{$createRow[1]};\n");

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
                    $write("INSERT INTO {$quotedTable} ({$columnList}) VALUES (" . implode(', ', $values) . ");\n");
                }
                $write("\n");
                $tableCount++;
            }

            $write("SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }

        return $tableCount;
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
