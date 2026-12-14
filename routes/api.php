<?php

use App\Http\Controllers\SensorController;
use App\Http\Middleware\CheckApiKey;
use Illuminate\Support\Facades\Route;

// URL jadi: POST /api/sensor  (prefix /api otomatis)
Route::post('/sensor', [SensorController::class, 'store'])
    ->middleware(CheckApiKey::class)
    ->name('sensor.store');
