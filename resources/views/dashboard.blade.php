<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Monitoring Suhu & Kelembapan</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <style>
        :root {
            --bg: #f2f5f7; --card: #ffffff; --text: #1f2933; --muted: #6b7785;
            --line: #e3e8ee; --accent: #2563eb; --ok: #16a34a; --bad: #dc2626;
            --temp: #ea580c; --hum: #0891b2;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #12161b; --card: #1b2128; --text: #e6eaee; --muted: #93a0ad;
                --line: #2b343d; --accent: #60a5fa; --ok: #4ade80; --bad: #f87171;
                --temp: #fb923c; --hum: #22d3ee;
            }
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: var(--bg); color: var(--text); }
        .wrap { max-width: 1100px; margin: 0 auto; padding: 20px 16px 50px; }
        h1 { font-size: 1.4rem; margin: 0 0 4px; }
        .sub { color: var(--muted); margin: 0 0 18px; font-size: .9rem; }
        .grid { display: grid; gap: 12px; }
        .g3 { grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); }
        .card { background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 16px; }
        .label { color: var(--muted); font-size: .8rem; text-transform: uppercase; letter-spacing: .04em; }
        .big { font-size: 2.6rem; font-weight: 700; line-height: 1.1; margin-top: 6px; }
        .small { font-size: .85rem; color: var(--muted); margin-top: 6px; }
        .t { color: var(--temp); } .h { color: var(--hum); }
        .badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: .8rem; font-weight: 600; }
        .on { background: color-mix(in srgb, var(--ok) 18%, transparent); color: var(--ok); }
        .off { background: color-mix(in srgb, var(--bad) 18%, transparent); color: var(--bad); }
        h2 { font-size: 1.05rem; margin: 26px 0 10px; }
        form.filter { display: flex; flex-wrap: wrap; gap: 10px; align-items: end; }
        form.filter label { display: flex; flex-direction: column; font-size: .8rem; color: var(--muted); gap: 4px; }
        input[type=date] { padding: 8px 10px; border: 1px solid var(--line); border-radius: 8px; background: var(--card); color: var(--text); }
        .btn { padding: 9px 16px; border-radius: 8px; border: 1px solid var(--line); background: var(--card); color: var(--text); text-decoration: none; cursor: pointer; font-size: .9rem; }
        .btn.primary { background: var(--accent); border-color: var(--accent); color: #fff; }
        .chartbox { position: relative; height: 320px; }
        .tablewrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: .9rem; }
        th, td { text-align: left; padding: 9px 10px; border-bottom: 1px solid var(--line); white-space: nowrap; }
        th { color: var(--muted); font-weight: 600; font-size: .8rem; text-transform: uppercase; }
        .pager { display: flex; gap: 10px; margin-top: 12px; }
        .statrow { display: flex; justify-content: space-between; padding: 4px 0; font-size: .9rem; }
        .statrow span:first-child { color: var(--muted); }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Monitoring Suhu & Kelembapan</h1>
    <p class="sub">ESP32 + DHT22 &rarr; HTTP POST &rarr; Laravel &rarr; MySQL</p>

    {{-- Kartu nilai terbaru --}}
    <div class="grid g3">
        <div class="card">
            <div class="label">Suhu</div>
            <div class="big t"><span id="valTemp">--</span><span style="font-size:1.2rem"> &deg;C</span></div>
        </div>
        <div class="card">
            <div class="label">Kelembapan</div>
            <div class="big h"><span id="valHum">--</span><span style="font-size:1.2rem"> %</span></div>
        </div>
        <div class="card">
            <div class="label">Status perangkat</div>
            <div style="margin-top:10px"><span id="badge" class="badge off">Menunggu data</span></div>
            <div class="small" id="lastTime">Belum ada data</div>
        </div>
    </div>

    {{-- Filter --}}
    <h2>Filter data</h2>
    <div class="card">
        <form class="filter" method="GET" action="{{ route('dashboard') }}">
            <label>Dari tanggal
                <input type="date" name="from" value="{{ request('from') }}">
            </label>
            <label>Sampai tanggal
                <input type="date" name="to" value="{{ request('to') }}">
            </label>
            <button class="btn primary" type="submit">Terapkan</button>
            <a class="btn" href="{{ route('dashboard') }}">Reset</a>
            <a class="btn" href="{{ route('dashboard.export', request()->only('from', 'to')) }}">Unduh CSV</a>
        </form>
    </div>

    {{-- Grafik --}}
    <h2>Grafik (maks. 300 data terakhir)</h2>
    <div class="card">
        <div class="chartbox"><canvas id="chart"></canvas></div>
    </div>

    {{-- Statistik --}}
    <h2>Statistik</h2>
    <div class="grid g3">
        <div class="card">
            <div class="label">Suhu (&deg;C)</div>
            <div class="statrow"><span>Rata-rata</span><span id="sAvgT">-</span></div>
            <div class="statrow"><span>Minimum</span><span id="sMinT">-</span></div>
            <div class="statrow"><span>Maksimum</span><span id="sMaxT">-</span></div>
        </div>
        <div class="card">
            <div class="label">Kelembapan (%)</div>
            <div class="statrow"><span>Rata-rata</span><span id="sAvgH">-</span></div>
            <div class="statrow"><span>Minimum</span><span id="sMinH">-</span></div>
            <div class="statrow"><span>Maksimum</span><span id="sMaxH">-</span></div>
        </div>
        <div class="card">
            <div class="label">Jaringan</div>
            <div class="statrow"><span>Total data</span><span id="sTotal">-</span></div>
            <div class="statrow"><span>Latency rata-rata</span><span id="sLat">-</span></div>
            <div class="statrow"><span>Latency maks.</span><span id="sLatMax">-</span></div>
            <div class="statrow"><span>Packet loss</span><span id="sLoss">-</span></div>
        </div>
    </div>

    {{-- Riwayat --}}
    <h2>Riwayat data</h2>
    <div class="card">
        <div class="tablewrap">
            <table>
                <thead>
                <tr>
                    <th>#</th><th>Waktu</th><th>Suhu (&deg;C)</th><th>Kelembapan (%)</th><th>Latency (ms)</th><th>Seq</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($readings as $r)
                    <tr>
                        <td>{{ $r->id }}</td>
                        <td>{{ $r->created_at->format('d M Y H:i:s') }}</td>
                        <td>{{ number_format($r->temperature, 1) }}</td>
                        <td>{{ number_format($r->humidity, 1) }}</td>
                        <td>{{ $r->latency_ms ?? '-' }}</td>
                        <td>{{ $r->seq ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada data.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pager">
            @if ($readings->previousPageUrl())
                <a class="btn" href="{{ $readings->previousPageUrl() }}">&laquo; Sebelumnya</a>
            @endif
            @if ($readings->nextPageUrl())
                <a class="btn" href="{{ $readings->nextPageUrl() }}">Berikutnya &raquo;</a>
            @endif
        </div>
    </div>
</div>

<script>
    const dataUrl = "{{ route('dashboard.data') }}";
    const filter  = @json(request()->only('from', 'to'));
    const query   = new URLSearchParams(filter).toString();
    const ONLINE_LIMIT = 540; // detik; lebih dari ini dianggap offline

    const $ = (id) => document.getElementById(id);
    const fmt = (v, d = 1) => (v === null || v === undefined) ? '-' : Number(v).toFixed(d);

    const cs = getComputedStyle(document.documentElement);
    const colTemp = cs.getPropertyValue('--temp').trim();
    const colHum  = cs.getPropertyValue('--hum').trim();
    const colText = cs.getPropertyValue('--muted').trim();

    const chart = new Chart($('chart'), {
        type: 'line',
        data: {
            labels: [],
            datasets: [
                { label: 'Suhu (°C)', data: [], borderColor: colTemp, backgroundColor: colTemp, yAxisID: 'y', pointRadius: 0, tension: 0.3 },
                { label: 'Kelembapan (%)', data: [], borderColor: colHum, backgroundColor: colHum, yAxisID: 'y1', pointRadius: 0, tension: 0.3 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { labels: { color: colText } } },
            scales: {
                x:  { ticks: { color: colText, maxTicksLimit: 8 } },
                y:  { position: 'left',  title: { display: true, text: '°C', color: colText }, ticks: { color: colText } },
                y1: { position: 'right', title: { display: true, text: '%',  color: colText }, ticks: { color: colText }, grid: { drawOnChartArea: false } }
            }
        }
    });

    async function muat() {
        try {
            const res = await fetch(dataUrl + '?' + query, { headers: { 'Accept': 'application/json' } });
            const d = await res.json();

            // Kartu terbaru
            if (d.latest) {
                $('valTemp').textContent = fmt(d.latest.temperature);
                $('valHum').textContent  = fmt(d.latest.humidity);
                $('lastTime').textContent = 'Data terakhir: ' + d.latest.time;
                const online = d.latest.age_seconds <= ONLINE_LIMIT;
                $('badge').className = 'badge ' + (online ? 'on' : 'off');
                $('badge').textContent = online ? 'Online' : 'Offline (' + d.latest.age_seconds + ' detik lalu)';
            }

            // Statistik
            const s = d.stats;
            $('sAvgT').textContent = fmt(s.avg_t, 2);
            $('sMinT').textContent = fmt(s.min_t, 1);
            $('sMaxT').textContent = fmt(s.max_t, 1);
            $('sAvgH').textContent = fmt(s.avg_h, 2);
            $('sMinH').textContent = fmt(s.min_h, 1);
            $('sMaxH').textContent = fmt(s.max_h, 1);
            $('sTotal').textContent  = s.total;
            $('sLat').textContent    = s.avg_lat === null ? '-' : fmt(s.avg_lat, 1) + ' ms';
            $('sLatMax').textContent = s.max_lat === null ? '-' : s.max_lat + ' ms';
            $('sLoss').textContent   = s.loss_pct === null ? '-' : s.loss_pct + ' % (' + s.received + '/' + s.expected + ')';

            // Grafik
            chart.data.labels = d.series.map(p => p.t);
            chart.data.datasets[0].data = d.series.map(p => p.temp);
            chart.data.datasets[1].data = d.series.map(p => p.hum);
            chart.update();
        } catch (e) {
            $('badge').className = 'badge off';
            $('badge').textContent = 'Gagal ambil data';
        }
    }

    muat();
    setInterval(muat, 5000); // refresh tiap 5 detik
</script>
</body>
</html>
