<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientOrder;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    /**
     * Tarif komisi platform. Sementara tetap 10% sampai skema komisi (commission_schemes)
     * dan penulisan ledger selesai dibuat; setelah itu ambil dari ledger.
     */
    private const COMMISSION_RATE = 0.10;

    public function index(): View
    {
        $from = CarbonImmutable::now()->startOfMonth();
        $until = $from->addMonth();

        // Nilai pesanan selesai bulan ini (subtotal jasa mitra), berdasarkan tanggal pesanan masuk.
        $nilaiSelesai = (int) ClientOrder::query()
            ->where('status', 'selesai')
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $until)
            ->sum('subtotal');

        $stats = [
            'total_clients' => Client::count(),
            'active_clients' => Client::whereIn('status', ['active', 'aktif', 'verified'])->count(),
            'pending_clients' => Client::where('status', 'pending')->count(),
            'total_revenue' => $nilaiSelesai,
            'commission_rate' => self::COMMISSION_RATE,
            'platform_commission' => (int) round($nilaiSelesai * self::COMMISSION_RATE),
            'period_label' => $from->translatedFormat('F Y'),
        ];

        $recentClients = Client::latest('created_at')->take(5)->get();

        return view('admin::dashboard', compact('stats', 'recentClients'));
    }
}