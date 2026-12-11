@props(['title' => 'Pelanggan'])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} - CleanerShip</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50 text-gray-800 font-sans flex flex-col">
    <header class="bg-white border-b border-gray-200 sticky top-0 z-30 shadow-sm">
        <div class="max-w-7xl mx-auto px-8 h-16 flex items-center justify-between">
            <a href="/" class="text-xl font-extrabold text-sky-500">Cleaner<span class="text-gray-900">Ship</span></a>
            <div class="flex items-center gap-4">
                @auth
                    <a href="{{ route('customer.support.index') }}" class="text-sm font-semibold text-gray-700">Bantuan</a>
                    <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-gray-700">{{ auth()->user()->name ?? 'Akun Saya' }}</a>
                    @if (Route::has('logout'))
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="text-sm font-bold text-white bg-sky-500 px-4 py-2 rounded-lg">Keluar</button>
                        </form>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="text-sm font-semibold text-gray-700">Masuk</a>
                    <a href="{{ route('register') }}" class="text-sm font-bold text-white bg-sky-500 px-4 py-2 rounded-lg">Daftar</a>
                @endauth
            </div></div>
    </header>
    <main class="flex-1 max-w-7xl w-full mx-auto px-8 py-8">
        {{ $slot }}
    </main>
</body>
</html>