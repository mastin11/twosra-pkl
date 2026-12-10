<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periode_pkl', function (Blueprint $table) {
            $table->id();
            $table->string('nama_periode', 100);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->enum('status', ['draft', 'aktif', 'diarsipkan'])->default('draft');
            $table->timestamp('diarsipkan_pada')->nullable();
            $table->timestamps();
        });

        Schema::create('koordinator_jurusan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('periode_pkl')->cascadeOnDelete();
            $table->foreignId('jurusan_id')->constrained('jurusan')->cascadeOnDelete();
            $table->foreignId('guru_id')->constrained('guru')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['periode_id', 'jurusan_id']);
        });

        Schema::create('ploting_pkl', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('periode_pkl')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('dudi_id')->constrained('dudi')->restrictOnDelete();
            $table->foreignId('guru_id')->constrained('guru')->restrictOnDelete();
            $table->foreignId('pembimbing_dudi_id')->nullable()->constrained('pembimbing_dudi')->nullOnDelete();
            $table->enum('status', ['aktif', 'selesai', 'dibatalkan'])->default('aktif');
            $table->timestamps();

            $table->unique(['periode_id', 'siswa_id']);
            $table->index(['periode_id', 'dudi_id'], 'idx_ploting_periode_dudi');
            $table->index(['guru_id', 'periode_id'], 'idx_ploting_guru_periode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ploting_pkl');
        Schema::dropIfExists('koordinator_jurusan');
        Schema::dropIfExists('periode_pkl');
    }
};
