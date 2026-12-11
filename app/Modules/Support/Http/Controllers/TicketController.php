<?php

namespace App\Modules\Support\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketController extends Controller
{
    // ---------------------------------------------------------------
    // ADMIN: pusat bantuan sebagai penjawab
    // ---------------------------------------------------------------

    public function adminIndex(Request $request): View
    {
        $status = $request->query('status');
        $q = trim((string) $request->query('q', ''));

        $tickets = SupportTicket::query()
            ->with('user')
            ->when(is_string($status) && array_key_exists($status, SupportTicket::STATUSES), fn ($query) => $query->where('status', $status))
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($w) use ($q): void {
                    $w->where('subject', 'like', '%'.$q.'%')
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%'.$q.'%')->orWhere('email', 'like', '%'.$q.'%'));
                });
            })
            // Yang perlu dijawab lebih dulu, lalu yang terbaru.
            ->orderByRaw("case status when 'open' then 0 when 'in_progress' then 1 when 'answered' then 2 else 3 end")
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $counts = SupportTicket::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('support::admin.index', compact('tickets', 'counts', 'status', 'q'));
    }

    public function adminShow(SupportTicket $ticket): View
    {
        $ticket->load(['user', 'replies.user']);

        return view('support::admin.show', compact('ticket'));
    }

    public function adminReply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        if ($ticket->isClosed()) {
            return back()->withErrors(['body' => 'Tiket sudah ditutup. Buka kembali tiket sebelum membalas.']);
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:5000'],
        ]);

        DB::transaction(function () use ($ticket, $data, $request): void {
            $ticket->replies()->create([
                'user_id' => $request->user()->id,
                'is_staff' => true,
                'body' => $data['body'],
            ]);

            $ticket->update([
                'status' => 'answered',
                'last_reply_at' => now(),
            ]);
        });

        return back()->with('success', 'Balasan terkirim.');
    }

    public function adminUpdateStatus(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(SupportTicket::STATUSES))],
        ]);

        $ticket->update([
            'status' => $data['status'],
            'closed_at' => $data['status'] === 'closed' ? now() : null,
        ]);

        return back()->with('success', 'Status tiket diperbarui.');
    }

    // ---------------------------------------------------------------
    // MITRA & PELANGGAN: membuat tiket dan membaca jawaban admin
    // ---------------------------------------------------------------

    public function clientIndex(Request $request): View
    {
        return view('support::client.index', ['tickets' => $this->ownTickets($request)]);
    }

    public function clientStore(Request $request): RedirectResponse
    {
        $this->createTicket($request, 'client');

        return redirect()->route('client.support.index')->with('success', 'Tiket terkirim. Admin akan membalas di halaman ini.');
    }

    public function customerIndex(Request $request): View
    {
        return view('support::customer.index', ['tickets' => $this->ownTickets($request)]);
    }

    public function customerStore(Request $request): RedirectResponse
    {
        $this->createTicket($request, 'customer');

        return redirect()->route('customer.support.index')->with('success', 'Tiket terkirim. Admin akan membalas di halaman ini.');
    }

    /**
     * Hanya tiket milik pengguna yang login (user_id dari sesi, bukan input).
     */
    private function ownTickets(Request $request)
    {
        return SupportTicket::query()
            ->where('user_id', $request->user()->id)
            ->with('replies.user')
            ->latest()
            ->get();
    }

    private function createTicket(Request $request, string $role): SupportTicket
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(SupportTicket::CATEGORIES))],
            'subject' => ['required', 'string', 'min:5', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        return SupportTicket::create([
            'user_id' => $request->user()->id,
            'requester_role' => $role,
            'category' => $data['category'],
            'subject' => $data['subject'],
            'message' => $data['message'],
            'status' => 'open',
        ]);
    }
}