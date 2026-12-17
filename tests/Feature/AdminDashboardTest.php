<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientOrder;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function user(string $role, string $email): User
    {
        return User::create([
            'name' => ucfirst($role).' '.$email,
            'email' => $email,
            'password' => 'password123',
            'role' => $role,
            'status' => 'active',
        ]);
    }

    private function client(string $email, string $status): Client
    {
        $user = $this->user('client', $email);

        return Client::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'slug' => 'usaha-'.uniqid(),
            'phone' => '081234567890',
            'business_name' => 'Usaha '.$email,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_holder' => 'Pemilik',
            'service_area' => 'Banyuwangi',
            'status' => $status,
        ]);
    }

    private function clientOrder(Client $client, int $subtotal, string $status, $createdAt = null): void
    {
        $customer = $this->user('customer', uniqid().'@test.id');

        $order = Order::forceCreate([
            'user_id' => $customer->id,
            'tracking_token' => bin2hex(random_bytes(16)),
            'location_address' => 'Jl. Contoh 1',
            'scheduled_at' => now()->addDay(),
            'status' => $status,
            'total_amount' => $subtotal,
        ]);

        ClientOrder::forceCreate([
            'order_id' => $order->id,
            'client_id' => $client->id,
            'status' => $status,
            'subtotal' => $subtotal,
            'created_at' => $createdAt ?? now(),
            'updated_at' => $createdAt ?? now(),
        ]);
    }

    public function test_dashboard_totals_are_computed_from_database(): void
    {
        $admin = $this->user('admin', 'admin@test.id');
        $aktif = $this->client('a@test.id', 'active');
        $this->client('b@test.id', 'pending');
        $this->client('c@test.id', 'suspended');

        $this->clientOrder($aktif, 100000, 'selesai');
        $this->clientOrder($aktif, 50000, 'selesai');
        $this->clientOrder($aktif, 70000, 'dibatalkan');               // tidak dihitung
        $this->clientOrder($aktif, 999999, 'selesai', now()->subMonth()); // bulan lalu, tidak dihitung

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', function (array $s): bool {
                return $s['total_clients'] === 3
                    && $s['active_clients'] === 1
                    && $s['pending_clients'] === 1
                    && $s['total_revenue'] === 150000
                    && $s['platform_commission'] === 15000;
            })
            ->assertSee('Rp 150.000')
            ->assertSee('Rp 15.000');
    }

    public function test_dashboard_shows_zero_when_there_is_no_data(): void
    {
        $admin = $this->user('admin', 'admin@test.id');

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', fn (array $s): bool => $s['total_revenue'] === 0 && $s['platform_commission'] === 0);
    }
}