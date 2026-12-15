<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientOrder;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientOrderTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create([
            'name' => ucfirst($role),
            'email' => uniqid().'@test.id',
            'password' => 'password123',
            'role' => $role,
            'status' => 'active',
        ]);
    }

    private function client(): Client
    {
        return Client::create([
            'user_id' => $this->user('client')->id,
            'name' => 'Mitra',
            'slug' => 'mitra-'.uniqid(),
            'phone' => '081234567890',
            'business_name' => 'Usaha',
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_holder' => 'Pemilik',
            'service_area' => 'Banyuwangi',
            'status' => 'active',
        ]);
    }

    private function pesanan(Client $client): ClientOrder
    {
        $order = Order::create([
            'user_id' => $this->user('customer')->id,
            'tracking_token' => uniqid(),
            'location_address' => 'Jl. Contoh 1',
            'scheduled_at' => now()->addDay(),
            'status' => 'menunggu_pembayaran',
            'total_amount' => 100000,
        ]);

        Payment::create([
            'order_id' => $order->id,
            'payment_reference' => uniqid(),
            'amount' => 100000,
            'bank_destination' => 'BCA 1234567890',
            'status' => 'menunggu_verifikasi',
        ]);

        return ClientOrder::create([
            'order_id' => $order->id,
            'client_id' => $client->id,
            'status' => ClientOrder::MENUNGGU,
            'subtotal' => 100000,
        ]);
    }

    private function aksi(Client $client, ClientOrder $pesanan, array $data)
    {
        return $this->actingAs($client->user)->patch(route('client.orders.update-status', $pesanan), $data);
    }

    public function test_terima_lalu_selesai(): void
    {
        $client = $this->client();
        $pesanan = $this->pesanan($client);

        $this->aksi($client, $pesanan, ['aksi' => 'terima'])->assertSessionHasNoErrors();
        $this->assertSame('dikonfirmasi', $pesanan->fresh()->status);
        $this->assertSame('terverifikasi', $pesanan->order->payment->status);
        $this->assertDatabaseCount('payment_events', 1);

        $this->aksi($client, $pesanan, ['aksi' => 'selesai'])->assertSessionHasNoErrors();
        $this->assertSame('selesai', $pesanan->order->fresh()->status);
    }

    public function test_tolak_wajib_alasan(): void
    {
        $client = $this->client();
        $pesanan = $this->pesanan($client);

        $this->aksi($client, $pesanan, ['aksi' => 'tolak'])->assertSessionHasErrors(['alasan', 'dana_masuk']);

        $this->aksi($client, $pesanan, ['aksi' => 'tolak', 'alasan' => 'Jadwal penuh', 'dana_masuk' => 0])
            ->assertSessionHasNoErrors();
        $this->assertSame('dibatalkan', $pesanan->fresh()->status);
        $this->assertSame('ditolak', $pesanan->order->payment->status);
    }

    public function test_belum_diterima_tidak_bisa_diselesaikan(): void
    {
        $client = $this->client();
        $pesanan = $this->pesanan($client);

        $this->aksi($client, $pesanan, ['aksi' => 'selesai'])->assertSessionHasErrors('aksi');
    }

    public function test_client_lain_tidak_bisa_mengubah(): void
    {
        $pesanan = $this->pesanan($this->client());

        $this->aksi($this->client(), $pesanan, ['aksi' => 'terima'])->assertNotFound();
        $this->assertSame(ClientOrder::MENUNGGU, $pesanan->fresh()->status);
    }
}
