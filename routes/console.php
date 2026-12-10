<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('pkl:evaluasi-presensi')
    ->dailyAt('23:59')
    ->timezone('Asia/Jakarta');
