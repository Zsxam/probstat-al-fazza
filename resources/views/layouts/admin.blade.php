<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - Admin Al-Fazza</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/logo.png') }}">
    {{-- <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}"> --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        @keyframes adminNotifSlideIn {
            0% { opacity: 0; transform: translateX(28px) scale(0.95); }
            65% { opacity: 1; transform: translateX(-4px) scale(1.01); }
            100% { opacity: 1; transform: translateX(0) scale(1); }
        }
        @keyframes adminBellRing {
            0%, 100% { transform: rotate(0deg); }
            20% { transform: rotate(18deg); }
            40% { transform: rotate(-16deg); }
            60% { transform: rotate(12deg); }
            80% { transform: rotate(-8deg); }
        }
        @keyframes adminNotifGlow {
            0%, 100% { box-shadow: 0 20px 45px rgba(74, 55, 40, 0.28), 0 0 0 0 rgba(220, 38, 38, 0.35); }
            50% { box-shadow: 0 20px 45px rgba(74, 55, 40, 0.35), 0 0 0 8px rgba(220, 38, 38, 0); }
        }
        .admin-live-toast {
            animation: adminNotifSlideIn 0.4s cubic-bezier(0.22, 1, 0.36, 1) forwards, adminNotifGlow 1.8s ease-in-out infinite;
        }
        .admin-bell-ring {
            animation: adminBellRing 0.9s ease-in-out infinite;
        }
    </style>

    @stack('scripts')
</head>
<body>

<div class="flex h-screen font-sans overflow-hidden relative">
    <!-- Sidebar -->
    <div id="admin-sidebar" class="w-64 bg-dark-brown text-white p-5 flex flex-col shrink-0 fixed inset-y-0 left-0 transform -translate-x-full lg:relative lg:translate-x-0 transition duration-200 ease-in-out z-50">
        <div class="text-center pt-2.5">
            <img loading="lazy" src="{{ asset('assets/img/footer-logo.png') }}" alt="Al-Fazza Bakery" class="mx-auto max-w-full h-32 mb-2.5">
        </div>
        <h2 class="text-center mt-4 mb-6 tracking-[0.5px] border-b border-white/10 pb-4 text-2xl">Admin Panel</h2>
        
        <a href="{{ route('admin.dashboard') }}" class="block text-white no-underline p-3 mb-2.5 rounded transition-colors duration-300 hover:bg-primary-brown {{ request()->routeIs('admin.dashboard') ? 'bg-primary-brown' : '' }}">
            <i class="fa-solid fa-house w-6"></i> Dashboard
        </a>
        <a href="{{ route('admin.pesanan.index') }}" class="block text-white no-underline p-3 mb-2.5 rounded transition-colors duration-300 hover:bg-primary-brown {{ request()->routeIs('admin.pesanan.*') ? 'bg-primary-brown' : '' }}">
            <i class="fa-solid fa-clipboard-list w-6"></i> Kelola Pesanan
        </a>
        <a href="{{ route('admin.produk.index') }}" class="block text-white no-underline p-3 mb-2.5 rounded transition-colors duration-300 hover:bg-primary-brown {{ request()->routeIs('admin.produk.*') ? 'bg-primary-brown' : '' }}">
            <i class="fa-solid fa-bread-slice w-6"></i> Kelola Produk
        </a>
        <a href="{{ route('admin.stok.index') }}" class="block text-white no-underline p-3 mb-2.5 rounded transition-colors duration-300 hover:bg-primary-brown {{ request()->routeIs('admin.stok.*') ? 'bg-primary-brown' : '' }}">
            <i class="fa-solid fa-boxes-stacked w-6"></i> Kelola Stok
        </a>
        <a href="{{ route('admin.kurir.index') }}" class="block text-white no-underline p-3 mb-2.5 rounded transition-colors duration-300 hover:bg-primary-brown {{ request()->routeIs('admin.kurir.*') ? 'bg-primary-brown' : '' }}">
            <i class="fa-solid fa-motorcycle w-6"></i> Kelola Kurir
        </a>
        <a href="{{ route('admin.laporan.index') }}" class="block text-white no-underline p-3 mb-2.5 rounded transition-colors duration-300 hover:bg-primary-brown {{ request()->routeIs('admin.laporan.*') ? 'bg-primary-brown' : '' }}">
            <i class="fa-solid fa-chart-line w-6"></i> Laporan Keuangan
        </a>

        
        <br>
        <form action="{{ route('logout') }}" method="POST" >
            @csrf
            <button type="submit" class="w-full text-left bg-transparent border-none text-red-200 cursor-pointer p-3 text-base rounded transition-colors duration-300 hover:bg-red-500/10 hover:text-red-500"><i class="fa-solid fa-right-from-bracket w-6"></i> Keluar</button>
        </form>
    </div>

    <div class="flex-1 flex flex-col min-w-0 bg-bg-cream">
        <!-- Mobile Header -->
        <div class="lg:hidden flex flex-row-reverse items-center justify-end p-4 bg-dark-brown text-white shadow-md z-40">
            <h1 class="text-xl font-bold m-0 ml-4 tracking-wide">Admin Panel</h1>
            <button id="mobile-menu-btn" class="text-white hover:text-gray-300 focus:outline-none">
                <i class="fa-solid fa-bars text-2xl"></i>
            </button>
        </div>

        <!-- Overlay -->
        <div id="sidebar-overlay" class="fixed inset-0 bg-black/50 z-40 hidden lg:hidden"></div>

        <div class="flex-1 p-5 md:p-8 overflow-y-auto">
            @yield('content')
        </div>
    </div>
</div>

<script src="{{ asset('assets/js/script.js') }}?v={{ time() }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const btn = document.getElementById('mobile-menu-btn');
        const sidebar = document.getElementById('admin-sidebar');
        const overlay = document.getElementById('sidebar-overlay');

        if(btn) {
            btn.addEventListener('click', () => {
                sidebar.classList.toggle('-translate-x-full');
                overlay.classList.toggle('hidden');
            });
        }
        
        if(overlay) {
            overlay.addEventListener('click', () => {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
            });
        }

        // Live Notifikasi Pesanan Baru Masuk untuk Admin (gaya sama seperti Panel Kasir)
        const checkNewUrl = @json(route('admin.pesanan.checkNew'));
        const pesananIndexUrl = @json(route('admin.pesanan.index'));
        const SEEN_ADMIN_ORDERS_KEY = 'alfazza_admin_seen_order_ids';
        let adminAudioCtx = null;
        let lastAdminSoundAt = 0;
        let activeAdminPopupIds = new Set();
        let isPollingAdmin = false;

        function unlockAdminAudio() {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                if (!adminAudioCtx) adminAudioCtx = new AudioCtx();
                if (adminAudioCtx.state === 'suspended') adminAudioCtx.resume().catch(() => {});
            } catch (_) {}
        }
        ['pointerdown', 'touchend', 'click', 'keydown'].forEach((ev) => {
            document.addEventListener(ev, unlockAdminAudio, { passive: true });
        });

        async function playAdminOrderBell() {
            const nowMs = Date.now();
            if (nowMs - lastAdminSoundAt < 900) return;
            lastAdminSoundAt = nowMs;

            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                if (!adminAudioCtx) adminAudioCtx = new AudioCtx();
                if (adminAudioCtx.state === 'suspended') {
                    try { await adminAudioCtx.resume(); } catch (_) {}
                }
                const ctx = adminAudioCtx;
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
                        gain.gain.linearRampToValueAtTime(0.92, t + 0.015);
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

        function closeAdminNewOrderPopup() {
            const existing = document.getElementById('admin-new-order-toast');
            if (existing) existing.remove();
            activeAdminPopupIds.clear();
        }

        function renderAdminNewOrderNotif(orders, shouldRing = false) {
            if (!Array.isArray(orders) || orders.length === 0) {
                closeAdminNewOrderPopup();
                return;
            }

            const uniqueMap = new Map();
            orders.forEach(o => {
                if (o && o.id && !uniqueMap.has(o.id)) {
                    uniqueMap.set(o.id, o);
                }
            });
            const sorted = Array.from(uniqueMap.values()).sort((a, b) => a.id - b.id);
            if (sorted.length === 0) {
                closeAdminNewOrderPopup();
                return;
            }

            let toast = document.getElementById('admin-new-order-toast');
            const isNewPopup = !toast;
            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'admin-new-order-toast';
                toast.className = 'admin-live-toast fixed top-5 right-5 z-[9999] w-[94vw] max-w-md bg-white rounded-2xl border-2 border-[#4a3728] overflow-hidden';
                document.body.appendChild(toast);
            }

            const headerTitle = sorted.length === 1
                ? 'Pesanan Baru Masuk!'
                : `${sorted.length} Pesanan Baru Masuk!`;

            let bodyHtml = '';
            if (sorted.length === 1) {
                const order = sorted[0];
                bodyHtml = `
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <div class="font-extrabold text-base sm:text-lg text-[#4a3728] truncate">
                            ${escHtml(order.customer_name)}
                        </div>
                        <span class="bg-bg-cream border border-primary-brown text-[#4a3728] text-xs font-extrabold py-0.5 px-2.5 rounded-full whitespace-nowrap">
                            ${escHtml(order.type_label)}
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2 text-xs sm:text-sm mb-1.5">
                        <span class="text-text-light font-mono truncate">${escHtml(order.invoice_number)}</span>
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
                                ${escHtml(order.customer_name)} &middot; ${escHtml(order.type_label)}
                            </div>
                            <div class="text-xs text-text-light flex items-center gap-1 mt-0.5">
                                <i class="fa-regular fa-clock text-[11px] text-primary-brown"></i>
                                <span class="font-mono">${escHtml(order.invoice_number)}</span> &middot; <span>${escHtml(order.time_short)}</span>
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
                    <a href="${escHtml(pesananIndexUrl)}" class="w-full bg-success hover:bg-green-700 text-white border-none py-2.5 px-4 rounded-xl text-sm font-extrabold cursor-pointer transition shadow-sm flex items-center justify-center no-underline">
                        <span>Lihat Semua Pesanan</span>
                    </a>
                `;
            }

            toast.innerHTML = `
                <div class="bg-[#4a3728] text-white px-4 py-3 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="relative inline-flex items-center justify-center w-8 h-8 rounded-full bg-danger text-white shadow-sm">
                            <span class="absolute inset-0 rounded-full bg-danger animate-ping opacity-60"></span>
                            <i class="fa-solid fa-bell text-sm admin-bell-ring relative"></i>
                        </span>
                        <span class="font-extrabold text-xs tracking-wider uppercase">${headerTitle}</span>
                    </div>
                    <button type="button" id="admin-toast-close-btn" aria-label="Tutup" class="bg-white/15 hover:bg-white/25 border-none text-white w-7 h-7 rounded-full inline-flex items-center justify-center cursor-pointer transition text-xs">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <div class="p-4">
                    ${bodyHtml}
                </div>
            `;

            toast.querySelector('#admin-toast-close-btn')?.addEventListener('click', closeAdminNewOrderPopup);

            if (shouldRing || isNewPopup) {
                playAdminOrderBell();
            }
        }

        async function pollNewAdminOrders(isInitial = false) {
            if (isPollingAdmin) return;
            isPollingAdmin = true;
            try {
                const res = await fetch(checkNewUrl, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                const serverOrders = Array.isArray(data.orders) ? data.orders : [];

                const seenRaw = sessionStorage.getItem(SEEN_ADMIN_ORDERS_KEY);
                if (seenRaw === null) {
                    sessionStorage.setItem(SEEN_ADMIN_ORDERS_KEY, JSON.stringify(serverOrders.map(o => o.id)));
                    return;
                }

                let seenIds = [];
                try { seenIds = JSON.parse(seenRaw) || []; } catch (_) { seenIds = []; }
                const seenSet = new Set(seenIds);
                const newlyArrived = serverOrders.filter(o => !seenSet.has(o.id));
                const popupOpen = Boolean(document.getElementById('admin-new-order-toast'));

                if (!isInitial && newlyArrived.length > 0) {
                    newlyArrived.forEach(o => {
                        seenSet.add(o.id);
                        activeAdminPopupIds.add(o.id);
                    });
                    sessionStorage.setItem(SEEN_ADMIN_ORDERS_KEY, JSON.stringify(Array.from(seenSet)));

                    // Jika sedang membuka halaman Kelola Pesanan, perbarui isi tabel secara otomatis
                    if (window.location.pathname.includes('/admin/pesanan')) {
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

                if (popupOpen || (!isInitial && newlyArrived.length > 0)) {
                    const activeOrders = serverOrders.filter(o => activeAdminPopupIds.has(o.id));
                    activeAdminPopupIds = new Set(activeOrders.map(o => o.id));
                    renderAdminNewOrderNotif(activeOrders, newlyArrived.length > 0);
                }
            } catch (_) {
                // Abaikan sementara jika koneksi terputus
            } finally {
                isPollingAdmin = false;
            }
        }

        pollNewAdminOrders(true);
        setInterval(() => pollNewAdminOrders(false), 2000);
    });
</script>
</body>
</html>