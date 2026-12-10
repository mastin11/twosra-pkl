<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dudi', function (Blueprint $table) {
            $table->id();
            $table->string('nama_perusahaan', 150);
            $table->string('bidang_usaha', 100)->nullable();
            $table->text('alamat');
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->unsignedSmallInteger('radius_meter')->default(100);
            $table->time('jam_masuk')->default('08:00:00');
            $table->time('jam_pulang')->default('17:00:00');
            $table->unsignedTinyInteger('toleransi_menit')->default(15);
            $table->unsignedTinyInteger('hari_kerja')->default(5);
            $table->string('nama_pic', 100);
            $table->string('kontak_pic', 20);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('pembimbing_dudi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('dudi_id')->constrained('dudi')->cascadeOnDelete();
            $table->string('nama_lengkap', 150);
            $table->string('jabatan', 100)->nullable();
            $table->string('no_hp', 20);
            $table->boolean('is_pic_utama')->default(true);
            $table->timestamps();

            $table->index('dudi_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembimbing_dudi');
        Schema::dropIfExists('dudi');
    }
};
