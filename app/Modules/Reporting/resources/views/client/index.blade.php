@php
    $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
    $label = ['menunggu_konfirmasi' => 'Menunggu konfirmasi', 'dikonfirmasi' => 'Dikonfirmasi', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
    $maks = max(1, (int) $harian->max('nilai'));
@endphp
<x-layouts.mitra title="Laporan Omset">
    <style>
        .mp-lap-filter{display:flex;flex-wrap:wrap;align-items:flex-end;gap:10px}
        .mp-lap-filter label{font-size:12px;color:#6b7280}
        .mp-lap-filter .mp-input{display:block;width:auto;padding:7px 10px}
        .mp-stat-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:24px}
        .mp-stat{padding:20px;border-radius:12px;background:#fff;box-shadow:0 2px 10px rgba(0,0,0,.12)}
        .mp-stat small{display:block;font-size:12px;font-weight:600;letter-spacing:.04em;text-transform:uppercase;color:#6b7280}
        .mp-stat strong{display:block;margin-top:4px;font-size:28px}
        .mp-stat strong.hijau{color:#1a7a3e}
        .mp-stat span{font-size:12px;color:#6b7280}
        .mp-panel-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:24px;margin-bottom:24px}
        .mp-panel{border-radius:12px;background:#fff;box-shadow:0 2px 10px rgba(0,0,0,.12);overflow:hidden}
        .mp-panel h2{margin:0;padding:16px 20px;font-size:14px;font-weight:600;color:#374151}
        .mp-panel .isi{padding:0 20px 20px}
        .mp-panel h2.garis{border-bottom:1px solid #e5e7eb}
        .mp-bar-baris{display:flex;align-items:center;gap:12px;margin-bottom:8px;font-size:12px}
        .mp-bar-baris .tgl{width:56px;color:#6b7280}
        .mp-bar-baris .jalur{flex:1;height:12px;border-radius:6px;background:#ece9f5}
        .mp-bar-baris .isi-bar{height:12px;border-radius:6px;background:#25005e}
        .mp-bar-baris .nilai{width:96px;text-align:right;font-weight:600}
        .mp-lap-tabel{width:100%;border-collapse:collapse;font-size:14px}
        .mp-lap-tabel td{padding:10px 20px;border-bottom:1px solid #f1f1f5}
        .mp-lap-tabel td.kanan{text-align:right}
    </style>

    <div class="mp-head">
        <div>
            <h1 class="mp-title">Laporan Omset</h1>
            <p class="mp-sub">{{ $client->business_name }} · {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}</p>
        </div>
        <form method="GET" action="{{ route('client.reports.index') }}" class="mp-lap-filter">
            <label>Dari<input type="date" name="from" value="{{ $from->toDateString() }}" class="mp-input"></label>
            <label>Sampai<input type="date" name="to" value="{{ $to->toDateString() }}" class="mp-input"></label>
            <button class="mp-btn">Terapkan</button>
        </form>
    </div>

    @if ($errors->any())
        <div class="mp-alert galat">{{ $errors->first() }}</div>
    @endif

    <div class="mp-stat-grid">
        @foreach ($label as $kode => $nama)
            <div class="mp-stat">
                <small>{{ $nama }}</small>
                <strong class="{{ $kode === 'selesai' ? 'hijau' : '' }}">{{ (int) ($byStatus[$kode]->total ?? 0) }}</strong>
                <span>{{ $rp($byStatus[$kode]->nilai ?? 0) }}</span>
            </div>
        @endforeach
    </div>

    <div class="mp-panel-grid">
        <div class="mp-panel">
            <h2>Omset pesanan selesai per hari</h2>
            <div class="isi">
                @forelse ($harian as $h)
                    <div class="mp-bar-baris">
                        <span class="tgl">{{ \Carbon\Carbon::parse($h->tanggal)->format('d M') }}</span>
                        <div class="jalur"><div class="isi-bar" style="width: {{ round(($h->nilai / $maks) * 100) }}%"></div></div>
                        <span class="nilai">{{ $rp($h->nilai) }}</span>
                    </div>
                @empty
                    <p class="mp-muted" style="font-size:14px">Belum ada pesanan selesai pada periode ini.</p>
                @endforelse
            </div>
        </div>

        <div class="mp-panel">
            <h2 class="garis">Layanan terlaris (pesanan selesai)</h2>
            <table class="mp-lap-tabel">
                <tbody>
                    @forelse ($layananTeratas as $l)
                        <tr>
                            <td>{{ $l->nama }}</td>
                            <td class="kanan">{{ (int) $l->jumlah }}×</td>
                            <td class="kanan">{{ $rp($l->nilai) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="mp-kosong">Belum ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <form method="POST" action="{{ route('client.reports.export') }}">
        @csrf
        <input type="hidden" name="from" value="{{ $from->toDateString() }}">
        <input type="hidden" name="to" value="{{ $to->toDateString() }}">
        <button class="mp-btn">Unduh CSV</button>
    </form>

    <p class="mp-muted" style="margin-top:16px">Angka dikelompokkan menurut tanggal pesanan masuk. Nilai omset adalah subtotal pesanan, belum dikurangi komisi platform.</p>
</x-layouts.mitra>