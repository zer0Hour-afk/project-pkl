<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('realisasi_triwulans', function (Blueprint $table) {
            $table->text('faktor_penghambat')->nullable();
            $table->text('faktor_pendorong')->nullable();
            $table->text('rekomendasi')->nullable();
        });

        Schema::table('sub_kegiatans', function (Blueprint $table) {
            $table->string('penanggung_jawab')->nullable();
            $table->string('link_bukti_dukung', 2048)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('realisasi_triwulans', function (Blueprint $table) {
            $table->dropColumn(['faktor_penghambat', 'faktor_pendorong', 'rekomendasi']);
        });

        Schema::table('sub_kegiatans', function (Blueprint $table) {
            $table->dropColumn(['penanggung_jawab', 'link_bukti_dukung']);
        });
    }
};
