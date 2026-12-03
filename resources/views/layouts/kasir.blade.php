<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - Panel Kasir Al-Fazza</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @stack('scripts')
</head>
<body class="bg-bg-cream text-text-dark">

@php
    $navLink = 'flex items-center justify-between gap-2 text-white/90 no-underline py-2.5 px-3 mb-1 rounded-lg text-sm font-medium transition-colors duration-200 hover:bg-primary-brown hover:text-white';
    $navActive = 'bg-primary-brown text-white font-semibold shadow-sm';
    $pendingQrSidebarCount = \App\Models\Transaction::where('order_type', 'qr')
        ->where('order_status', 'baru')
        ->count();
    $unpaidSidebarCount = \App\Models\Transaction::where('order_type', 'qr')
        ->where('payment_status', 'pending')
        ->where('order_status', '!=', 'ditolak')
        ->count();
@endphp

<div class="flex h-screen font-sans overflow-hidden relative">
    <!-- Sidebar -->
    <aside id="kasir-sidebar" class="w-68 bg-dark-brown text-white p-5 flex flex-col shrink-0 fixed inset-y-0 left-0 transform -translate-x-full lg:relative lg:translate-x-0 transition duration-200 ease-in-out z-50 overflow-y-auto">
        <div class="text-center pt-1">
            <img loading="lazy" src="{{ asset('assets/img/footer-logo.png') }}" alt="Al-Fazza Bakery" class="mx-auto max-w-full h-24 mb-2">
        </div>
        <h2 class="text-center mt-1 mb-5 tracking-[0.5px] border-b border-white/10 pb-3.5 text-xl font-bold">Panel Kasir</h2>

        <nav aria-label="Navigasi operasional kasir" class="flex-1 space-y-4">
            <!-- Kelompok 1: Utama & Operasional -->
            <div>
                <div class="text-[11px] uppercase tracking-wider text-white/50 font-bold px-3 mb-1.5">Operasional Utama</div>
                <a href="{{ route('kasir.dashboard') }}" class="{{ $navLink }} {{ request()->routeIs('kasir.dashboard') ? $navActive : '' }}" @if(request()->routeIs('kasir.dashboard')) aria-current="page" @endif>
                    <span class="flex items-center gap-2.5"><i class="fa-solid fa-house w-5 text-center"></i> Dashboard Kasir</span>
                </a>
                <a href="{{ route('kasir.qr.index') }}" class="{{ $navLink }} {{ request()->routeIs('kasir.qr.*') ? $navActive : '' }}" @if(request()->routeIs('kasir.qr.*')) aria-current="page" @endif>
                    <span class="flex items-center gap-2.5"><i class="fa-solid fa-qrcode w-5 text-center"></i> Pesanan QR</span>
                    @if($pendingQrSidebarCount > 0)
                        <span class="bg-danger text-white text-xs font-bold py-0.5 px-2 rounded-full">{{ $pendingQrSidebarCount }}</span>
                    @endif
                </a>
            </div>

            <!-- Kelompok 2: Kelola Menu & Meja -->
            <div>
                <div class="text-[11px] uppercase tracking-wider text-white/50 font-bold px-3 mb-1.5">Manajemen Toko</div>
                <a href="{{ route('kasir.menu.index') }}" class="{{ $navLink }} {{ request()->routeIs('kasir.menu.*') ? $navActive : '' }}" @if(request()->routeIs('kasir.menu.*')) aria-current="page" @endif>
                    <span class="flex items-center gap-2.5"><i class="fa-solid fa-utensils w-5 text-center"></i> Menu &amp; Kategori</span>
                </a>
                <a href="{{ route('kasir.meja.index') }}" class="{{ $navLink }} {{ request()->routeIs('kasir.meja.*') ? $navActive : '' }}" @if(request()->routeIs('kasir.meja.*')) aria-current="page" @endif>
                    <span class="flex items-center gap-2.5"><i class="fa-solid fa-chair w-5 text-center"></i> Manajemen Meja &amp; QR</span>
                </a>
            </div>

            <!-- Kelompok 3: Transaksi & Analitik -->
            <div>
                <div class="text-[11px] uppercase tracking-wider text-white/50 font-bold px-3 mb-1.5">Transaksi &amp; Laporan</div>
                <a href="{{ route('kasir.transaksi.index') }}" class="{{ $navLink }} {{ request()->routeIs('kasir.transaksi.*') ? $navActive : '' }}" @if(request()->routeIs('kasir.transaksi.*')) aria-current="page" @endif>
                    <span class="flex items-center gap-2.5"><i class="fa-solid fa-money-check-dollar w-5 text-center"></i> Transaksi &amp; Riwayat</span>
                    @if($unpaidSidebarCount > 0)
                        <span class="bg-warning text-white text-xs font-bold py-0.5 px-2 rounded-full">{{ $unpaidSidebarCount }}</span>
                    @endif
                </a>
                <a href="{{ route('kasir.laporan.index') }}" class="{{ $navLink }} {{ request()->routeIs('kasir.laporan.*') ? $navActive : '' }}" @if(request()->routeIs('kasir.laporan.*')) aria-current="page" @endif>
                    <span class="flex items-center gap-2.5"><i class="fa-solid fa-chart-line w-5 text-center"></i> Laporan Penjualan</span>
                </a>
            </div>
        </nav>

        <div class="mt-5 pt-4 border-t border-white/10">
            <div class="text-xs text-white/75 mb-2 px-2 flex items-center gap-2">
                <i class="fa-solid fa-user-tie w-5 text-center text-primary-brown"></i>
                <span class="truncate font-medium">{{ Auth::user()->name }}</span>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full text-left bg-transparent border-none text-red-200 cursor-pointer py-2.5 px-3 text-sm font-semibold rounded-lg transition-colors duration-200 hover:bg-red-500/15 hover:text-red-400">
                    <i class="fa-solid fa-right-from-bracket w-5 text-center mr-1.5"></i> Keluar
                </button>
            </form>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-w-0 bg-bg-cream">
        <!-- Mobile Header -->
        <div class="lg:hidden flex items-center justify-between p-4 bg-dark-brown text-white shadow-md z-40">
            <div class="flex items-center gap-3">
                <button id="mobile-menu-btn" type="button" aria-label="Buka menu navigasi" class="text-white hover:text-gray-300 focus:outline-none bg-transparent border-none cursor-pointer">
                    <i class="fa-solid fa-bars text-2xl"></i>
                </button>
                <h1 class="text-lg font-bold m-0 tracking-wide">Panel Kasir Al-Fazza</h1>
            </div>
            @if($pendingQrSidebarCount > 0)
                <a href="{{ route('kasir.qr.index') }}" class="bg-danger text-white text-xs font-bold py-1 px-2.5 rounded-full no-underline">
                    {{ $pendingQrSidebarCount }} QR Baru
                </a>
            @endif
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
