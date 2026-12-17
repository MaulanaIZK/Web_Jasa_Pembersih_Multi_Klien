<?php

namespace App\Modules\Reporting\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientOrder;
use App\Models\LedgerEntry;
use App\Models\Order;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const LABEL_PESANAN = [
        'draft' => 'Draft', 'menunggu_pembayaran' => 'Menunggu pembayaran', 'dikonfirmasi' => 'Dikonfirmasi',
        'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan',
    ];

    private const LABEL_BAYAR = [
        'menunggu_verifikasi' => 'Menunggu verifikasi', 'terverifikasi' => 'Terverifikasi',
        'ditolak' => 'Ditolak', 'kedaluwarsa' => 'Kedaluwarsa',
    ];

    private const LABEL_LEDGER = [
        'credit' => 'Kredit', 'debit' => 'Debit', 'hold' => 'Ditahan', 'release' => 'Dilepas', 'reversal' => 'Pembalik',
    ];

    // ---------------------------------------------------------------
    // ADMIN: laporan platform (tampilan, CSV, cetak/PDF)
    // ---------------------------------------------------------------

    public function adminOverview(Request $request): View
    {
        return view('reporting::admin.platform', $this->platformData($request));
    }

    public function adminCsv(Request $request): StreamedResponse
    {
        $d = $this->platformData($request);
        $filename = 'laporan-platform-'.$d['from']->format('Ymd').'-'.$d['to']->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($d): void {
            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }

            $tulis = function (array $baris) use ($out): void {
                fputcsv($out, $baris, ',', '"', '');
            };
            $kosong = function () use ($out): void {
                fwrite($out, "\n");
            };

            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8

            $tulis(['Laporan Platform CleanerShip']);
            $tulis(['Periode', $d['from']->format('Y-m-d').' s.d. '.$d['to']->format('Y-m-d')]);
            $kosong();

            $tulis(['RINGKASAN']);
            $tulis(['Pesanan dibuat', $d['ringkas']['pesanan_dibuat']]);
            $tulis(['Pesanan selesai', $d['ringkas']['pesanan_selesai']]);
            $tulis(['Nilai pesanan selesai (Rp)', $d['ringkas']['nilai_pesanan_selesai']]);
            $tulis(['Pembayaran terverifikasi (Rp)', $d['ringkas']['pembayaran_terverifikasi']]);
            $tulis(['Pembayaran menunggu verifikasi (jumlah)', $d['ringkas']['pembayaran_menunggu']]);
            $tulis(['Mitra aktif', $d['ringkas']['mitra_aktif']]);
            $kosong();

            $tulis(['PESANAN MENURUT STATUS']);
            $tulis(['Status', 'Jumlah', 'Nilai (Rp)']);
            foreach (self::LABEL_PESANAN as $kode => $label) {
                $tulis([$label, (int) ($d['ordersByStatus'][$kode]->total ?? 0), (int) ($d['ordersByStatus'][$kode]->nilai ?? 0)]);
            }
            $kosong();

            $tulis(['PEMBAYARAN MENURUT STATUS']);
            $tulis(['Status', 'Jumlah', 'Nilai (Rp)']);
            foreach (self::LABEL_BAYAR as $kode => $label) {
                $tulis([$label, (int) ($d['paymentsByStatus'][$kode]->total ?? 0), (int) ($d['paymentsByStatus'][$kode]->nilai ?? 0)]);
            }
            $kosong();

            $tulis(['RINGKASAN LEDGER']);
            $tulis(['Tipe', 'Jumlah entri', 'Nilai (Rp)']);
            foreach (self::LABEL_LEDGER as $kode => $label) {
                $tulis([$label, (int) ($d['ledgerByType'][$kode]->total ?? 0), (int) ($d['ledgerByType'][$kode]->nilai ?? 0)]);
            }
            $kosong();

            $tulis(['PER MITRA (berdasarkan tanggal pesanan masuk)']);
            $tulis(['Mitra', 'Pesanan', 'Selesai', 'Nilai selesai (Rp)']);
            foreach ($d['perMitra'] as $m) {
                $tulis([$this->safeCsv((string) $m->business_name), (int) $m->total_pesanan, (int) $m->pesanan_selesai, (int) $m->nilai_selesai]);
            }
            $kosong();

            $tulis(['PESANAN DIBUAT PER HARI']);
            $tulis(['Tanggal', 'Jumlah']);
            foreach ($d['harian'] as $h) {
                $tulis([$h->tanggal, (int) $h->total]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function adminPrint(Request $request): View
    {
        return view('reporting::admin.print', $this->platformData($request) + [
            'dicetakOleh' => $request->user()->name,
            'dicetakPada' => CarbonImmutable::now(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function platformData(Request $request): array
    {
        [$from, $until, $to] = $this->range($request);

        // Basis tanggal created_at, rentang setengah terbuka [from, until).
        $inRange = fn ($q) => $q->where('created_at', '>=', $from)->where('created_at', '<', $until);

        $ordersByStatus = $inRange(Order::query())
            ->selectRaw('status, count(*) as total, sum(total_amount) as nilai')
            ->groupBy('status')->get()->keyBy('status');

        $paymentsByStatus = $inRange(Payment::query())
            ->selectRaw('status, count(*) as total, sum(amount) as nilai')
            ->groupBy('status')->get()->keyBy('status');

        $ledgerByType = $inRange(LedgerEntry::query())
            ->selectRaw('type, count(*) as total, sum(amount) as nilai')
            ->groupBy('type')->get()->keyBy('type');

        $perMitra = ClientOrder::query()
            ->join('clients', 'clients.id', '=', 'client_orders.client_id')
            ->where('client_orders.created_at', '>=', $from)
            ->where('client_orders.created_at', '<', $until)
            ->selectRaw(
                'clients.id, clients.business_name, count(*) as total_pesanan, '
                .'sum(case when client_orders.status = ? then 1 else 0 end) as pesanan_selesai, '
                .'sum(case when client_orders.status = ? then client_orders.subtotal else 0 end) as nilai_selesai',
                ['selesai', 'selesai']
            )
            ->groupBy('clients.id', 'clients.business_name')
            ->orderByDesc('nilai_selesai')
            ->get();

        $harian = $inRange(Order::query())
            ->selectRaw('DATE(created_at) as tanggal, count(*) as total')
            ->groupBy('tanggal')->orderBy('tanggal')->get();

        $ringkas = [
            'pesanan_dibuat' => (int) $ordersByStatus->sum('total'),
            'pesanan_selesai' => (int) ($ordersByStatus['selesai']->total ?? 0),
            'nilai_pesanan_selesai' => (int) ($ordersByStatus['selesai']->nilai ?? 0),
            'pembayaran_terverifikasi' => (int) ($paymentsByStatus['terverifikasi']->nilai ?? 0),
            'pembayaran_menunggu' => (int) ($paymentsByStatus['menunggu_verifikasi']->total ?? 0),
            'mitra_aktif' => Client::query()->whereIn('status', ['active', 'aktif', 'verified'])->count(),
        ];

        return [
            'from' => $from,
            'to' => $to,
            'ringkas' => $ringkas,
            'ordersByStatus' => $ordersByStatus,
            'paymentsByStatus' => $paymentsByStatus,
            'ledgerByType' => $ledgerByType,
            'perMitra' => $perMitra,
            'harian' => $harian,
        ];
    }

    // ---------------------------------------------------------------
    // MITRA: laporan omset sendiri (tampilan, CSV, cetak/PDF)
    // ---------------------------------------------------------------

    public function index(Request $request): View
    {
        return view('reporting::client.index', $this->clientData($request));
    }

    public function print(Request $request): View
    {
        return view('reporting::client.print', $this->clientData($request) + [
            'dicetakOleh' => $request->user()->name,
            'dicetakPada' => CarbonImmutable::now(),
        ]);
    }

    /**
     * Ekspor CSV pesanan milik mitra yang login. client_id dari akun, bukan dari input.
     */
    public function export(Request $request): StreamedResponse
    {
        $client = $this->currentClient($request);
        [$from, $until, $to] = $this->range($request);

        $filename = 'laporan-'.$client->slug.'-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($client, $from, $until): void {
            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['tanggal', 'client_order_id', 'order_id', 'status', 'subtotal'], ',', '"', '');

            ClientOrder::query()
                ->where('client_id', $client->id)
                ->where('created_at', '>=', $from)
                ->where('created_at', '<', $until)
                ->lazyById(500)
                ->each(function ($row) use ($out): void {
                    fputcsv($out, [
                        $row->created_at?->format('Y-m-d H:i'),
                        $row->id,
                        $row->order_id,
                        $this->safeCsv((string) $row->status),
                        (int) $row->subtotal,
                    ], ',', '"', '');
                });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array<string, mixed>
     */
    private function clientData(Request $request): array
    {
        $client = $this->currentClient($request);
        [$from, $until, $to] = $this->range($request);

        $base = fn () => ClientOrder::query()
            ->where('client_id', $client->id)
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $until);

        $byStatus = $base()
            ->selectRaw('status, count(*) as total, sum(subtotal) as nilai')
            ->groupBy('status')->get()->keyBy('status');

        $harian = $base()->where('status', 'selesai')
            ->selectRaw('DATE(created_at) as tanggal, count(*) as total, sum(subtotal) as nilai')
            ->groupBy('tanggal')->orderBy('tanggal')->get();

        $layananTeratas = DB::table('order_items')
            ->join('client_orders', 'client_orders.id', '=', 'order_items.client_order_id')
            ->where('client_orders.client_id', $client->id)
            ->where('client_orders.status', 'selesai')
            ->where('client_orders.created_at', '>=', $from)
            ->where('client_orders.created_at', '<', $until)
            ->selectRaw('order_items.service_name_snapshot as nama, sum(order_items.quantity) as jumlah, sum(order_items.subtotal) as nilai')
            ->groupBy('order_items.service_name_snapshot')
            ->orderByDesc('nilai')
            ->limit(5)
            ->get();

        return [
            'client' => $client,
            'from' => $from,
            'to' => $to,
            'byStatus' => $byStatus,
            'harian' => $harian,
            'layananTeratas' => $layananTeratas,
        ];
    }

    // ---------------------------------------------------------------

    private function currentClient(Request $request): Client
    {
        $client = $request->user()?->client;
        abort_if($client === null, 403, 'Akun ini bukan akun mitra.');

        return $client;
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: CarbonImmutable} [from, until (eksklusif), to (tampilan)]
     */
    private function range(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = isset($data['from'])
            ? CarbonImmutable::parse($data['from'])->startOfDay()
            : CarbonImmutable::now()->startOfMonth();

        $to = isset($data['to'])
            ? CarbonImmutable::parse($data['to'])->startOfDay()
            : CarbonImmutable::now()->startOfDay();

        return [$from, $to->addDay(), $to];
    }

    /**
     * Netralkan nilai yang bisa dibaca sebagai rumus oleh aplikasi lembar sebar.
     */
    private function safeCsv(string $value): string
    {
        return in_array($value[0] ?? '', ['=', '+', '-', '@'], true) ? "'".$value : $value;
    }
}