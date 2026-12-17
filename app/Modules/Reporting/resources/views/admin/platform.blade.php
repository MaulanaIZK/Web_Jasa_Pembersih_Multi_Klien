@php
    $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
    $labelOrder = ['draft' => 'Draft', 'menunggu_pembayaran' => 'Menunggu pembayaran', 'dikonfirmasi' => 'Dikonfirmasi', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
    $labelBayar = ['menunggu_verifikasi' => 'Menunggu verifikasi', 'terverifikasi' => 'Terverifikasi', 'ditolak' => 'Ditolak', 'kedaluwarsa' => 'Kedaluwarsa'];
    $labelLedger = ['credit' => 'Kredit', 'debit' => 'Debit', 'hold' => 'Ditahan', 'release' => 'Dilepas', 'reversal' => 'Pembalik'];
    $maks = max(1, (int) $harian->max('total'));
    $kartu = [
        ['Pesanan dibuat', number_format($ringkas['pesanan_dibuat'], 0, ',', '.'), 'text-gray-900'],
        ['Pesanan selesai', number_format($ringkas['pesanan_selesai'], 0, ',', '.'), 'text-blue-600'],
        ['Nilai pesanan selesai', $rp($ringkas['nilai_pesanan_selesai']), 'text-emerald-600'],
        ['Pembayaran terverifikasi', $rp($ringkas['pembayaran_terverifikasi']), 'text-emerald-600'],
    ];
    $kelasInput = 'rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-sky-400';
@endphp
<x-layouts.admin title="Laporan Platform">
  <div class="space-y-8">
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Laporan Platform</h1>
        <p class="text-sm text-gray-500 mt-1">Periode {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}</p>
      </div>
      <form method="GET" action="{{ route('admin.reports.platform') }}" class="flex flex-wrap items-end gap-2">
        <label class="text-xs text-gray-500">Dari<input type="date" name="from" value="{{ $from->toDateString() }}" class="{{ $kelasInput }} block"></label>
        <label class="text-xs text-gray-500">Sampai<input type="date" name="to" value="{{ $to->toDateString() }}" class="{{ $kelasInput }} block"></label>
        <button class="bg-sky-500 hover:bg-sky-600 text-white text-sm font-bold px-4 py-2 rounded-lg">Terapkan</button>
      </form>
    </div>

        <div class="flex flex-wrap gap-2">
      <a href="{{ route('admin.reports.platform.csv', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"
         class="bg-slate-800 hover:bg-slate-900 text-white text-sm font-bold px-4 py-2 rounded-lg">Unduh CSV</a>
      <a href="{{ route('admin.reports.platform.print', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" target="_blank"
         class="bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-sm font-bold px-4 py-2 rounded-lg">Cetak / Simpan PDF</a>
    </div>

    @if ($errors->any())
      <div class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6">
      @foreach ($kartu as [$judul, $nilai, $warna])
        <div class="bg-white rounded-xl shadow-sm border p-6">
          <p class="text-xs font-semibold tracking-wide text-gray-500 uppercase">{{ $judul }}</p>
          <p class="mt-2 text-xl xl:text-2xl font-bold whitespace-nowrap {{ $warna }}">{{ $nilai }}</p>
        </div>
      @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <div class="bg-white rounded-xl border shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b font-semibold text-sm text-gray-700">Pesanan menurut status</div>
        <table class="min-w-full text-sm">
          <tbody class="divide-y divide-gray-100">
            @foreach ($labelOrder as $kode => $label)
              <tr><td class="px-5 py-2.5">{{ $label }}</td><td class="px-5 py-2.5 text-right">{{ (int) ($ordersByStatus[$kode]->total ?? 0) }}</td><td class="px-5 py-2.5 text-right text-gray-600">{{ $rp($ordersByStatus[$kode]->nilai ?? 0) }}</td></tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <div class="bg-white rounded-xl border shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b font-semibold text-sm text-gray-700">Pembayaran menurut status</div>
        <table class="min-w-full text-sm">
          <tbody class="divide-y divide-gray-100">
            @foreach ($labelBayar as $kode => $label)
              <tr><td class="px-5 py-2.5">{{ $label }}</td><td class="px-5 py-2.5 text-right">{{ (int) ($paymentsByStatus[$kode]->total ?? 0) }}</td><td class="px-5 py-2.5 text-right text-gray-600">{{ $rp($paymentsByStatus[$kode]->nilai ?? 0) }}</td></tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>

    <div class="bg-white rounded-xl border shadow-sm overflow-hidden">
      <div class="px-5 py-4 border-b font-semibold text-sm text-gray-700">Per mitra (berdasarkan tanggal pesanan masuk)</div>
      <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
          <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
            <tr><th class="px-5 py-3 text-left">Mitra</th><th class="px-5 py-3 text-right">Pesanan</th><th class="px-5 py-3 text-right">Selesai</th><th class="px-5 py-3 text-right">Nilai selesai</th></tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            @forelse ($perMitra as $m)
              <tr><td class="px-5 py-2.5 font-medium">{{ $m->business_name }}</td><td class="px-5 py-2.5 text-right">{{ (int) $m->total_pesanan }}</td><td class="px-5 py-2.5 text-right">{{ (int) $m->pesanan_selesai }}</td><td class="px-5 py-2.5 text-right">{{ $rp($m->nilai_selesai) }}</td></tr>
            @empty
              <tr><td colspan="4" class="px-5 py-8 text-center text-gray-500">Belum ada pesanan pada periode ini.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <div class="bg-white rounded-xl border shadow-sm p-5">
        <p class="font-semibold text-sm text-gray-700 mb-3">Pesanan dibuat per hari</p>
        @forelse ($harian as $h)
          <div class="flex items-center gap-3 text-xs mb-1.5">
            <span class="w-20 text-gray-500">{{ \Carbon\Carbon::parse($h->tanggal)->format('d M') }}</span>
            <div class="flex-1 bg-gray-100 rounded h-3"><div class="bg-sky-500 h-3 rounded" style="width: {{ round(($h->total / $maks) * 100) }}%"></div></div>
            <span class="w-8 text-right font-semibold">{{ (int) $h->total }}</span>
          </div>
        @empty
          <p class="text-sm text-gray-500">Tidak ada data.</p>
        @endforelse
      </div>
      <div class="bg-white rounded-xl border shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b font-semibold text-sm text-gray-700">Ringkasan ledger (append-only)</div>
        <table class="min-w-full text-sm">
          <tbody class="divide-y divide-gray-100">
            @foreach ($labelLedger as $kode => $label)
              <tr><td class="px-5 py-2.5">{{ $label }}</td><td class="px-5 py-2.5 text-right">{{ (int) ($ledgerByType[$kode]->total ?? 0) }} entri</td><td class="px-5 py-2.5 text-right text-gray-600">{{ $rp($ledgerByType[$kode]->nilai ?? 0) }}</td></tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>

    <div class="rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-600 px-4 py-3 space-y-1">
      <p class="font-semibold text-slate-700">Definisi</p>
      <p>Semua angka dikelompokkan menurut tanggal pencatatan (<code>created_at</code>), WIB, rentang tanggal akhir ikut dihitung. “Pesanan selesai” dan “Pembayaran terverifikasi” adalah metrik berbeda dan tidak boleh dijumlahkan. Ledger belum menjadi sumber komisi karena belum ada proses yang menulis entri komisi.</p>
    </div>
  </div>
</x-layouts.admin>