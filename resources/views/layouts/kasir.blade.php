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
    <style>
        @keyframes kasirNotifSlideIn {
            0% { opacity: 0; transform: translateX(28px) scale(0.95); }
            65% { opacity: 1; transform: translateX(-4px) scale(1.01); }
            100% { opacity: 1; transform: translateX(0) scale(1); }
        }
        @keyframes kasirBellRing {
            0%, 100% { transform: rotate(0deg); }
            20% { transform: rotate(18deg); }
            40% { transform: rotate(-16deg); }
            60% { transform: rotate(12deg); }
            80% { transform: rotate(-8deg); }
        }
        @keyframes kasirNotifBar {
            from { width: 100%; }
            to { width: 0%; }
        }
        @keyframes kasirNotifGlow {
            0%, 100% { box-shadow: 0 20px 45px rgba(74, 55, 40, 0.28), 0 0 0 0 rgba(220, 38, 38, 0.35); }
            50% { box-shadow: 0 20px 45px rgba(74, 55, 40, 0.35), 0 0 0 8px rgba(220, 38, 38, 0); }
        }
        .kasir-live-toast {
            animation: kasirNotifSlideIn 0.4s cubic-bezier(0.22, 1, 0.36, 1) forwards, kasirNotifGlow 1.8s ease-in-out infinite;
        }
        .kasir-bell-ring {
            animation: kasirBellRing 0.9s ease-in-out infinite;
        }
        .kasir-toast-bar {
            animation: kasirNotifBar 12s linear forwards;
        }
    </style>
    @stack('scripts')
</head>
<body class="bg-bg-cream text-text-dark">

@php
    $navLink = 'flex items-center justify-between gap-2 text-white/90 no-underline py-2.5 px-3 mb-1 rounded-lg text-sm font-medium transition-colors duration-200 hover:bg-primary-brown hover:text-white';
    $navActive = 'bg-primary-brown text-white font-semibold shadow-sm';
    $pendingQrSidebarCount = \App\Models\Transaction::where('order_type', 'qr')
        ->whereNotIn('order_status', ['selesai', 'ditolak'])
        ->count();
    $activeNonQrSidebarCount = \App\Models\Transaction::where('order_type', 'kasir')
        ->whereIn('order_status', ['diproses', 'siap_disajikan'])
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
                <a href="{{ route('kasir.nonqr.index') }}" class="{{ $navLink }} {{ request()->routeIs('kasir.nonqr.*') ? $navActive : '' }}" @if(request()->routeIs('kasir.nonqr.*')) aria-current="page" @endif>
                    <span class="flex items-center gap-2.5"><i class="fa-solid fa-cash-register w-5 text-center"></i> Pesanan non QR</span>
                    @if($activeNonQrSidebarCount > 0)
                        <span class="bg-warning text-white text-xs font-bold py-0.5 px-2 rounded-full">{{ $activeNonQrSidebarCount }}</span>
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
                    <span class="flex items-center gap-2.5"><i class="fa-solid fa-money-check-dollar w-5 text-center"></i> Riwayat Transaksi</span>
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
            overlay.classList.toggle('hidden');
        });

        // Live Notifikasi Pesanan QR Masuk untuk Kasir
        const checkNewUrl = @json(route('kasir.qr.checkNew'));
        const qrIndexUrl = @json(route('kasir.qr.index'));
        const isOnQrPage = @json(request()->routeIs('kasir.qr.*'));
        const LAST_ID_KEY = 'alfazza_kasir_last_qr_id';
        let kasirAudioCtx = null;

        function unlockKasirAudio() {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                if (!kasirAudioCtx) kasirAudioCtx = new AudioCtx();
                if (kasirAudioCtx.state === 'suspended') kasirAudioCtx.resume().catch(() => {});
            } catch (_) {}
        }
        document.addEventListener('pointerdown', unlockKasirAudio, { once: true });
        document.addEventListener('keydown', unlockKasirAudio, { once: true });

        let lastKasirSoundAt = 0;

        function playKasirPaymentSuccessSound() {
            const nowMs = Date.now();
            if (nowMs - lastKasirSoundAt < 900) return;
            lastKasirSoundAt = nowMs;

            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                if (!kasirAudioCtx) kasirAudioCtx = new AudioCtx();
                if (kasirAudioCtx.state === 'suspended') kasirAudioCtx.resume().catch(() => {});
                const ctx = kasirAudioCtx;
                const now = ctx.currentTime;
                const comp = ctx.createDynamicsCompressor();
                comp.connect(ctx.destination);

                // Suara khas "Ka-Ching!" penuh & lantang untuk pembayaran digital lunas
                [
                    { freq: 783.99, delay: 0.00, dur: 0.20, type: 'triangle', vol: 0.90 },
                    { freq: 987.77, delay: 0.08, dur: 0.24, type: 'triangle', vol: 0.92 },
                    { freq: 1174.66, delay: 0.16, dur: 0.55, type: 'triangle', vol: 0.95 },
                    { freq: 1567.98, delay: 0.16, dur: 0.60, type: 'triangle', vol: 0.85 },
                    { freq: 2349.32, delay: 0.18, dur: 0.45, type: 'sine', vol: 0.45 }
                ].forEach((n) => {
                    const t = now + n.delay;
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = n.type;
                    osc.frequency.setValueAtTime(n.freq, t);
                    gain.gain.setValueAtTime(0.001, t);
                    gain.gain.linearRampToValueAtTime(n.vol, t + 0.01);
                    gain.gain.exponentialRampToValueAtTime(0.001, t + n.dur);
                    osc.connect(gain);
                    gain.connect(comp);
                    osc.start(t);
                    osc.stop(t + n.dur + 0.02);
                });
            } catch (_) {}
        }

        function playKasirOrderBell() {
            const nowMs = Date.now();
            if (nowMs - lastKasirSoundAt < 900) return;
            lastKasirSoundAt = nowMs;

            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                if (!kasirAudioCtx) kasirAudioCtx = new AudioCtx();
                if (kasirAudioCtx.state === 'suspended') kasirAudioCtx.resume().catch(() => {});
                const ctx = kasirAudioCtx;
                const now = ctx.currentTime;
                const comp = ctx.createDynamicsCompressor();
                comp.connect(ctx.destination);

                [0, 0.65].forEach((offset) => {
                    [587.33, 880.0, 1174.66].forEach((freq, i) => {
                        const t = now + offset + i * 0.11;
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'triangle';
                        osc.frequency.setValueAtTime(freq, t);
                        gain.gain.setValueAtTime(0.001, t);
                        gain.gain.linearRampToValueAtTime(0.9, t + 0.015);
                        gain.gain.exponentialRampToValueAtTime(0.001, t + 0.42);
                        osc.connect(gain);
                        gain.connect(comp);
                        osc.start(t);
                        osc.stop(t + 0.44);
                    });
                });
            } catch (_) {}
        }

        function escHtml(str) {
            const d = document.createElement('div');
            d.textContent = str ?? '';
            return d.innerHTML;
        }

        let activePopupOrderIds = new Set();

        function closeKasirNewOrderPopup() {
            const existing = document.getElementById('kasir-new-qr-toast');
            if (existing) existing.remove();
            activePopupOrderIds.clear();
        }

        function renderKasirNewOrderNotif(orders, shouldRing = false) {
            if (!Array.isArray(orders) || orders.length === 0) {
                closeKasirNewOrderPopup();
                return;
            }

            // Urutkan dari yang paling lama (id terkecil) dan pastikan tanpa duplikat
            const uniqueMap = new Map();
            orders.forEach(o => {
                if (o && o.id && !uniqueMap.has(o.id)) {
                    uniqueMap.set(o.id, o);
                }
            });
            const sorted = Array.from(uniqueMap.values()).sort((a, b) => a.id - b.id);
            if (sorted.length === 0) {
                closeKasirNewOrderPopup();
                return;
            }

            let toast = document.getElementById('kasir-new-qr-toast');
            const isNewPopup = !toast;
            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'kasir-new-qr-toast';
                toast.className = 'kasir-live-toast fixed top-5 right-5 z-[9999] w-[94vw] max-w-md bg-white rounded-2xl border-2 border-[#4a3728] overflow-hidden';
                document.body.appendChild(toast);
            }

            const headerTitle = sorted.length === 1
                ? 'Pesanan QR Baru Masuk!'
                : `${sorted.length} Pesanan QR Baru Masuk!`;

            let bodyHtml = '';
            if (sorted.length === 1) {
                const order = sorted[0];
                bodyHtml = `
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <div class="font-extrabold text-lg text-[#4a3728] tracking-wide">
                            Kode: ${escHtml(order.short_code)}
                        </div>
                        <span class="bg-bg-cream border border-primary-brown text-[#4a3728] text-xs font-extrabold py-0.5 px-2.5 rounded-full whitespace-nowrap">
                            <i class="fa-solid fa-chair mr-1"></i>${escHtml(order.table_number)}
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2 text-sm mb-1.5">
                        <span class="text-text-medium font-semibold truncate">${escHtml(order.customer_name)}</span>
                        <strong class="text-danger text-base font-extrabold whitespace-nowrap">${escHtml(order.total_formatted)}</strong>
                    </div>
                    ${order.created_time ? `<div class="text-xs text-text-light mb-2.5 flex items-center gap-1.5"><i class="fa-regular fa-clock text-primary-brown"></i><span>Masuk: <strong>${escHtml(order.created_time)}</strong></span></div>` : ''}
                    ${order.items_summary ? `<div class="text-sm font-bold text-text-dark bg-bg-cream border border-primary-brown/30 px-3 py-2 rounded-lg mb-3 leading-snug"><i class="fa-solid fa-bag-shopping text-primary-brown mr-1.5"></i>${escHtml(order.items_summary)}</div>` : ''}
                    <a href="${escHtml(order.url)}" class="w-full bg-success hover:bg-green-700 text-white border-none py-2.5 px-4 rounded-xl text-sm font-extrabold cursor-pointer transition shadow-sm flex items-center justify-center no-underline">
                        <span>Lihat Pesanan</span>
                    </a>
                `;
            } else {
                const visibleRows = sorted.slice(0, 3);
                const remaining = sorted.length - visibleRows.length;
                const rowsHtml = visibleRows.map(order => `
                    <a href="${escHtml(order.url)}" class="flex items-center justify-between gap-2 py-2.5 px-3 rounded-xl bg-bg-cream/80 hover:bg-bg-cream border border-primary-brown/25 transition no-underline text-text-dark">
                        <div class="min-w-0">
                            <div class="font-extrabold text-sm text-[#4a3728] truncate">
                                ${escHtml(order.short_code)} &middot; ${escHtml(order.table_number)}
                            </div>
                            <div class="text-xs text-text-light flex items-center gap-1 mt-0.5">
                                <i class="fa-regular fa-clock text-[11px] text-primary-brown"></i>
                                <span>${escHtml(order.time_short)}</span>
                            </div>
                        </div>
                        <div class="text-right shrink-0 flex items-center gap-2">
                            <strong class="text-danger text-sm font-extrabold whitespace-nowrap">${escHtml(order.total_formatted)}</strong>
                            <i class="fa-solid fa-chevron-right text-[11px] text-primary-brown"></i>
                        </div>
                    </a>
                `).join('');

                bodyHtml = `
                    <div class="space-y-2 mb-3">
                        ${rowsHtml}
                    </div>
                    ${remaining > 0 ? `<div class="text-center text-xs font-bold text-text-medium mb-3">+${remaining} pesanan lainnya</div>` : ''}
                    <a href="${escHtml(qrIndexUrl)}" class="w-full bg-success hover:bg-green-700 text-white border-none py-2.5 px-4 rounded-xl text-sm font-extrabold cursor-pointer transition shadow-sm flex items-center justify-center no-underline">
                        <span>Lihat Semua Pesanan</span>
                    </a>
                `;
            }

            toast.innerHTML = `
                <div class="bg-[#4a3728] text-white px-4 py-3 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="relative inline-flex items-center justify-center w-8 h-8 rounded-full bg-danger text-white shadow-sm">
                            <span class="absolute inset-0 rounded-full bg-danger animate-ping opacity-60"></span>
                            <i class="fa-solid fa-bell text-sm kasir-bell-ring relative"></i>
                        </span>
                        <span class="font-extrabold text-xs tracking-wider uppercase">${headerTitle}</span>
                    </div>
                    <button type="button" id="kasir-toast-close-btn" aria-label="Tutup" class="bg-white/15 hover:bg-white/25 border-none text-white w-7 h-7 rounded-full inline-flex items-center justify-center cursor-pointer transition text-xs">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <div class="p-4">
                    ${bodyHtml}
                </div>
            `;

            toast.querySelector('#kasir-toast-close-btn')?.addEventListener('click', closeKasirNewOrderPopup);

            if (shouldRing || isNewPopup) {
                playKasirOrderBell();
            }
        }

        const PAID_DIGITAL_KEY = 'alfazza_kasir_seen_paid_digital_ids';
        const trxIndexUrl = @json(route('kasir.transaksi.index', ['tab' => 'success']));
        let activePaidPopupMap = new Map();

        function closeKasirDigitalPaidPopup() {
            const existing = document.getElementById('kasir-paid-digital-toast');
            if (existing) existing.remove();
            activePaidPopupMap.clear();
        }

        function renderKasirDigitalPaidNotif(shouldPlaySound = false) {
            const list = Array.from(activePaidPopupMap.values()).sort((a, b) => a.id - b.id);
            if (list.length === 0) {
                closeKasirDigitalPaidPopup();
                return;
            }

            let toast = document.getElementById('kasir-paid-digital-toast');
            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'kasir-paid-digital-toast';
                toast.className = 'kasir-live-toast fixed bottom-5 right-5 z-[9998] w-[94vw] max-w-md bg-white rounded-2xl border-2 border-success shadow-2xl overflow-hidden';
                document.body.appendChild(toast);
            }

            const headerTitle = list.length === 1
                ? 'Pembayaran Digital Lunas!'
                : `${list.length} Pembayaran Digital Lunas!`;

            let bodyHtml = '';
            if (list.length === 1) {
                const order = list[0];
                bodyHtml = `
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <div class="font-extrabold text-base text-[#4a3728]">Kode: ${escHtml(order.short_code)}</div>
                        <span class="bg-green-50 border border-success/40 text-success text-xs font-extrabold py-0.5 px-2.5 rounded-full whitespace-nowrap">
                            ${escHtml(order.table_number)}
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2 text-sm mb-1.5">
                        <span class="text-text-medium font-semibold truncate">${escHtml(order.customer_name)}</span>
                        <strong class="text-success text-base font-extrabold whitespace-nowrap">${escHtml(order.total_formatted)}</strong>
                    </div>
                    <div class="text-xs text-text-light mb-3 flex items-center gap-1.5">
                        <i class="fa-solid fa-qrcode text-success"></i>
                        <span>${escHtml(order.payment_method)} &middot; Lunas pukul <strong>${escHtml(order.paid_time)}</strong></span>
                    </div>
                    <a href="${escHtml(order.url)}" class="w-full bg-[#4a3728] hover:bg-[#3a2a1e] text-white border-none py-2 px-4 rounded-xl text-xs font-extrabold cursor-pointer transition shadow-sm flex items-center justify-center no-underline">
                        <span>Lihat Pesanan</span>
                    </a>
                `;
            } else {
                const visibleRows = list.slice(0, 3);
                const remaining = list.length - visibleRows.length;
                const rowsHtml = visibleRows.map(order => `
                    <a href="${escHtml(order.url)}" class="flex items-center justify-between gap-2 py-2 px-3 rounded-xl bg-green-50/70 hover:bg-green-50 border border-success/25 transition no-underline text-text-dark">
                        <div class="min-w-0">
                            <div class="font-extrabold text-sm text-[#4a3728] truncate">
                                ${escHtml(order.short_code)} &middot; ${escHtml(order.table_number)}
                            </div>
                            <div class="text-xs text-text-light flex items-center gap-1 mt-0.5">
                                <i class="fa-solid fa-qrcode text-[10px] text-success"></i>
                                <span>Lunas ${escHtml(order.paid_time)}</span>
                            </div>
                        </div>
                        <div class="text-right shrink-0 flex items-center gap-2">
                            <strong class="text-success text-sm font-extrabold whitespace-nowrap">${escHtml(order.total_formatted)}</strong>
                            <i class="fa-solid fa-chevron-right text-[11px] text-success"></i>
                        </div>
                    </a>
                `).join('');

                bodyHtml = `
                    <div class="space-y-2 mb-3">
                        ${rowsHtml}
                    </div>
                    ${remaining > 0 ? `<div class="text-center text-xs font-bold text-text-medium mb-3">+${remaining} pembayaran lainnya</div>` : ''}
                    <a href="${escHtml(trxIndexUrl)}" class="w-full bg-[#4a3728] hover:bg-[#3a2a1e] text-white border-none py-2 px-4 rounded-xl text-xs font-extrabold cursor-pointer transition shadow-sm flex items-center justify-center no-underline">
                        <span>Lihat Semua Transaksi</span>
                    </a>
                `;
            }

            toast.innerHTML = `
                <div class="bg-success text-white px-4 py-2.5 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-base"></i>
                        <span class="font-extrabold text-xs tracking-wider uppercase">${headerTitle}</span>
                    </div>
                    <button type="button" id="kasir-paid-close-btn" aria-label="Tutup" class="bg-white/15 hover:bg-white/25 border-none text-white w-7 h-7 rounded-full inline-flex items-center justify-center cursor-pointer transition text-xs">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <div class="p-4">
                    ${bodyHtml}
                </div>
            `;

            toast.querySelector('#kasir-paid-close-btn')?.addEventListener('click', closeKasirDigitalPaidPopup);

            if (shouldPlaySound) {
                playKasirPaymentSuccessSound();
            }
        }

        let isPollingKasir = false;

        async function pollNewQrOrders(isInitial = false) {
            if (isPollingKasir) return;
            isPollingKasir = true;
            try {
                const res = await fetch(checkNewUrl, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                const latestId = Number(data.latest_id || 0);
                const serverOrders = Array.isArray(data.orders) ? data.orders : [];
                const paidDigitalOrders = Array.isArray(data.paid_digital_orders) ? data.paid_digital_orders : [];

                // 1. Cek notifikasi pembayaran digital lunas (mendukung banyak pembayaran bersamaan tanpa tumpang tindih)
                const seenPaidRaw = sessionStorage.getItem(PAID_DIGITAL_KEY);
                if (seenPaidRaw === null) {
                    sessionStorage.setItem(PAID_DIGITAL_KEY, JSON.stringify(paidDigitalOrders.map(o => o.id)));
                } else {
                    let seenPaidIds = [];
                    try { seenPaidIds = JSON.parse(seenPaidRaw) || []; } catch (_) { seenPaidIds = []; }
                    const seenSet = new Set(seenPaidIds);
                    const newlyPaid = paidDigitalOrders.filter(o => !seenSet.has(o.id));
                    if (!isInitial && newlyPaid.length > 0) {
                        newlyPaid.forEach(o => {
                            seenSet.add(o.id);
                            activePaidPopupMap.set(o.id, o);
                            activePopupOrderIds.delete(o.id);
                        });
                        sessionStorage.setItem(PAID_DIGITAL_KEY, JSON.stringify(Array.from(seenSet)));
                        renderKasirDigitalPaidNotif(true);

                        // Jika sedang berada di halaman Pesanan QR / Transaksi, perbarui tabel secara in-place
                        // agar tombol "Verifikasi Pembayaran" & "Tolak" langsung hilang tanpa menutup popup lunas
                        if (window.location.pathname.includes('/kasir/pesanan-qr') || window.location.pathname.includes('/kasir/transaksi')) {
                            fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                                .then(r => r.ok ? r.text() : null)
                                .then(html => {
                                    if (!html) return;
                                    const doc = new DOMParser().parseFromString(html, 'text/html');
                                    const nextTbody = doc.querySelector('table tbody');
                                    const currTbody = document.querySelector('table tbody');
                                    if (nextTbody && currTbody) {
                                        currTbody.innerHTML = nextTbody.innerHTML;
                                    }
                                })
                                .catch(() => {});
                        }
                    }
                }

                // 2. Cek notifikasi pesanan QR baru masuk
                const storedRaw = sessionStorage.getItem(LAST_ID_KEY);

                if (storedRaw === null) {
                    sessionStorage.setItem(LAST_ID_KEY, String(latestId));
                    return;
                }

                const lastId = Number(storedRaw);
                const popupOpen = Boolean(document.getElementById('kasir-new-qr-toast'));
                const hasNewArrival = !isInitial && latestId > lastId;

                if (hasNewArrival) {
                    serverOrders.forEach(o => {
                        if (o.id > lastId) {
                            activePopupOrderIds.add(o.id);
                        }
                    });
                    sessionStorage.setItem(LAST_ID_KEY, String(latestId));
                } else if (latestId > lastId) {
                    sessionStorage.setItem(LAST_ID_KEY, String(latestId));
                }

                if (popupOpen || hasNewArrival) {
                    // Hanya pertahankan pesanan yang masih berstatus 'baru' dan belum dibayar digital
                    const paidIdsSet = new Set(paidDigitalOrders.map(o => o.id));
                    const activeOrders = serverOrders.filter(o => activePopupOrderIds.has(o.id) && !paidIdsSet.has(o.id));
                    activePopupOrderIds = new Set(activeOrders.map(o => o.id));
                    renderKasirNewOrderNotif(activeOrders, hasNewArrival);
                }
            } catch (_) {
                // Abaikan sementara jika jaringan terputus
            } finally {
                isPollingKasir = false;
            }
        }

        pollNewQrOrders(true);
        setInterval(() => pollNewQrOrders(false), 2000);
    });
</script>
</body>
</html>
