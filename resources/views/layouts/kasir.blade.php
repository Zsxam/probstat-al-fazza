<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - Kasir Al-Fazza</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @stack('scripts')
</head>
<body>

@php
    $navLink = 'flex items-center justify-between gap-2 text-white no-underline p-3 mb-2.5 rounded transition-colors duration-300 hover:bg-primary-brown';
    $pendingQrSidebarCount = \App\Models\Transaction::where('order_type', 'qr')
        ->where('order_status', 'baru')
        ->count();
@endphp

<div class="flex h-screen font-sans overflow-hidden relative">
    <!-- Sidebar -->
    <aside id="kasir-sidebar" class="w-64 bg-dark-brown text-white p-5 flex flex-col shrink-0 fixed inset-y-0 left-0 transform -translate-x-full lg:relative lg:translate-x-0 transition duration-200 ease-in-out z-50">
        <div class="text-center pt-2.5">
            <img loading="lazy" src="{{ asset('assets/img/footer-logo.png') }}" alt="Al-Fazza Bakery" class="mx-auto max-w-full h-32 mb-2.5">
        </div>
        <h2 class="text-center mt-4 mb-6 tracking-[0.5px] border-b border-white/10 pb-4 text-2xl">Panel Kasir</h2>

        <nav aria-label="Navigasi kasir">
            <a href="{{ route('kasir.dashboard') }}" class="{{ $navLink }} {{ request()->routeIs('kasir.dashboard') ? 'bg-primary-brown' : '' }}" @if(request()->routeIs('kasir.dashboard')) aria-current="page" @endif>
                <span class="flex items-center gap-2"><i class="fa-solid fa-house w-6"></i> Dashboard</span>
            </a>
            <a href="{{ route('kasir.qr.index') }}" class="{{ $navLink }} {{ request()->routeIs('kasir.qr.*') ? 'bg-primary-brown' : '' }}" @if(request()->routeIs('kasir.qr.*')) aria-current="page" @endif>
                <span class="flex items-center gap-2"><i class="fa-solid fa-qrcode w-6"></i> Pesanan QR</span>
                @if($pendingQrSidebarCount > 0)
                    <span class="bg-danger text-white text-xs font-bold py-0.5 px-2 rounded-full">{{ $pendingQrSidebarCount }}</span>
                @endif
            </a>
            <a href="{{ route('kasir.riwayat') }}" class="{{ $navLink }} {{ request()->routeIs('kasir.riwayat') ? 'bg-primary-brown' : '' }}" @if(request()->routeIs('kasir.riwayat')) aria-current="page" @endif>
                <span class="flex items-center gap-2"><i class="fa-solid fa-clock-rotate-left w-6"></i> Riwayat Pesanan</span>
            </a>
        </nav>

        <div class="mt-auto">
            <div class="text-sm text-white/70 border-t border-white/10 pt-4 mb-2 px-1">
                <i class="fa-solid fa-user-tie w-6"></i> {{ Auth::user()->name }}
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full text-left bg-transparent border-none text-red-200 cursor-pointer p-3 text-base rounded transition-colors duration-300 hover:bg-red-500/10 hover:text-red-500"><i class="fa-solid fa-right-from-bracket w-6"></i> Keluar</button>
            </form>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-w-0 bg-bg-cream">
        <!-- Mobile Header -->
        <div class="lg:hidden flex flex-row-reverse items-center justify-end p-4 bg-dark-brown text-white shadow-md z-40">
            <h1 class="text-xl font-bold m-0 ml-4 tracking-wide">Panel Kasir</h1>
            <button id="mobile-menu-btn" type="button" aria-label="Buka menu" class="text-white hover:text-gray-300 focus:outline-none bg-transparent border-none cursor-pointer">
                <i class="fa-solid fa-bars text-2xl"></i>
            </button>
        </div>

        <div id="sidebar-overlay" class="fixed inset-0 bg-black/50 z-40 hidden lg:hidden"></div>

        <main class="flex-1 p-5 md:p-8 overflow-y-auto">
            @yield('content')
        </main>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const btn = document.getElementById('mobile-menu-btn');
        const sidebar = document.getElementById('kasir-sidebar');
        const overlay = document.getElementById('sidebar-overlay');

        btn?.addEventListener('click', () => {
            sidebar.classList.toggle('-translate-x-full');
            overlay.classList.toggle('hidden');
        });
        overlay?.addEventListener('click', () => {
            sidebar.classList.add('-translate-x-full');
            overlay.classList.add('hidden');
        });
    });
</script>
</body>
</html>
