<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dudi_jurusan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dudi_id')->constrained('dudi')->cascadeOnDelete();
            $table->foreignId('jurusan_id')->constrained('jurusan')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['dudi_id', 'jurusan_id'], 'idx_dudi_jurusan_unique');
        });

        // Backfill otomatis dari data ploting_pkl yang sudah ada agar koordinator tidak kehilangan akses DUDI berjalan
        $pairs = DB::table('ploting_pkl')
            ->join('siswa', 'ploting_pkl.siswa_id', '=', 'siswa.id')
            ->join('kelas', 'siswa.kelas_id', '=', 'kelas.id')
            ->select('ploting_pkl.dudi_id', 'kelas.jurusan_id')
            ->distinct()
            ->get();

        $now = now();
        foreach ($pairs as $pair) {
            DB::table('dudi_jurusan')->insertOrIgnore([
                'dudi_id' => $pair->dudi_id,
                'jurusan_id' => $pair->jurusan_id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dudi_jurusan');
    }
};
