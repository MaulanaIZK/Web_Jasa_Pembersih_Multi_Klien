@php
    $order = $clientOrder->order;
    $bayar = $order->payment;
    $tahap = $clientOrder->tahap();
    $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
    $badge = [
        'perlu_dikonfirmasi' => ['baru', 'Baru'],
        'menunggu_bayar' => ['menunggu', 'Menunggu Bayar'],
        'dijadwalkan' => ['diproses', 'Dijadwalkan'],
        'selesai' => ['selesai', 'Selesai'],
        'dibatalkan' => ['batal', 'Dibatalkan'],
    ];
    [$kelas, $teks] = $badge[$tahap];
    $statusBayar = ['menunggu_verifikasi' => 'Menunggu verifikasi', 'terverifikasi' => 'Terverifikasi', 'ditolak' => 'Ditolak', 'kedaluwarsa' => 'Kedaluwarsa'];
@endphp
<x-layouts.mitra :title="'Pesanan #'.$clientOrder->id">
    <style>
        .mp-badge.baru{background:#fff;border:1px solid #38a3ff;color:#0a6fc2}
        .mp-badge.batal{background:#fde0e0;color:#a12020}
        .mp-back{display:inline-block;margin-bottom:12px;color:#25005e;font-size:14px;text-decoration:none}
        .mp-det{display:grid;grid-template-columns:3fr 2fr;gap:24px;align-items:start}
        .mp-box{padding:24px;border-radius:12px;background:#fff;box-shadow:0 2px 10px rgba(0,0,0,.12);margin-bottom:24px}
        .mp-box h2{margin-bottom:14px;font-size:16px;font-weight:700}
        .mp-info{display:grid;grid-template-columns:130px 1fr;gap:10px 12px;font-size:14px}
        .mp-info dt{color:#6b7280}
        .mp-bukti{display:block;max-width:100%;max-height:320px;margin-top:12px;border:1px solid #e5e7eb;border-radius:8px}
        .mp-aksi-kolom{display:flex;flex-direction:column;gap:10px}
        .mp-aksi-kolom form{margin:0}
        .mp-aksi-kolom .mp-btn{width:100%;text-align:center}
        .mp-tolak summary{list-style:none;cursor:pointer}
        .mp-tolak summary::-webkit-details-marker{display:none}
        .mp-tolak form{margin-top:12px;padding:14px;border:1px solid #f0b4b4;border-radius:8px}
        .mp-radio{display:block;margin-bottom:8px;font-size:13px}
        .mp-note{font-size:13px;color:#6b7280}
        @@media(max-width:900px){.mp-det{grid-template-columns:1fr}}
    </style>

    <a href="{{ route('client.orders.index') }}" class="mp-back">&larr; Kembali ke daftar pesanan</a>

    <div class="mp-head">
        <div>
            <h1 class="mp-title">Pesanan #{{ $clientOrder->id }}</h1>
            <p class="mp-sub">Dibuat {{ $clientOrder->created_at->translatedFormat('d M Y, H:i') }}</p>
        </div>
        <span class="mp-badge {{ $kelas }}">{{ $teks }}</span>
    </div>

    @if (session('success'))
        <div class="mp-alert sukses">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="mp-alert galat">{{ $errors->first() }}</div>
    @endif

    <div class="mp-det">
        <div>
            <div class="mp-box">
                <h2>Pelanggan dan Lokasi</h2>
                <dl class="mp-info">
                    <dt>Nama</dt><dd>{{ $order->user->name }}</dd>
                    <dt>Nomor HP</dt><dd>{{ $order->user->customerProfile?->phone_number ?? '-' }}</dd>
                    <dt>Jadwal</dt><dd>{{ $order->scheduled_at->translatedFormat('l, d M Y, H:i') }}</dd>
                    <dt>Alamat</dt><dd>{{ $order->location_address }}</dd>
                    <dt>Deskripsi</dt><dd>{{ $order->location_description ?: '-' }}</dd>
                </dl>
                @if ($order->location_photo_url)
                    <img class="mp-bukti" src="{{ asset('storage/'.$order->location_photo_url) }}" alt="Foto lokasi">
                @endif
            </div>

            <div class="mp-box">
                <h2>Layanan</h2>
                <table class="mp-table">
                    <thead><tr><th>Layanan</th><th>Jumlah</th><th class="kanan">Subtotal</th></tr></thead>
                    <tbody>
                        @foreach ($clientOrder->items as $item)
                            <tr>
                                <td>{{ $item->service_name_snapshot }}<div class="mp-muted">{{ $rp($item->base_price_snapshot) }}</div></td>
                                <td>{{ $item->quantity }}</td>
                                <td class="kanan">{{ $rp($item->subtotal) }}</td>
                            </tr>
                        @endforeach
                        <tr><td colspan="2"><strong>Total tagihan</strong></td><td class="kanan"><strong>{{ $rp($order->total_amount) }}</strong></td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            <div class="mp-box">
                <h2>Pembayaran</h2>
                @if ($bayar)
                    <dl class="mp-info">
                        <dt>Status</dt><dd>{{ $statusBayar[$bayar->status] }}</dd>
                        <dt>Nominal</dt><dd>{{ $rp($bayar->amount) }}</dd>
                        <dt>Referensi</dt><dd>{{ $bayar->payment_reference }}</dd>
                        <dt>Dari bank</dt><dd>{{ $bayar->bank_origin ?: '-' }}</dd>
                        <dt>Ke rekening</dt><dd>{{ $bayar->bank_destination }}</dd>
                    </dl>
                    @if ($bayar->proofLink())
                        <a href="{{ $bayar->proofLink() }}" target="_blank"><img class="mp-bukti" src="{{ $bayar->proofLink() }}" alt="Bukti transfer"></a>
                    @else
                        <p class="mp-note" style="margin-top:12px">Pelanggan belum mengunggah bukti transfer.</p>
                    @endif
                @else
                    <p class="mp-note">Pelanggan belum melakukan pembayaran.</p>
                @endif
            </div>

            <div class="mp-box">
                <h2>Tindakan</h2>
                @if ($tahap === 'perlu_dikonfirmasi')
                    <p class="mp-note" style="margin-bottom:12px">Cocokkan nominal di mutasi rekening Anda sebelum menerima.</p>
                    <div class="mp-aksi-kolom">
                        <form method="POST" action="{{ route('client.orders.update-status', $clientOrder) }}"
                              onsubmit="return confirm('Terima pesanan ini? Pembayaran akan ditandai terverifikasi.')">
                            @csrf @method('PATCH')
                            <input type="hidden" name="aksi" value="terima">
                            <button class="mp-btn">Terima Pesanan</button>
                        </form>

                        <details class="mp-tolak" {{ $errors->has('alasan') || $errors->has('dana_masuk') ? 'open' : '' }}>
                            <summary class="mp-btn bahaya" style="text-align:center">Tolak Pesanan</summary>
                            <form method="POST" action="{{ route('client.orders.update-status', $clientOrder) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="aksi" value="tolak">
                                <label class="mp-radio"><input type="radio" name="dana_masuk" value="1" @checked(old('dana_masuk') === '1')> Dana sudah masuk (dikembalikan manual)</label>
                                <label class="mp-radio"><input type="radio" name="dana_masuk" value="0" @checked(old('dana_masuk') === '0')> Dana belum masuk / bukti tidak valid</label>
                                @error('dana_masuk') <p class="mp-error">{{ $message }}</p> @enderror
                                <div class="mp-field" style="margin-top:12px">
                                    <label for="alasan">Alasan penolakan</label>
                                    <textarea id="alasan" name="alasan" rows="3" class="mp-input">{{ old('alasan') }}</textarea>
                                    @error('alasan') <p class="mp-error">{{ $message }}</p> @enderror
                                </div>
                                <button class="mp-btn bahaya" onclick="return confirm('Tolak pesanan ini?')">Kirim Penolakan</button>
                            </form>
                        </details>
                    </div>
                @elseif ($tahap === 'menunggu_bayar')
                    <p class="mp-note">Menunggu pelanggan melakukan transfer. Belum ada yang perlu Anda lakukan.</p>
                @elseif ($tahap === 'dijadwalkan')
                    <form method="POST" action="{{ route('client.orders.update-status', $clientOrder) }}"
                          onsubmit="return confirm('Tandai pesanan ini selesai?')">
                        @csrf @method('PATCH')
                        <input type="hidden" name="aksi" value="selesai">
                        <button class="mp-btn" style="width:100%">Tandai Selesai</button>
                    </form>
                @elseif ($tahap === 'dibatalkan')
                    <p class="mp-note">Alasan: {{ $clientOrder->notes ?: '-' }}</p>
                @else
                    <p class="mp-note">Pesanan ini sudah selesai.</p>
                @endif
            </div>
        </div>
    </div>
</x-layouts.mitra>
