<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// =====================================================
// PROGRAMACIÓN ETL: PostgreSQL → MongoDB
// =====================================================
// Ejecutar sincronización cada 10 minutos
Schedule::command('sync:postgres-mongo --tabla=usuarios_sistema')
    ->everyTenMinutes()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/sync-mongo.log'));
// =====================================================
// PROGRAMACIÓN ETL: PostgreSQL ↔ Firebase
// =====================================================

// 1. PostgreSQL → Firebase (Cada 5 minutos)
Schedule::command('sync:products-to-firebase')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/sync-firebase-out.log'));

Schedule::command('sync:clients-to-firebase')
    ->everyTenMinutes()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/sync-clients-out.log'));

// 2. Firebase → PostgreSQL (Cada 1 minuto - Polling)
Schedule::command('sync:firebase-to-postgres')
    ->everyMinute()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/sync-firebase-in.log'));
