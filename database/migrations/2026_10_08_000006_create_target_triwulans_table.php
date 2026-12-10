<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('target_triwulans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_kegiatan_id')->constrained('sub_kegiatans')->cascadeOnDelete();
            $table->unsignedTinyInteger('triwulan'); // 1 s.d. 4
            $table->decimal('target', 15, 2)->default(0);
            $table->timestamps();

            $table->unique(['sub_kegiatan_id', 'triwulan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('target_triwulans');
    }
};
