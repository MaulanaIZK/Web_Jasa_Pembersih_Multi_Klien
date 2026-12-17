@php
    $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
    $labelOrder = ['draft' => 'Draft', 'menunggu_pembayaran' => 'Menunggu pembayaran', 'dikonfirmasi' => 'Dikonfirmasi', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
    $labelBayar = ['menunggu_verifikasi' => 'Menunggu verifikasi', 'terverifikasi' => 'Terverifikasi', 'ditolak' => 'Ditolak', 'kedaluwarsa' => 'Kedaluwarsa'];
    $labelLedger = ['credit' => 'Kredit', 'debit' => 'Debit', 'hold' => 'Ditahan', 'release' => 'Dilepas', 'reversal' => 'Pembalik'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Laporan Platform {{ $from->format('d-m-Y') }} s.d. {{ $to->format('d-m-Y') }}</title>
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
  <h1>CleanerShip — Laporan Platform</h1>
  <div class="meta">Periode {{ $from->format('d M Y') }} s.d. {{ $to->format('d M Y') }} · Dicetak {{ $dicetakPada->format('d M Y H:i') }} oleh {{ $dicetakOleh }}</div>
</div>

<h2>Ringkasan</h2>
<table>
  <tr><td>Pesanan dibuat</td><td class="r">{{ number_format($ringkas['pesanan_dibuat'], 0, ',', '.') }}</td></tr>
  <tr><td>Pesanan selesai</td><td class="r">{{ number_format($ringkas['pesanan_selesai'], 0, ',', '.') }}</td></tr>
  <tr><td>Nilai pesanan selesai</td><td class="r">{{ $rp($ringkas['nilai_pesanan_selesai']) }}</td></tr>
  <tr><td>Pembayaran terverifikasi</td><td class="r">{{ $rp($ringkas['pembayaran_terverifikasi']) }}</td></tr>
  <tr><td>Pembayaran menunggu verifikasi</td><td class="r">{{ $ringkas['pembayaran_menunggu'] }}</td></tr>
  <tr><td>Mitra aktif</td><td class="r">{{ $ringkas['mitra_aktif'] }}</td></tr>
</table>

<h2>Pesanan menurut status</h2>
<table>
  <tr><th>Status</th><th class="r">Jumlah</th><th class="r">Nilai</th></tr>
  @foreach ($labelOrder as $kode => $label)
    <tr><td>{{ $label }}</td><td class="r">{{ (int) ($ordersByStatus[$kode]->total ?? 0) }}</td><td class="r">{{ $rp($ordersByStatus[$kode]->nilai ?? 0) }}</td></tr>
  @endforeach
</table>

<h2>Pembayaran menurut status</h2>
<table>
  <tr><th>Status</th><th class="r">Jumlah</th><th class="r">Nilai</th></tr>
  @foreach ($labelBayar as $kode => $label)
    <tr><td>{{ $label }}</td><td class="r">{{ (int) ($paymentsByStatus[$kode]->total ?? 0) }}</td><td class="r">{{ $rp($paymentsByStatus[$kode]->nilai ?? 0) }}</td></tr>
  @endforeach
</table>

<h2>Per mitra</h2>
<table>
  <tr><th>Mitra</th><th class="r">Pesanan</th><th class="r">Selesai</th><th class="r">Nilai selesai</th></tr>
  @forelse ($perMitra as $m)
    <tr><td>{{ $m->business_name }}</td><td class="r">{{ (int) $m->total_pesanan }}</td><td class="r">{{ (int) $m->pesanan_selesai }}</td><td class="r">{{ $rp($m->nilai_selesai) }}</td></tr>
  @empty
    <tr><td colspan="4">Tidak ada data pada periode ini.</td></tr>
  @endforelse
</table>

<h2>Ringkasan ledger</h2>
<table>
  <tr><th>Tipe</th><th class="r">Entri</th><th class="r">Nilai</th></tr>
  @foreach ($labelLedger as $kode => $label)
    <tr><td>{{ $label }}</td><td class="r">{{ (int) ($ledgerByType[$kode]->total ?? 0) }}</td><td class="r">{{ $rp($ledgerByType[$kode]->nilai ?? 0) }}</td></tr>
  @endforeach
</table>

<p class="note">Angka dikelompokkan menurut tanggal pencatatan (created_at). Pesanan selesai dan pembayaran terverifikasi adalah metrik berbeda dan tidak boleh dijumlahkan.</p>

<script>window.addEventListener('load', function () { window.print(); });</script>
</body>
</html>