<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sensor_readings', function (Blueprint $table) {
            $table->id();
            $table->string('device_id', 50)->default('esp32-01');
            $table->decimal('temperature', 5, 2);          // suhu (C)
            $table->decimal('humidity', 5, 2);             // kelembapan (%)
            $table->unsignedBigInteger('seq')->nullable(); // nomor kirim dari ESP32 (hitung packet loss)
            $table->string('boot_id', 20)->nullable();     // id sesi nyala ESP32
            $table->unsignedInteger('latency_ms')->nullable(); // waktu kirim HTTP (ms)
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sensor_readings');
    }
};
