<?php

namespace Tests\Feature;

use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportTicketTest extends TestCase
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

    private function ticketFor(User $user, string $role = 'customer'): SupportTicket
    {
        return SupportTicket::create([
            'user_id' => $user->id,
            'requester_role' => $role,
            'category' => 'pesanan',
            'subject' => 'Pesanan belum dikonfirmasi',
            'message' => 'Sudah dua hari belum ada kabar dari mitra.',
            'status' => 'open',
        ]);
    }

    public function test_admin_sees_ticket_list_and_detail(): void
    {
        $admin = $this->user('admin', 'admin@test.id');
        $ticket = $this->ticketFor($this->user('customer', 'cust@test.id'));

        $this->actingAs($admin)->get(route('admin.tickets.index'))
            ->assertOk()->assertSee('Pesanan belum dikonfirmasi');

        $this->actingAs($admin)->get(route('admin.tickets.show', $ticket))
            ->assertOk()->assertSee('Sudah dua hari');
    }

    public function test_admin_reply_is_saved_and_marks_ticket_answered(): void
    {
        $admin = $this->user('admin', 'admin@test.id');
        $ticket = $this->ticketFor($this->user('customer', 'cust@test.id'));

        $this->actingAs($admin)
            ->post(route('admin.tickets.reply', $ticket), ['body' => 'Sudah kami teruskan ke mitra.'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('support_ticket_replies', [
            'support_ticket_id' => $ticket->id,
            'user_id' => $admin->id,
            'is_staff' => true,
        ]);
        $this->assertSame('answered', $ticket->fresh()->status);
    }

    public function test_closed_ticket_rejects_reply_until_reopened(): void
    {
        $admin = $this->user('admin', 'admin@test.id');
        $ticket = $this->ticketFor($this->user('customer', 'cust@test.id'));

        $this->actingAs($admin)->post(route('admin.tickets.status', $ticket), ['status' => 'closed']);
        $this->assertNotNull($ticket->fresh()->closed_at);

        $this->actingAs($admin)
            ->post(route('admin.tickets.reply', $ticket), ['body' => 'Halo'])
            ->assertSessionHasErrors('body');
        $this->assertDatabaseCount('support_ticket_replies', 0);
    }

    public function test_non_admin_cannot_open_admin_help_center(): void
    {
        $customer = $this->user('customer', 'cust@test.id');
        $ticket = $this->ticketFor($customer);

        $this->actingAs($customer)->get(route('admin.tickets.index'))->assertForbidden();
        $this->actingAs($customer)->post(route('admin.tickets.reply', $ticket), ['body' => 'Halo'])->assertForbidden();
    }

    public function test_customer_creates_ticket_and_only_sees_own(): void
    {
        $a = $this->user('customer', 'a@test.id');
        $b = $this->user('customer', 'b@test.id');
        $this->ticketFor($b);

        $this->actingAs($a)->post(route('customer.support.store'), [
            'category' => 'pembayaran',
            'subject' => 'Pembayaran saya ditolak',
            'message' => 'Bukti transfer sudah benar tetapi ditolak.',
        ])->assertRedirect(route('customer.support.index'));

        $this->assertDatabaseHas('support_tickets', ['user_id' => $a->id, 'status' => 'open', 'requester_role' => 'customer']);

        $this->actingAs($a)->get(route('customer.support.index'))
            ->assertOk()
            ->assertSee('Pembayaran saya ditolak')
            ->assertDontSee('Pesanan belum dikonfirmasi');
    }
}