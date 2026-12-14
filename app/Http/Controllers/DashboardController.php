<?php

namespace App\Http\Controllers;

use App\Models\SensorReading;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    // Terapkan filter tanggal (?from=YYYY-MM-DD&to=YYYY-MM-DD)
    private function filtered(Request $request)
    {
        $request->validate([
            'from' => 'nullable|date',
            'to'   => 'nullable|date',
        ]);

        $query = SensorReading::query();

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->input('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->input('to'));
        }

        return $query;
    }

    // Halaman dashboard + tabel riwayat
    public function index(Request $request)
    {
        $readings = $this->filtered($request)
            ->orderByDesc('id')
            ->simplePaginate(20)
            ->withQueryString();

        return view('dashboard', compact('readings'));
    }

    // Data JSON untuk kartu, statistik, dan grafik (auto-refresh)
    public function data(Request $request)
    {
        $latest = SensorReading::orderByDesc('id')->first();

        $series = $this->filtered($request)
            ->orderByDesc('id')
            ->limit(300)
            ->get()
            ->reverse()
            ->values()
            ->map(fn ($r) => [
                't'    => $r->created_at->format('d/m H:i:s'),
                'temp' => $r->temperature,
                'hum'  => $r->humidity,
            ]);

        $s = $this->filtered($request)->selectRaw(
            'COUNT(*) as total,
             AVG(temperature) as avg_t, MIN(temperature) as min_t, MAX(temperature) as max_t,
             AVG(humidity) as avg_h, MIN(humidity) as min_h, MAX(humidity) as max_h,
             AVG(latency_ms) as avg_lat, MAX(latency_ms) as max_lat'
        )->first();

        // Packet loss: bandingkan nomor seq yang seharusnya ada vs yang diterima, per sesi nyala ESP32
        $sessions = $this->filtered($request)
            ->whereNotNull('boot_id')
            ->whereNotNull('seq')
            ->selectRaw('boot_id, COUNT(*) as c, MIN(seq) as mn, MAX(seq) as mx')
            ->groupBy('boot_id')
            ->get();

        $expected = $sessions->sum(fn ($x) => $x->mx - $x->mn + 1);
        $received = $sessions->sum('c');
        $loss     = $expected > 0 ? round(($expected - $received) / $expected * 100, 2) : null;

        return response()->json([
            'latest' => $latest ? [
                'temperature' => $latest->temperature,
                'humidity'    => $latest->humidity,
                'time'        => $latest->created_at->format('d M Y H:i:s'),
                'age_seconds' => now()->timestamp - $latest->created_at->timestamp,
            ] : null,
            'stats' => [
                'total'    => (int) $s->total,
                'avg_t'    => $s->avg_t !== null ? round($s->avg_t, 2) : null,
                'min_t'    => $s->min_t,
                'max_t'    => $s->max_t,
                'avg_h'    => $s->avg_h !== null ? round($s->avg_h, 2) : null,
                'min_h'    => $s->min_h,
                'max_h'    => $s->max_h,
                'avg_lat'  => $s->avg_lat !== null ? round($s->avg_lat, 1) : null,
                'max_lat'  => $s->max_lat,
                'loss_pct' => $loss,
                'expected' => $expected,
                'received' => $received,
            ],
            'series' => $series,
        ]);
    }

    // Unduh data mentah CSV (untuk dokumentasi / analisis error)
    public function export(Request $request)
    {
        $query = $this->filtered($request);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id', 'device_id', 'waktu', 'suhu_c', 'kelembapan_persen', 'seq', 'latency_ms', 'boot_id'], ',', '"', '');

            $query->chunkById(1000, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->id,
                        $r->device_id,
                        $r->created_at->format('Y-m-d H:i:s'),
                        $r->temperature,
                        $r->humidity,
                        $r->seq,
                        $r->latency_ms,
                        $r->boot_id,
                    ], ',', '"', '');
                }
            });

            fclose($out);
        }, 'data_sensor_' . now()->format('Ymd_His') . '.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
}
