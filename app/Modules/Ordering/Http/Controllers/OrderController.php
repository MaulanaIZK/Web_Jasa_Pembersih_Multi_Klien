<?php

namespace App\Modules\Ordering\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ClientOrder;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    private const TAHAP = ['semua', 'perlu_dikonfirmasi', 'menunggu_bayar', 'dijadwalkan', 'selesai', 'dibatalkan'];

    public function clientIndex(Request $request): View
    {
        $client = $request->user()->client;
        abort_if($client === null, 403);

        $tab = in_array($request->query('tab'), self::TAHAP, true) ? $request->query('tab') : self::TAHAP[0];

        $daftar = $client->clientOrders()
            ->tahap($tab)
            ->with(['order.user', 'order.payment', 'items'])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $jumlah = collect(self::TAHAP)
            ->mapWithKeys(fn (string $tahap) => [$tahap => $client->clientOrders()->tahap($tahap)->count()]);

        return view('ordering::client.index', compact('client', 'daftar', 'tab', 'jumlah'));
    }

    public function clientShow(Request $request, ClientOrder $clientOrder): View
    {
        $this->pastikanMilikSendiri($request, $clientOrder);

        $clientOrder->load(['order.user.customerProfile', 'order.payment', 'items']);

        return view('ordering::client.show', compact('clientOrder'));
    }

    public function updateStatus(Request $request, ClientOrder $clientOrder): RedirectResponse
    {
        $this->pastikanMilikSendiri($request, $clientOrder);

        $data = $request->validate([
            'aksi' => ['required', 'in:terima,tolak,selesai'],
            'alasan' => ['required_if:aksi,tolak', 'nullable', 'string', 'max:500'],
            'dana_masuk' => ['required_if:aksi,tolak', 'nullable', 'boolean'],
        ], [
            'alasan.required_if' => 'Isi alasan penolakan.',
            'dana_masuk.required_if' => 'Pilih apakah dana sudah masuk ke rekening.',
        ]);

        // Transaksi + kunci baris supaya klik ganda tidak diproses dua kali
        DB::transaction(function () use ($request, $clientOrder, $data): void {
            $pesanan = ClientOrder::whereKey($clientOrder->id)->lockForUpdate()->firstOrFail();
            $pembayaran = Payment::where('order_id', $pesanan->order_id)->latest('id')->lockForUpdate()->first();

            match ($data['aksi']) {
                'terima' => $this->terima($request, $pesanan, $pembayaran),
                'tolak' => $this->tolak($request, $pesanan, $pembayaran, $data),
                'selesai' => $this->selesai($pesanan),
            };
        });

        $pesan = ['terima' => 'Pesanan diterima.', 'tolak' => 'Pesanan ditolak.', 'selesai' => 'Pesanan selesai.'];

        return back()->with('success', $pesan[$data['aksi']]);
    }

    private function terima(Request $request, ClientOrder $pesanan, ?Payment $pembayaran): void
    {
        $this->pastikanPerluDikonfirmasi($pesanan, $pembayaran);

        $this->catatPembayaran($request, $pembayaran, 'terverifikasi');
        $pesanan->update(['status' => ClientOrder::DIKONFIRMASI]);
        $pesanan->order->update(['status' => 'dikonfirmasi']);
    }

    private function tolak(Request $request, ClientOrder $pesanan, ?Payment $pembayaran, array $data): void
    {
        $this->pastikanPerluDikonfirmasi($pesanan, $pembayaran);

        // Dana masuk: tetap terverifikasi (dikembalikan manual). Tidak masuk: ditolak.
        $status = $data['dana_masuk'] ? 'terverifikasi' : 'ditolak';

        $this->catatPembayaran($request, $pembayaran, $status, $data['alasan']);
        $pesanan->update(['status' => ClientOrder::DIBATALKAN, 'notes' => $data['alasan']]);
        $pesanan->order->update(['status' => 'dibatalkan']);
    }

    private function selesai(ClientOrder $pesanan): void
    {
        if ($pesanan->status !== ClientOrder::DIKONFIRMASI) {
            throw ValidationException::withMessages(['aksi' => 'Hanya pesanan yang sudah diterima yang bisa diselesaikan.']);
        }

        $pesanan->update(['status' => ClientOrder::SELESAI]);
        $pesanan->order->update(['status' => 'selesai']);
    }

    private function catatPembayaran(Request $request, Payment $pembayaran, string $status, ?string $catatan = null): void
    {
        $pembayaran->update(['status' => $status]);
        $pembayaran->events()->create([
            'user_id' => $request->user()->id,
            'status' => $status,
            'note' => $catatan,
        ]);
    }

    private function pastikanPerluDikonfirmasi(ClientOrder $pesanan, ?Payment $pembayaran): void
    {
        if ($pesanan->status !== ClientOrder::MENUNGGU || $pembayaran?->status !== 'menunggu_verifikasi') {
            throw ValidationException::withMessages(['aksi' => 'Pesanan ini tidak sedang menunggu konfirmasi.']);
        }
    }

    // 404 supaya client lain tidak tahu pesanan itu ada
    private function pastikanMilikSendiri(Request $request, ClientOrder $clientOrder): void
    {
        abort_unless($clientOrder->client_id === $request->user()->client?->id, 404);
    }
}
