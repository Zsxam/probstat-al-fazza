<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Portal Kurir') - Al-Fazza Bakery</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-bg-cream font-sans min-h-screen flex flex-col">
    <header class="bg-dark-brown text-white px-4 md:px-8 py-3.5 shadow-md sticky top-0 z-40">
        <div class="max-w-5xl mx-auto flex justify-between items-center gap-3">
            <a href="{{ route('kurir.dashboard') }}" class="flex items-center gap-3 text-white no-underline">
                <div class="w-10 h-10 rounded-full bg-primary-brown flex items-center justify-center text-lg">
                    <i class="fa-solid fa-motorcycle"></i>
                </div>
                <div>
                    <div class="font-extrabold text-base md:text-lg leading-tight">Kurir Al-Fazza</div>
                    <div class="text-xs text-white/75">{{ Auth::user()->name }}</div>
                </div>
            </a>

            <div class="flex items-center gap-2.5">
                <a href="{{ route('kurir.dashboard') }}" class="bg-white/10 hover:bg-white/20 text-white px-3 py-2 rounded-lg text-xs font-bold transition">
                    <i class="fa-solid fa-list-check"></i> Tugas Saya
                </a>
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="bg-danger hover:bg-red-700 text-white border-none px-3 py-2 rounded-lg text-xs font-bold cursor-pointer transition">
                        <i class="fa-solid fa-right-from-bracket"></i> Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-5xl w-full mx-auto px-4 md:px-6 py-6 flex-1">
        @yield('content')
    </main>
</body>
</html>

