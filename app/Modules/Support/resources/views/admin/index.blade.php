@php
    $badge = [
        'open' => 'bg-amber-100 text-amber-700',
        'in_progress' => 'bg-sky-100 text-sky-700',
        'answered' => 'bg-green-100 text-green-700',
        'closed' => 'bg-gray-200 text-gray-700',
    ];
    $tabs = ['' => 'Semua'] + \App\Models\SupportTicket::STATUSES;
@endphp
<x-layouts.admin title="Pusat Bantuan">
  <div class="space-y-6">
    <div>
      <h1 class="text-2xl font-bold text-gray-900">Pusat Bantuan</h1>
      <p class="text-sm text-gray-500 mt-1">Pertanyaan dan keluhan dari mitra serta pelanggan. Buka tiket untuk membalas.</p>
    </div>

    @if (session('success'))
      <div class="rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-3">{{ session('success') }}</div>
    @endif

    <div class="flex flex-wrap items-center gap-2">
      @foreach ($tabs as $key => $label)
        @php
            $jumlah = $key === '' ? $counts->sum() : (int) ($counts[$key] ?? 0);
            $aktif = (string) $status === (string) $key;
        @endphp
        <a href="{{ route('admin.tickets.index', array_filter(['status' => $key, 'q' => $q])) }}"
           class="px-3 py-1.5 rounded-full text-xs font-semibold border {{ $aktif ? 'bg-sky-500 border-sky-500 text-white' : 'bg-white border-gray-300 text-gray-700 hover:bg-gray-50' }}">
          {{ $label }} ({{ $jumlah }})
        </a>
      @endforeach

      <form method="GET" action="{{ route('admin.tickets.index') }}" class="ml-auto flex gap-2">
        @if ($status) <input type="hidden" name="status" value="{{ $status }}"> @endif
        <input type="text" name="q" value="{{ $q }}" placeholder="Cari subjek / nama / email"
               class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm w-64 focus:outline-none focus:ring-2 focus:ring-sky-400">
        <button class="bg-sky-500 hover:bg-sky-600 text-white text-sm font-bold px-3 py-1.5 rounded-lg">Cari</button>
      </form>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
      <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
          <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
            <tr>
              <th class="px-5 py-3 text-left">Subjek</th>
              <th class="px-5 py-3 text-left">Pengirim</th>
              <th class="px-5 py-3 text-left">Kategori</th>
              <th class="px-5 py-3 text-left">Status</th>
              <th class="px-5 py-3 text-left">Dibuat</th>
              <th class="px-5 py-3"></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            @forelse ($tickets as $t)
              <tr class="hover:bg-gray-50">
                <td class="px-5 py-3 font-semibold text-gray-900">{{ $t->subject }}</td>
                <td class="px-5 py-3">
                  {{ $t->user?->name ?? '—' }}
                  <span class="text-xs text-gray-500">({{ $t->requester_role === 'client' ? 'Mitra' : 'Pelanggan' }})</span>
                </td>
                <td class="px-5 py-3 text-gray-600">{{ \App\Models\SupportTicket::CATEGORIES[$t->category] ?? $t->category }}</td>
                <td class="px-5 py-3">
                  <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $badge[$t->status] ?? 'bg-gray-100 text-gray-700' }}">
                    {{ \App\Models\SupportTicket::STATUSES[$t->status] ?? $t->status }}
                  </span>
                </td>
                <td class="px-5 py-3 text-gray-500">{{ $t->created_at?->format('d M Y H:i') }}</td>
                <td class="px-5 py-3 text-right">
                  <a href="{{ route('admin.tickets.show', $t) }}" class="text-sky-600 font-semibold hover:underline">Buka</a>
                </td>
              </tr>
            @empty
              <tr><td colspan="6" class="px-5 py-10 text-center text-gray-500">Belum ada tiket.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    {{ $tickets->links() }}
  </div>
</x-layouts.admin>