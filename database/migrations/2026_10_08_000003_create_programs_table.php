<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tujuan_id')->constrained('tujuans')->cascadeOnDelete();
            $table->string('kode', 50)->nullable();
            $table->string('nama');
            $table->text('sasaran')->nullable(); // Sasaran Program
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programs');
    }
};
