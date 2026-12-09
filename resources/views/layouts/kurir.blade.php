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
        <div class="max-w-5xl mx-auto flex justify-between items-center gap-2.5">
            <a href="{{ route('kurir.dashboard') }}" class="flex items-center gap-2.5 text-white no-underline min-w-0">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-primary-brown flex items-center justify-center text-base sm:text-lg shrink-0 shadow-xs">
                    <i class="fa-solid fa-motorcycle"></i>
                </div>
                <div class="min-w-0">
                    <div class="font-extrabold text-sm sm:text-base leading-tight whitespace-nowrap">Kurir Al-Fazza</div>
                    <div class="text-[11px] sm:text-xs text-white/75 truncate">{{ Auth::user()->name }}</div>
                </div>
            </a>

            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('kurir.dashboard') }}" class="bg-white/12 hover:bg-white/20 text-white px-3 py-2 rounded-xl text-xs font-bold transition inline-flex items-center gap-1.5 whitespace-nowrap no-underline">
                    <i class="fa-solid fa-list-check"></i>
                    <span>Tugas Saya</span>
                </a>
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="bg-danger hover:bg-red-700 text-white border-none px-3 py-2 rounded-xl text-xs font-bold cursor-pointer transition inline-flex items-center gap-1.5 whitespace-nowrap">
                        <i class="fa-solid fa-right-from-bracket"></i>
                        <span class="hidden sm:inline">Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-5xl w-full mx-auto px-3.5 sm:px-6 py-4 sm:py-6 flex-1">
        @yield('content')
    </main>
</body>
</html>

