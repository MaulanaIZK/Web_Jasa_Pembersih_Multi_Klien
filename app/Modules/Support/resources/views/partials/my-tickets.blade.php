@php
    $badge = [
        'open' => 'bg-amber-100 text-amber-700',
        'in_progress' => 'bg-sky-100 text-sky-700',
        'answered' => 'bg-green-100 text-green-700',
        'closed' => 'bg-gray-200 text-gray-700',
    ];
    $kelas = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-400';
@endphp
<div class="space-y-6 max-w-3xl">
  <div>
    <h1 class="text-2xl font-bold text-gray-900">Pusat Bantuan</h1>
    <p class="text-sm text-gray-500 mt-1">Kirim pertanyaan atau keluhan. Jawaban admin muncul di bawah tiketmu.</p>
  </div>

  @if (session('success'))
    <div class="rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-3">{{ session('success') }}</div>
  @endif
  @if ($errors->any())
    <div class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">{{ $errors->first() }}</div>
  @endif

  <form method="POST" action="{{ $action }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
    @csrf
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
      <select name="category" class="{{ $kelas }}" required>
        @foreach (\App\Models\SupportTicket::CATEGORIES as $val => $label)
          <option value="{{ $val }}" @selected(old('category') === $val)>{{ $label }}</option>
        @endforeach
      </select>
      <input type="text" name="subject" value="{{ old('subject') }}" placeholder="Subjek singkat" required maxlength="150" class="{{ $kelas }} sm:col-span-2">
    </div>
    <textarea name="message" rows="4" required maxlength="5000" placeholder="Ceritakan masalahnya (min. 10 karakter)" class="{{ $kelas }}">{{ old('message') }}</textarea>
    <button class="bg-sky-500 hover:bg-sky-600 text-white text-sm font-bold px-4 py-2 rounded-lg">Kirim tiket</button>
  </form>

  @forelse ($tickets as $t)
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
      <div class="flex items-start justify-between gap-3">
        <div>
          <h2 class="font-bold text-gray-900">{{ $t->subject }}</h2>
          <p class="text-xs text-gray-400">{{ $t->created_at?->format('d M Y H:i') }} · {{ \App\Models\SupportTicket::CATEGORIES[$t->category] ?? $t->category }}</p>
        </div>
        <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $badge[$t->status] ?? 'bg-gray-100 text-gray-700' }}">
          {{ \App\Models\SupportTicket::STATUSES[$t->status] ?? $t->status }}
        </span>
      </div>
      <div class="text-sm whitespace-pre-line text-gray-700">{{ $t->message }}</div>
      @foreach ($t->replies as $r)
        <div class="rounded-lg border p-3 text-sm {{ $r->is_staff ? 'bg-sky-50 border-sky-200' : 'bg-gray-50 border-gray-200' }}">
          <div class="text-xs text-gray-500 mb-1 font-semibold">{{ $r->is_staff ? 'Admin CleanerShip' : 'Kamu' }} · {{ $r->created_at?->format('d M Y H:i') }}</div>
          <div class="whitespace-pre-line">{{ $r->body }}</div>
        </div>
      @endforeach
    </div>
  @empty
    <p class="text-sm text-gray-500">Belum ada tiket.</p>
  @endforelse
</div>