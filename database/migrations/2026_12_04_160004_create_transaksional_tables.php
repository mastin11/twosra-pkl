<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presensi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ploting_pkl_id')->constrained('ploting_pkl')->cascadeOnDelete();
            $table->date('tanggal');
            $table->time('jam_masuk')->nullable();
            $table->time('jam_pulang')->nullable();
            $table->decimal('lat_masuk', 10, 8)->nullable();
            $table->decimal('long_masuk', 11, 8)->nullable();
            $table->decimal('jarak_masuk_meter', 8, 2)->nullable();
            $table->decimal('lat_pulang', 10, 8)->nullable();
            $table->decimal('long_pulang', 11, 8)->nullable();
            $table->decimal('jarak_pulang_meter', 8, 2)->nullable();
            $table->enum('status', ['H', 'TAM', 'TAP', 'I', 'S', 'A', 'L', 'MENUNGGU_APPROVAL']);
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->unique(['ploting_pkl_id', 'tanggal'], 'idx_presensi_plot_tgl');
            $table->index(['tanggal', 'status'], 'idx_presensi_tgl_status');
            $table->index(['ploting_pkl_id', 'status'], 'idx_presensi_plot_status');
        });

        Schema::create('jurnal_harian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ploting_pkl_id')->constrained('ploting_pkl')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('judul_kegiatan', 200);
            $table->text('deskripsi');
            $table->string('foto_kegiatan', 255);
            $table->enum('status', ['approved'])->default('approved');
            $table->timestamp('waktu_kirim');
            $table->timestamps();

            $table->unique(['ploting_pkl_id', 'tanggal']);
        });

        Schema::create('perizinan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ploting_pkl_id')->constrained('ploting_pkl')->cascadeOnDelete();
            $table->enum('jenis_izin', ['I', 'S']);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->text('keterangan');
            $table->string('berkas_bukti', 255);
            $table->enum('approval_dudi', ['pending', 'disetujui', 'ditolak'])->default('pending');
            $table->enum('approval_sekolah', ['pending', 'disetujui', 'ditolak'])->default('pending');
            $table->string('catatan_dudi', 255)->nullable();
            $table->string('catatan_sekolah', 255)->nullable();
            $table->enum('status_final', ['pending', 'disetujui', 'ditolak'])->default('pending');
            $table->timestamp('disetujui_pada')->nullable();
            $table->timestamps();

            $table->index(['ploting_pkl_id', 'status_final']);
        });

        Schema::create('kunjungan_dudi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('periode_pkl')->cascadeOnDelete();
            $table->foreignId('guru_id')->constrained('guru')->restrictOnDelete();
            $table->foreignId('dudi_id')->constrained('dudi')->restrictOnDelete();
            $table->date('tanggal_visit');
            $table->enum('tahap_visit', ['tahap_1_pengantaran', 'tahap_2_monitoring', 'tahap_3_penjemputan', 'insidental']);
            $table->text('catatan_evaluasi');
            $table->text('kendala')->nullable();
            $table->string('foto_visit', 255);
            $table->timestamps();

            $table->index(['periode_id', 'guru_id', 'dudi_id'], 'idx_kunjungan_guru_periode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kunjungan_dudi');
        Schema::dropIfExists('perizinan');
        Schema::dropIfExists('jurnal_harian');
        Schema::dropIfExists('presensi');
    }
};
