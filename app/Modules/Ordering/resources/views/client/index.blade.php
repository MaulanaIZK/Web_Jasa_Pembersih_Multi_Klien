@php
    $tabs = [
        'semua' => 'Semua',
        'perlu_dikonfirmasi' => 'Baru',
        'menunggu_bayar' => 'Menunggu Bayar',
        'dijadwalkan' => 'Dijadwalkan',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];
    $badge = [
        'perlu_dikonfirmasi' => ['baru', 'Baru'],
        'menunggu_bayar' => ['menunggu', 'Menunggu Bayar'],
        'dijadwalkan' => ['diproses', 'Dijadwalkan'],
        'selesai' => ['selesai', 'Selesai'],
        'dibatalkan' => ['batal', 'Dibatalkan'],
    ];
@endphp
<x-layouts.mitra title="Kelola Pesanan">
    <style>
        .mp-tabs{display:flex;gap:4px;margin-bottom:24px;padding:6px;border-radius:12px;background:#f1f0f6;overflow-x:auto}
        .mp-tab{flex:1;display:flex;align-items:center;justify-content:center;gap:6px;padding:10px 14px;border-radius:8px;color:#374151;font-size:14px;white-space:nowrap;text-decoration:none}
        .mp-tab:hover{background:#e6e3f1}
        .mp-tab.aktif{background:#4a00ff;color:#fff;font-weight:600}
        .mp-tab em{padding:1px 8px;border-radius:999px;background:#fff;color:#25005e;font-size:11px;font-style:normal;font-weight:700}
        .mp-badge.baru{background:#fff;border:1px solid #38a3ff;color:#0a6fc2}
        .mp-badge.batal{background:#fde0e0;color:#a12020}
        .mp-link-detail{color:#0a84ff;text-decoration:underline}
        .mp-page{display:flex;align-items:center;justify-content:center;gap:12px;margin-top:16px}
        .mp-btn.mati{opacity:.4;cursor:default}
    </style>

    <div class="mp-head">
        <div>
            <h1 class="mp-title">Kelola Pesanan</h1>
            <p class="mp-sub">Terima, tolak, dan pantau pesanan dari pelanggan.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="mp-alert sukses">{{ session('success') }}</div>
    @endif

    <div class="mp-tabs">
        @foreach ($tabs as $kunci => $nama)
            <a href="{{ route('client.orders.index', ['tab' => $kunci]) }}" class="mp-tab {{ $tab === $kunci ? 'aktif' : '' }}">
                {{ $nama }}
                @if ($kunci !== 'semua' && $jumlah[$kunci] > 0)
                    <em>{{ $jumlah[$kunci] }}</em>
                @endif
            </a>
        @endforeach
    </div>

    <table class="mp-table">
        <thead>
            <tr>
                <th>No. Pesanan</th>
                <th>Pelanggan</th>
                <th>Layanan</th>
                <th>Jadwal</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftar as $pesanan)
                @php [$kelas, $teks] = $badge[$pesanan->tahap()]; @endphp
                <tr>
                    <td>#{{ $pesanan->id }}</td>
                    <td>{{ $pesanan->order->user->name }}</td>
                    <td>{{ $pesanan->items->pluck('service_name_snapshot')->join(', ') }}</td>
                    <td>{{ $pesanan->order->scheduled_at->translatedFormat('d M Y, H:i') }}</td>
                    <td><span class="mp-badge {{ $kelas }}">{{ $teks }}</span></td>
                    <td><a class="mp-link-detail" href="{{ route('client.orders.show', $pesanan) }}">Detail</a></td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="mp-kosong">Belum ada pesanan di tab ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if ($daftar->lastPage() > 1)
        <div class="mp-page">
            @if ($daftar->onFirstPage())
                <span class="mp-btn kecil sekunder mati">&larr; Sebelumnya</span>
            @else
                <a href="{{ $daftar->previousPageUrl() }}" class="mp-btn kecil sekunder">&larr; Sebelumnya</a>
            @endif
            <span class="mp-muted">Halaman {{ $daftar->currentPage() }} dari {{ $daftar->lastPage() }}</span>
            @if ($daftar->hasMorePages())
                <a href="{{ $daftar->nextPageUrl() }}" class="mp-btn kecil sekunder">Berikutnya &rarr;</a>
            @else
                <span class="mp-btn kecil sekunder mati">Berikutnya &rarr;</span>
            @endif
        </div>
    @endif
</x-layouts.mitra>
