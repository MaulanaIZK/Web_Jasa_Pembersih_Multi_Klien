@php
    $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
@endphp
<x-layouts.admin title="Dasbor Admin Platform">
  <div class="space-y-8">
    <div>
      <h1 class="text-2xl font-bold text-gray-900">Selamat datang, Administrator CleanerShip 👋</h1>
      <p class="text-sm text-gray-500 mt-1">Ringkasan performa platform dan mitra, periode {{ $stats['period_label'] }}.</p>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6">
      <div class="bg-white rounded-xl shadow-sm border p-6">
        <p class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Total Mitra Klien</p>
        <p class="mt-2 text-xl xl:text-2xl font-bold whitespace-nowrap text-gray-900">{{ $stats['total_clients'] }} Mitra</p>
        <p class="mt-2 text-sm text-green-600">● {{ $stats['active_clients'] }} Aktif Beroperasi</p>
      </div>
      <div class="bg-white rounded-xl shadow-sm border p-6">
        <p class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Total Transaksi Platform</p>
        <p class="mt-2 text-xl xl:text-2xl font-bold whitespace-nowrap text-blue-600">{{ $rp($stats['total_revenue']) }}</p>
        <p class="mt-2 text-sm text-gray-500">Pesanan selesai bulan ini</p>
      </div>
      <div class="bg-white rounded-xl shadow-sm border p-6">
        <p class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Komisi Platform ({{ rtrim(rtrim(number_format($stats['commission_rate'] * 100, 1, ',', ''), '0'), ',') }}%)</p>
        <p class="mt-2 text-xl xl:text-2xl font-bold whitespace-nowrap text-emerald-600">{{ $rp($stats['platform_commission']) }}</p>
        <p class="mt-2 text-sm text-gray-500">Estimasi dari pesanan selesai</p>
      </div>
      <div class="bg-white rounded-xl shadow-sm border p-6">
        <p class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Menunggu Verifikasi</p>
        <p class="mt-2 text-xl xl:text-2xl font-bold whitespace-nowrap text-amber-500">{{ $stats['pending_clients'] }} Mitra</p>
        <a href="{{ route('admin.clients.index', ['status' => 'pending']) }}" class="mt-2 inline-block text-sm text-amber-600 hover:underline">Tinjau pendaftaran &rarr;</a>
      </div>
    </div>
  </div>
</x-layouts.admin>