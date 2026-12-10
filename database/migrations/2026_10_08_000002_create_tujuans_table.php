<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tujuans', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->nullable();
            $table->string('nama'); // Tujuan / Sasaran Strategis
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tujuans');
    }
};
