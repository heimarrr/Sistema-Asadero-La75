<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Ciclo 1: poda de tokens de Sanctum vencidos (expiración 12 h + limpieza).
Schedule::command('sanctum:prune-expired')->daily();
