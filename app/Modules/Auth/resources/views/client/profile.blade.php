<x-layouts.mitra title="Profil Bisnis">
    <style>
        .mp-profil{display:flex;flex-wrap:wrap;align-items:flex-start;gap:24px;max-width:900px}
        .mp-foto{width:200px;padding:20px;border-radius:12px;background:#fff;box-shadow:0 2px 10px rgba(0,0,0,.12);text-align:center}
        .mp-foto-bulat{display:flex;align-items:flex-end;justify-content:center;width:120px;height:120px;margin:0 auto;border-radius:50%;background:#d1d5db;overflow:hidden}
        .mp-foto-bulat img{width:100%;height:100%;object-fit:cover}
        .mp-foto-bulat svg{width:100px;height:100px;color:#f3f4f6}
        .mp-sembunyi{display:none}
        .mp-foto label.mp-btn{display:block;margin-top:16px;padding:6px 0;font-size:12px;cursor:pointer}
        .mp-foto p{margin-top:8px;font-size:11px;color:#6b7280}
        .mp-profil-data{flex:1;min-width:280px}
    </style>

    <h1 class="mp-title">Profil Bisnis</h1>
    <p class="mp-sub" style="margin-bottom:24px">Perbarui data usaha dan foto profil Anda.</p>

    @if (session('success'))
        <div class="mp-alert sukses">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('client.profile.update') }}" enctype="multipart/form-data" class="mp-profil">
        @csrf
        @method('PUT')

        {{-- Kartu foto --}}
        <div class="mp-foto">
            <div class="mp-foto-bulat">
                <img id="avatar-preview" src="{{ $client->avatarUrl() }}" alt="Foto profil"
                     class="{{ $client->avatarUrl() ? '' : 'mp-sembunyi' }}">
                <svg id="avatar-placeholder" viewBox="0 0 24 24" fill="currentColor"
                     class="{{ $client->avatarUrl() ? 'mp-sembunyi' : '' }}">
                    <circle cx="12" cy="8" r="4"/>
                    <path d="M4 22c0-4.4 3.6-8 8-8s8 3.6 8 8z"/>
                </svg>
            </div>
            <label for="avatar" class="mp-btn sekunder">Ubah Foto</label>
            <input id="avatar" type="file" name="avatar" accept="image/png,image/jpeg,image/webp" class="mp-sembunyi">
            <p>JPG, PNG, atau WebP. Maks. 2 MB.</p>
            @error('avatar') <p class="mp-error">{{ $message }}</p> @enderror
        </div>

        {{-- Kolom data --}}
        <div class="mp-card mp-profil-data">
            <div class="mp-field">
                <label for="business_name">Nama Bisnis</label>
                <input id="business_name" type="text" name="business_name" class="mp-input"
                       value="{{ old('business_name', $client->business_name) }}">
                @error('business_name') <p class="mp-error">{{ $message }}</p> @enderror
            </div>
            <div class="mp-field">
                <label for="phone">Nomor HP Bisnis</label>
                <input id="phone" type="text" name="phone" class="mp-input"
                       value="{{ old('phone', $client->phone) }}">
                @error('phone') <p class="mp-error">{{ $message }}</p> @enderror
            </div>
            <div class="mp-field">
                <label for="email">Email Bisnis</label>
                <input id="email" type="email" name="email" class="mp-input"
                       value="{{ old('email', $client->user->email) }}">
                @error('email') <p class="mp-error">{{ $message }}</p> @enderror
            </div>
            <div class="mp-field">
                <label for="service_area">Lokasi Bisnis</label>
                <input id="service_area" type="text" name="service_area" class="mp-input"
                       value="{{ old('service_area', $client->service_area) }}">
                @error('service_area') <p class="mp-error">{{ $message }}</p> @enderror
            </div>

            <div class="mp-form-aksi">
                <button type="submit" class="mp-btn">Simpan Perubahan</button>
            </div>
        </div>
    </form>

    <script>
        // Pratinjau foto sebelum disimpan
        document.getElementById('avatar').addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (! file) return;
            const img = document.getElementById('avatar-preview');
            img.src = URL.createObjectURL(file);
            img.classList.remove('mp-sembunyi');
            document.getElementById('avatar-placeholder').classList.add('mp-sembunyi');
        });
    </script>
</x-layouts.mitra>