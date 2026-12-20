<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const CODE_MAP = [
        'tujuans' => ['SIREMON-2026-PILOT-TUJ-001', 'SIREMON-2026-TUJ-001'],
        'programs' => ['SIREMON-2026-PILOT-PRG-001', 'SIREMON-2026-PRG-001'],
        'kegiatans' => ['SIREMON-2026-PILOT-KEG-001', 'SIREMON-2026-KEG-001'],
        'sub_kegiatans' => ['SIREMON-2026-PILOT-SUB-001', 'SIREMON-2026-SUB-001'],
    ];

    public function up(): void
    {
        foreach (self::CODE_MAP as $table => [$oldCode, $newCode]) {
            $oldExists = DB::table($table)->where('kode', $oldCode)->exists();
            $newExists = DB::table($table)->where('kode', $newCode)->exists();

            if ($oldExists && $newExists) {
                throw new RuntimeException("Tidak dapat menormalkan kode di {$table}: {$newCode} sudah digunakan.");
            }

            DB::table($table)->where('kode', $oldCode)->update(['kode' => $newCode]);
        }
    }

    public function down(): void
    {
        foreach (self::CODE_MAP as $table => [$oldCode, $newCode]) {
            $oldExists = DB::table($table)->where('kode', $oldCode)->exists();
            $newExists = DB::table($table)->where('kode', $newCode)->exists();

            if ($oldExists && $newExists) {
                throw new RuntimeException("Tidak dapat mengembalikan kode di {$table}: {$oldCode} sudah digunakan.");
            }

            DB::table($table)->where('kode', $newCode)->update(['kode' => $oldCode]);
        }
    }
};
