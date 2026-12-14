<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SensorReading extends Model
{
    protected $fillable = [
        'device_id',
        'temperature',
        'humidity',
        'seq',
        'boot_id',
        'latency_ms',
    ];

    protected $casts = [
        'temperature' => 'float',
        'humidity'    => 'float',
    ];
}
