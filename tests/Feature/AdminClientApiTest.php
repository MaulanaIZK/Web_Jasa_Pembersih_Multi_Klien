<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminClientApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email): User
    {
        return User::create([
            'name' => ucfirst($role),
            'email' => $email,
            'password' => 'password123',
            'role' => $role,
            'status' => 'active',
        ]);
    }

    private function makeClient(string $email, string $status = 'active'): Client
    {
        $user = $this->makeUser('client', $email);

        return Client::create([
            'user_id' => $user->id,
            'name' => 'Mitra',
            'slug' => 'mitra-'.$user->id,
            'phone' => '0812345678',
            'business_name' => 'CleanNow '.$user->id,
            'bank_name' => 'BCA',
            'bank_account_number' => '123456',
            'bank_account_holder' => 'Mitra',
            'service_area' => 'Malang',
            'status' => $status,
        ]);
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Mitra Baru',
            'email' => 'baru@example.com',
            'password' => 'password123',
            'business_name' => 'Bersih Jaya',
            'phone' => '08123456789',
            'service_area' => 'Surabaya',
            'bank_name' => 'BNI',
            'bank_account_number' => '999888',
            'bank_account_holder' => 'Mitra Baru',
        ], $override);
    }

    public function test_guest_gets_401(): void
    {
        $this->getJson('/api/admin/clients')->assertUnauthorized();
    }

    public function test_non_admin_gets_403(): void
    {
        Sanctum::actingAs($this->makeUser('customer', 'cust@example.com'));

        $this->getJson('/api/admin/clients')->assertForbidden();
    }

    public function test_admin_can_list_and_filter(): void
    {
        Sanctum::actingAs($this->makeUser('admin', 'admin@example.com'));
        $this->makeClient('a@example.com', 'active');
        $this->makeClient('b@example.com', 'pending');

        $this->getJson('/api/admin/clients')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/admin/clients?status=pending')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_admin_can_create_client(): void
    {
        Sanctum::actingAs($this->makeUser('admin', 'admin@example.com'));

        $this->postJson('/api/admin/clients', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('users', ['email' => 'baru@example.com', 'role' => 'client']);
        $this->assertDatabaseHas('clients', ['business_name' => 'Bersih Jaya']);
    }

    public function test_create_validates_unique_email(): void
    {
        Sanctum::actingAs($this->makeUser('admin', 'admin@example.com'));

        $this->postJson('/api/admin/clients', $this->payload(['email' => 'admin@example.com']))
            ->assertUnprocessable();
    }

    public function test_admin_can_show_and_update_client(): void
    {
        Sanctum::actingAs($this->makeUser('admin', 'admin@example.com'));
        $client = $this->makeClient('a@example.com');

        $this->getJson('/api/admin/clients/'.$client->id)->assertOk()->assertJsonPath('data.id', $client->id);

        $this->putJson('/api/admin/clients/'.$client->id, ['business_name' => 'Nama Baru'])
            ->assertOk()
            ->assertJsonPath('data.business_name', 'Nama Baru');
    }

    public function test_admin_can_toggle_status(): void
    {
        Sanctum::actingAs($this->makeUser('admin', 'admin@example.com'));
        $client = $this->makeClient('a@example.com');

        $this->postJson("/api/admin/clients/{$client->id}/toggle-status")
            ->assertOk()
            ->assertJsonPath('data.status', 'suspended');

        $this->assertDatabaseHas('users', ['id' => $client->user_id, 'status' => 'suspended']);
    }

    public function test_admin_can_reject_with_reason(): void
    {
        Notification::fake();
        Sanctum::actingAs($this->makeUser('admin', 'admin@example.com'));
        $client = $this->makeClient('a@example.com', 'pending');

        $this->postJson("/api/admin/clients/{$client->id}/reject", ['reason' => 'KTP tidak jelas'])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected');
    }

    public function test_admin_can_delete_client_without_services(): void
    {
        Sanctum::actingAs($this->makeUser('admin', 'admin@example.com'));
        $client = $this->makeClient('a@example.com');

        $this->deleteJson('/api/admin/clients/'.$client->id)->assertOk();

        $this->assertDatabaseMissing('clients', ['id' => $client->id]);
    }
}
