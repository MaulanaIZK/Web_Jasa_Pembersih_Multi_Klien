<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\ClientOrder;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class PesananDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DemoMitraSeeder::class);

        $mitra = User::where('email', 'mitra.demo@cleanership.test')->firstOrFail();
        $client = Client::where('user_id', $mitra->id)->firstOrFail();
        $services = $client->services()->get();

        // Gambar bukti transfer tiruan
        $bukti = 'bukti-tf/contoh.svg';
        Storage::disk('public')->put($bukti, '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="400">'
            .'<rect width="300" height="400" fill="#eef2ff"/>'
            .'<text x="150" y="190" font-size="20" text-anchor="middle">BUKTI TRANSFER</text>'
            .'<text x="150" y="220" font-size="14" text-anchor="middle">(contoh data demo)</text></svg>');

        // [nama, status client_order, status order, status pembayaran, hari, catatan]
        $contoh = [
            ['Budi Santoso', ClientOrder::MENUNGGU, 'menunggu_pembayaran', null, 3, null],
            ['Siti Rahma', ClientOrder::MENUNGGU, 'menunggu_pembayaran', 'menunggu_verifikasi', 2, null],
            ['Ahmad Razi', ClientOrder::DIKONFIRMASI, 'dikonfirmasi', 'terverifikasi', 1, null],
            ['Dewi Lestari', ClientOrder::SELESAI, 'selesai', 'terverifikasi', -4, null],
            ['Rudi Hartono', ClientOrder::DIBATALKAN, 'dibatalkan', 'terverifikasi', -1, 'Jadwal penuh, dana dikembalikan manual.'],
        ];

        foreach ($contoh as $i => [$nama, $statusClient, $statusOrder, $statusBayar, $hari, $catatan]) {
            $nomor = $i + 1;
            $user = User::firstOrCreate(
                ['email' => "pelanggan{$nomor}@cleanership.test"],
                ['name' => $nama, 'password' => 'Pelanggan12345', 'role' => 'customer', 'status' => 'active']
            );
            $user->customerProfile()->firstOrCreate([], ['phone_number' => '08120000000'.$nomor]);

            $layanan = $services[$i % $services->count()];
            $harga = (int) $layanan->base_price;

            $order = Order::firstOrCreate(
                ['tracking_token' => "demo-pesanan-{$nomor}"],
                [
                    'user_id' => $user->id,
                    'location_address' => "Jl. Contoh No. {$nomor}, Surabaya",
                    'location_description' => 'Rumah pagar hitam.',
                    'scheduled_at' => now()->addDays($hari)->setTime(9, 0),
                    'status' => $statusOrder,
                    'total_amount' => $harga,
                ]
            );

            $clientOrder = $order->clientOrders()->firstOrCreate(
                ['client_id' => $client->id],
                ['status' => $statusClient, 'subtotal' => $harga, 'notes' => $catatan]
            );

            $clientOrder->items()->firstOrCreate(
                ['service_id' => $layanan->id],
                [
                    'service_name_snapshot' => $layanan->name,
                    'base_price_snapshot' => $harga,
                    'quantity' => 1,
                    'subtotal' => $harga,
                ]
            );

            if ($statusBayar !== null) {
                Payment::firstOrCreate(
                    ['payment_reference' => "DEMO-TF-{$nomor}"],
                    [
                        'order_id' => $order->id,
                        'amount' => $harga,
                        'bank_origin' => 'BRI',
                        'bank_destination' => $client->bank_name.' '.$client->bank_account_number,
                        'proof_url' => $bukti,
                        'status' => $statusBayar,
                    ]
                );
            }
        }
    }
}
