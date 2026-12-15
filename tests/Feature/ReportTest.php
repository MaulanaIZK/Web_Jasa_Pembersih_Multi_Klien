<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientOrder;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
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

    private function client(string $email): array
    {
        $user = $this->user('client', $email);
        $client = Client::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'slug' => 'usaha-'.uniqid(),
            'phone' => '081234567890',
            'business_name' => 'Usaha '.$email,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_holder' => 'Pemilik',
            'service_area' => 'Banyuwangi',
            'status' => 'active',
        ]);

        return [$user, $client];
    }

    private function clientOrder(Client $client, int $subtotal, string $status = 'selesai'): ClientOrder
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

        return ClientOrder::forceCreate([
            'order_id' => $order->id,
            'client_id' => $client->id,
            'status' => $status,
            'subtotal' => $subtotal,
        ]);
    }

    public function test_admin_platform_report_counts_completed_orders(): void
    {
        $admin = $this->user('admin', 'admin@test.id');
        [, $client] = $this->client('mitra@test.id');
        $this->clientOrder($client, 150000);
        $this->clientOrder($client, 50000, 'dibatalkan');

        $this->actingAs($admin)->get(route('admin.reports.platform'))
            ->assertOk()
            ->assertSee('Usaha mitra@test.id')
            ->assertSee('Rp 150.000');
    }

    public function test_admin_can_download_csv_and_open_print_view(): void
    {
        $admin = $this->user('admin', 'admin@test.id');
        [, $client] = $this->client('mitra@test.id');
        $this->clientOrder($client, 150000);

        $csv = $this->actingAs($admin)->get(route('admin.reports.platform.csv'));
        $csv->assertOk();
        $this->assertStringContainsString('Laporan Platform CleanerShip', $csv->streamedContent());

        $this->actingAs($admin)->get(route('admin.reports.platform.print'))
            ->assertOk()->assertSee('Simpan sebagai PDF');
    }

    public function test_non_admin_cannot_open_platform_report_or_exports(): void
    {
        $customer = $this->user('customer', 'c@test.id');

        $this->actingAs($customer)->get(route('admin.reports.platform'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.reports.platform.csv'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.reports.platform.print'))->assertForbidden();
    }

    public function test_client_report_only_counts_own_orders(): void
    {
        [$userA, $clientA] = $this->client('a@test.id');
        [, $clientB] = $this->client('b@test.id');
        $this->clientOrder($clientA, 100000);
        $this->clientOrder($clientB, 777000);

        $this->actingAs($userA)->get(route('client.reports.index'))
            ->assertOk()
            ->assertSee('Rp 100.000')
            ->assertDontSee('777.000');
    }

    public function test_client_report_shows_average_value_and_peak_hours(): void
    {
        [$user, $client] = $this->client('a@test.id');
        $this->clientOrder($client, 100000);
        $this->clientOrder($client, 50000);

        $this->actingAs($user)->get(route('client.reports.index'))
            ->assertOk()
            ->assertSee('Rp 75.000')
            ->assertSee('Jam sibuk');
    }

    public function test_client_report_shows_suggestions_when_no_data(): void
    {
        [$user] = $this->client('a@test.id');

        $this->actingAs($user)->get(route('client.reports.index'))
            ->assertOk()
            ->assertSee('Belum ada pesanan pada periode ini')
            ->assertSee('Bulan lalu');
    }

    public function test_client_csv_export_contains_only_own_rows(): void
    {
        [$userA, $clientA] = $this->client('a@test.id');
        [, $clientB] = $this->client('b@test.id');
        $this->clientOrder($clientA, 100000);
        $this->clientOrder($clientB, 777000);

        $response = $this->actingAs($userA)->post(route('client.reports.export'), [
            'from' => now()->subDay()->toDateString(),
            'to' => now()->toDateString(),
        ]);

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('client_order_id', $csv);
        $this->assertStringContainsString('100000', $csv);
        $this->asser9yMnTm4NSzvG9rrwjM2ec8xZgh1cafXH8('777000', $csv);
    }

    public function test_client_export_rejects_range_longer_than_12_months(): void
    {
        [$user] = $this->client('a@test.id');

        $this->actingAs($user)->post(route('client.reports.export'), [
            'from' => now()->subMonths(14)->toDateString(),
            'to' => now()->toDateString(),
        ])->assertSessionHasErrors('to');
    }

    public function test_client_print_view_opens(): void
    {
        [$user, $client] = $this->client('a@test.id');
        $this->clientOrder($client, 100000);

        $this->actingAs($user)->get(route('client.reports.print'))
            ->assertOk()->assertSee('Simpan sebagai PDF');
    }

    public function test_non_client_cannot_use_client_report(): void
    {
        $this->actingAs($this->user('customer', 'c@test.id'))
            ->get(route('client.reports.index'))->assertForbidden();
    }

    public function test_end_date_before_start_date_is_rejected(): void
    {
        $admin = $this->user('admin', 'admin@test.id');

        $this->actingAs($admin)
            ->get(route('admin.reports.platform', ['from' => '2026-12-10', 'to' => '2026-12-01']))
            ->assertSessionHasErrors('to');
    }
}