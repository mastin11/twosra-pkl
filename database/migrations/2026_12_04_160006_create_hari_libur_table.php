<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hari_libur', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->string('keterangan', 150);
            $table->enum('tipe', ['nasional_api', 'sekolah_manual', 'dudi_khusus']);
            $table->foreignId('dudi_id')->nullable()->constrained('dudi')->cascadeOnDelete();
            $table->timestamps();

            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hari_libur');
    }
};
