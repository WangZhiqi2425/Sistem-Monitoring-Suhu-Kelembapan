<?php

namespace App\Http\Controllers;

use App\Models\SensorReading;
use Illuminate\Http\Request;

class SensorController extends Controller
{
    // POST /api/sensor  <- dipanggil ESP32
    public function store(Request $request)
    {
        $data = $request->validate([
            'device_id'   => 'nullable|string|max:50',
            'temperature' => 'required|numeric|between:-40,80',
            'humidity'    => 'required|numeric|between:0,100',
            'seq'         => 'nullable|integer|min:0',
            'boot_id'     => 'nullable|string|max:20',
            'latency_ms'  => 'nullable|integer|min:0',
        ]);

        $data['device_id'] = $data['device_id'] ?? 'esp32-01';

        $reading = SensorReading::create($data);

        return response()->json([
            'status' => 'ok',
            'id'     => $reading->id,
        ], 201);
    }
}
