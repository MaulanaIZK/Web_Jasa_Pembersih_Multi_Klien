<x-layouts.admin title="Tiket #{{ $ticket->id }}">
  <div class="space-y-6 max-w-3xl">
    <a href="{{ route('admin.tickets.index') }}" class="text-sm text-sky-600 hover:underline">&larr; Kembali ke daftar tiket</a>

    @if (session('success'))
      <div class="rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-3">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
      <div class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">{{ $errors->first() }}</div>
    @endif

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-3">
      <div class="flex items-start justify-between gap-4">
        <div>
          <h1 class="text-xl font-bold text-gray-900">{{ $ticket->subject }}</h1>
          <p class="text-sm text-gray-500 mt-1">
            {{ $ticket->user?->name ?? '—' }} · {{ $ticket->user?->email }}
            · {{ $ticket->requester_role === 'client' ? 'Mitra' : 'Pelanggan' }}
            · {{ \App\Models\SupportTicket::CATEGORIES[$ticket->category] ?? $ticket->category }}
          </p>
        </div>
        <form method="POST" action="{{ route('admin.tickets.status', $ticket) }}" class="flex gap-2 shrink-0">
          @csrf
          <select name="status" class="rounded-lg border border-gray-300 px-2 py-1.5 text-sm">
            @foreach (\App\Models\SupportTicket::STATUSES as $val => $label)
              <option value="{{ $val }}" @selected($ticket->status === $val)>{{ $label }}</option>
            @endforeach
          </select>
          <button class="bg-slate-800 hover:bg-slate-900 text-white text-sm font-bold px-3 py-1.5 rounded-lg">Ubah</button>
        </form>
      </div>
      <p class="text-xs text-gray-400">Dibuat {{ $ticket->created_at?->format('d M Y H:i') }}</p>
      <div class="rounded-lg bg-gray-50 border border-gray-200 p-4 text-sm whitespace-pre-line">{{ $ticket->message }}</div>
    </div>

    <div class="space-y-3">
      @foreach ($ticket->replies as $r)
        <div class="rounded-xl border p-4 text-sm {{ $r->is_staff ? 'bg-sky-50 border-sky-200 ml-8' : 'bg-white border-gray-200 mr-8' }}">
          <div class="flex justify-between text-xs text-gray-500 mb-1">
            <span class="font-semibold">{{ $r->is_staff ? 'Admin' : ($r->user?->name ?? 'Pengirim') }}</span>
            <span>{{ $r->created_at?->format('d M Y H:i') }}</span>
          </div>
          <div class="whitespace-pre-line">{{ $r->body }}</div>
        </div>
      @endforeach
    </div>

    @if ($ticket->isClosed())
      <div class="rounded-lg bg-gray-100 text-gray-600 text-sm px-4 py-3">Tiket ditutup. Ubah status untuk membukanya kembali.</div>
    @else
      <form method="POST" action="{{ route('admin.tickets.reply', $ticket) }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
        @csrf
        <label class="block text-sm font-semibold text-gray-700">Balasan admin</label>
        <textarea name="body" rows="5" required maxlength="5000"
                  class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-400">{{ old('body') }}</textarea>
        <button class="bg-sky-500 hover:bg-sky-600 text-white text-sm font-bold px-4 py-2 rounded-lg">Kirim balasan</button>
      </form>
    @endif
  </div>
</x-layouts.admin>