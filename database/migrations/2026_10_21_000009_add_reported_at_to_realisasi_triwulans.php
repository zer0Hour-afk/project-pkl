<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('realisasi_triwulans', function (Blueprint $table) {
            $table->timestamp('reported_at')->nullable();
        });

        DB::table('realisasi_triwulans')->update(['reported_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('realisasi_triwulans', function (Blueprint $table) {
            $table->dropColumn('reported_at');
        });
    }
};
