<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE presensi MODIFY COLUMN status ENUM('H', 'T', 'P', 'TP', 'TAM', 'TAP', 'I', 'S', 'A', 'L', 'MENUNGGU_APPROVAL') NOT NULL");
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("UPDATE presensi SET status = 'H' WHERE status IN ('P', 'TP')");
            DB::statement("ALTER TABLE presensi MODIFY COLUMN status ENUM('H', 'T', 'TAM', 'TAP', 'I', 'S', 'A', 'L', 'MENUNGGU_APPROVAL') NOT NULL");
        }
    }
};
