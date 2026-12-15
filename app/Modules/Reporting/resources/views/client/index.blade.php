@php
    $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
    $label = ['menunggu_konfirmasi' => 'Menunggu konfirmasi', 'dikonfirmasi' => 'Dikonfirmasi', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
    $kelasInput = 'rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-sky-400';
    $maks = max(1, (int) $harian->max('nilai'));
@endphp
<x-layouts.client title="Laporan Omset">
  <div class="space-y-6 max-w-5xl">
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Laporan Omset</h1>
        <p class="text-sm text-gray-500 mt-1">{{ $client->business_name }} · {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}</p>
      </div>
      <form method="GET" action="{{ route('client.reports.index') }}" class="flex flex-wrap items-end gap-2">
        <label class="text-xs text-gray-500">Dari<input type="date" name="from" value="{{ $from->toDateString() }}" class="{{ $kelasInput }} block"></label>
        <label class="text-xs text-gray-500">Sampai<input type="date" name="to" value="{{ $to->toDateString() }}" class="{{ $kelasInput }} block"></label>
        <button class="bg-sky-500 hover:bg-sky-600 text-white text-sm font-bold px-4 py-2 rounded-lg">Terapkan</button>
      </form>
    </div>

    @if ($errors->any())
      <div class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
      @foreach ($label as $kode => $nama)
        <div class="bg-white rounded-xl border shadow-sm p-5">
          <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $nama }}</p>
          <p class="mt-1 text-2xl font-bold {{ $kode === 'selesai' ? 'text-emerald-600' : 'text-gray-900' }}">{{ (int) ($byStatus[$kode]->total ?? 0) }}</p>
          <p class="text-xs text-gray-500">{{ $rp($byStatus[$kode]->nilai ?? 0) }}</p>
        </div>
      @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <div class="bg-white rounded-xl border shadow-sm p-5">
        <p class="font-semibold text-sm text-gray-700 mb-3">Omset pesanan selesai per hari</p>
        @forelse ($harian as $h)
          <div class="flex items-center gap-3 text-xs mb-1.5">
            <span class="w-14 text-gray-500">{{ \Carbon\Carbon::parse($h->tanggal)->format('d M') }}</span>
            <div class="flex-1 bg-gray-100 rounded h-3"><div class="bg-emerald-500 h-3 rounded" style="width: {{ round(($h->nilai / $maks) * 100) }}%"></div></div>
            <span class="w-24 text-right font-semibold">{{ $rp($h->nilai) }}</span>
          </div>
        @empty
          <p class="text-sm text-gray-500">Belum ada pesanan selesai pada periode ini.</p>
        @endforelse
      </div>
      <div class="bg-white rounded-xl border shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b font-semibold text-sm text-gray-700">Layanan terlaris (pesanan selesai)</div>
        <table class="min-w-full text-sm">
          <tbody class="divide-y divide-gray-100">
            @forelse ($layananTeratas as $l)
              <tr><td class="px-5 py-2.5">{{ $l->nama }}</td><td class="px-5 py-2.5 text-right">{{ (int) $l->jumlah }}×</td><td class="px-5 py-2.5 text-right text-gray-600">{{ $rp($l->nilai) }}</td></tr>
            @empty
              <tr><td class="px-5 py-8 text-center text-gray-500">Belum ada data.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      <form method="POST" action="{{ route('client.reports.export') }}">
        @csrf
        <input type="hidden" name="from" value="{{ $from->toDateString() }}">
        <input type="hidden" name="to" value="{{ $to->toDateString() }}">
        <button class="bg-slate-800 hover:bg-slate-900 text-white text-sm font-bold px-4 py-2 rounded-lg">Unduh CSV</button>
      </form>
      <a href="{{ route('client.reports.print', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" target="_blank"
         class="bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-sm font-bold px-4 py-2 rounded-lg">Cetak / Simpan PDF</a>
    </div>

    <p class="text-xs text-gray-500">Angka dikelompokkan menurut tanggal pesanan masuk. Nilai omset adalah subtotal pesanan, belum dikurangi komisi platform.</p>
  </div>
</x-layouts.client>