<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aspek_nilai', function (Blueprint $table) {
            $table->id();
            $table->string('nama_aspek', 150);
            $table->enum('kategori', ['non_teknis', 'teknis']);
            $table->unsignedTinyInteger('urutan')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('nilai_pkl', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ploting_pkl_id')->constrained('ploting_pkl')->cascadeOnDelete();
            $table->foreignId('aspek_nilai_id')->constrained('aspek_nilai')->restrictOnDelete();
            $table->decimal('nilai_angka', 5, 2);
            $table->timestamps();

            $table->unique(['ploting_pkl_id', 'aspek_nilai_id']);
        });

        Schema::create('rekap_nilai_akhir', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ploting_pkl_id')->unique()->constrained('ploting_pkl')->cascadeOnDelete();
            $table->decimal('nilai_rata_rata', 5, 2);
            $table->string('predikat', 50);
            $table->text('catatan_dudi')->nullable();
            $table->foreignId('dinilai_oleh_id')->constrained('users')->restrictOnDelete();
            $table->boolean('is_override')->default(false);
            $table->timestamp('waktu_penilaian');
            $table->timestamps();
        });

        Schema::create('sertifikat_pkl', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ploting_pkl_id')->unique()->constrained('ploting_pkl')->cascadeOnDelete();
            $table->string('nomor_sertifikat', 100)->unique();
            $table->string('kode_qr_hash', 64)->unique();
            $table->string('file_pdf_path', 255)->nullable();
            $table->date('tanggal_terbit');
            $table->timestamps();

            $table->index('kode_qr_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sertifikat_pkl');
        Schema::dropIfExists('rekap_nilai_akhir');
        Schema::dropIfExists('nilai_pkl');
        Schema::dropIfExists('aspek_nilai');
    }
};
