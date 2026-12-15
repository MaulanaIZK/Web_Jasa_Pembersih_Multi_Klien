@php
    $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
    $label = ['menunggu_konfirmasi' => 'Menunggu konfirmasi', 'dikonfirmasi' => 'Dikonfirmasi', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Laporan Omset {{ $client->business_name }} {{ $from->format('d-m-Y') }} s.d. {{ $to->format('d-m-Y') }}</title>
<style>
    body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #111; margin: 24px; }
    h1 { font-size: 18px; margin: 0; }
    h2 { font-size: 13px; margin: 18px 0 6px; border-bottom: 1px solid #999; padding-bottom: 3px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #ccc; padding: 4px 6px; text-align: left; }
    th { background: #f1f5f9; }
    .r { text-align: right; }
    .kop { border-bottom: 3px solid #1d4ed8; padding-bottom: 8px; margin-bottom: 12px; }
    .meta { color: #555; font-size: 11px; margin-top: 4px; }
    .note { color: #555; font-size: 10px; margin-top: 14px; }
    .no-print { margin-bottom: 16px; }
    .no-print button { padding: 6px 14px; font-weight: bold; cursor: pointer; }
    @@media print { .no-print { display: none; } body { margin: 0; } }
</style>
</head>
<body>
<div class="no-print">
  <button onclick="window.print()">Cetak / Simpan sebagai PDF</button>
  <span> Pada dialog cetak, pilih tujuan <b>Simpan sebagai PDF</b>.</span>
</div>

<div class="kop">
  <h1>{{ $client->business_name }} — Laporan Omset</h1>
  <div class="meta">Mitra CleanerShip · Periode {{ $from->format('d M Y') }} s.d. {{ $to->format('d M Y') }} · Dicetak {{ $dicetakPada->format('d M Y H:i') }} oleh {{ $dicetakOleh }}</div>
</div>

<h2>Pesanan menurut status</h2>
<table>
  <tr><th>Status</th><th class="r">Jumlah</th><th class="r">Nilai</th></tr>
  @foreach ($label as $kode => $nama)
    <tr><td>{{ $nama }}</td><td class="r">{{ (int) ($byStatus[$kode]->total ?? 0) }}</td><td class="r">{{ $rp($byStatus[$kode]->nilai ?? 0) }}</td></tr>
  @endforeach
</table>

<h2>Omset pesanan selesai per hari</h2>
<table>
  <tr><th>Tanggal</th><th class="r">Pesanan</th><th class="r">Omset</th></tr>
  @forelse ($harian as $h)
    <tr><td>{{ \Carbon\Carbon::parse($h->tanggal)->format('d M Y') }}</td><td class="r">{{ (int) $h->total }}</td><td class="r">{{ $rp($h->nilai) }}</td></tr>
  @empty
    <tr><td colspan="3">Belum ada pesanan selesai pada periode ini.</td></tr>
  @endforelse
</table>

<h2>Layanan terlaris (pesanan selesai)</h2>
<table>
  <tr><th>Layanan</th><th class="r">Jumlah</th><th class="r">Nilai</th></tr>
  @forelse ($layananTeratas as $l)
    <tr><td>{{ $l->nama }}</td><td class="r">{{ (int) $l->jumlah }}</td><td class="r">{{ $rp($l->nilai) }}</td></tr>
  @empty
    <tr><td colspan="3">Belum ada data.</td></tr>
  @endforelse
</table>

<p class="note">Angka dikelompokkan menurut tanggal pesanan masuk. Nilai omset adalah subtotal pesanan, belum dikurangi komisi platform.</p>

<script>window.addEventListener('load', function () { window.print(); });</script>
</body>
</html>