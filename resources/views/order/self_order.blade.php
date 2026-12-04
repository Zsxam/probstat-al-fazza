<!DOCTYPE html>
<html lang="id">
<head>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Pemesanan {{ $tableNumber }} - AL-FAZZA BAKERY</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/logo.png') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script type="text/javascript"
            src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
            data-client-key="{{ config('midtrans.client_key') }}"></script>
    <style>
        @keyframes qrCardPop {
            0% { transform: scale(1); }
            35% { transform: scale(0.95); }
            70% { transform: scale(1.02); }
            100% { transform: scale(1); }
        }
        @keyframes qrFloatPlusOne {
            0% { opacity: 0; transform: translate(-50%, 6px) scale(0.75); }
            20% { opacity: 1; transform: translate(-50%, -6px) scale(1.08); }
            100% { opacity: 0; transform: translate(-50%, -38px) scale(0.95); }
        }
        @keyframes qrCartBounce {
            0% { transform: scale(1); }
            45% { transform: scale(1.035); }
            100% { transform: scale(1); }
        }
        @keyframes qrBadgePop {
            0% { transform: scale(1); }
            40% { transform: scale(1.45); }
            100% { transform: scale(1); }
        }
        @keyframes qrCartRipple {
            0% { transform: scale(0.9); opacity: 0.75; }
            100% { transform: scale(1.85); opacity: 0; }
        }
        @keyframes qrItemHighlight {
            0% { background-color: rgba(166, 123, 91, 0.24); transform: translateX(10px); }
            100% { background-color: transparent; transform: translateX(0); }
        }
        @keyframes qrToastIn {
            0% { opacity: 0; transform: translate(-50%, 16px) scale(0.92); }
            100% { opacity: 1; transform: translate(-50%, 0) scale(1); }
        }
        .qr-card-pop {
            animation: qrCardPop 340ms cubic-bezier(0.22, 1, 0.36, 1);
            border-color: var(--color-primary-brown, #a67b5b) !important;
            box-shadow: 0 0 0 4px rgba(166, 123, 91, 0.22);
        }
        .qr-plus-one {
            position: absolute;
            top: 38%;
            left: 50%;
            z-index: 25;
            pointer-events: none;
            animation: qrFloatPlusOne 700ms cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }
        .qr-cart-bounce {
            animation: qrCartBounce 480ms cubic-bezier(0.22, 1, 0.36, 1);
        }
        .qr-badge-pop {
            animation: qrBadgePop 360ms cubic-bezier(0.22, 1, 0.36, 1);
        }
        .qr-cart-ripple {
            position: absolute;
            inset: 0;
            border-radius: 12px;
            border: 3px solid rgba(166, 123, 91, 0.85);
            pointer-events: none;
            animation: qrCartRipple 560ms ease-out forwards;
        }
        .qr-item-flash {
            animation: qrItemHighlight 650ms cubic-bezier(0.22, 1, 0.36, 1);
            border-radius: 8px;
        }
        .qr-flying-thumb {
            position: fixed;
            z-index: 2500;
            pointer-events: none;
            border-radius: 9999px;
            object-fit: cover;
            border: 3px solid #ffffff;
            box-shadow: 0 12px 24px rgba(60, 42, 33, 0.32);
            will-change: transform, opacity;
        }
        .qr-mini-toast {
            position: fixed;
            bottom: var(--qr-toast-bottom, calc(74px + env(safe-area-inset-bottom, 0px)));
            left: 50%;
            transform: translateX(-50%);
            z-index: 2400;
            pointer-events: none;
            animation: qrToastIn 260ms cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }
        @media (min-width: 768px) {
            .qr-mini-toast {
                bottom: 24px;
                left: 33%;
            }
        }
        #qr-product-grid {
            padding-bottom: var(--qr-list-pad, calc(24px + env(safe-area-inset-bottom, 0px)));
            transition: padding-bottom 200ms ease;
        }
        #fab-qr-cart {
            bottom: calc(14px + env(safe-area-inset-bottom, 0px));
        }
        @media (min-width: 768px) {
            #qr-product-grid {
                padding-bottom: 20px;
            }
        }
        .qr-slide-track {
            scrollbar-width: none;
            -ms-overflow-style: none;
            -webkit-overflow-scrolling: touch;
        }
        .qr-slide-track::-webkit-scrollbar {
            display: none;
        }
    </style>
</head>
<body class="bg-bg-gray flex flex-col h-[100dvh] overflow-hidden">

    <header class="bg-dark-brown text-white py-4 px-5 flex justify-between items-center shadow-[0_2px_10px_rgba(0,0,0,0.1)] z-10">
        <div class="flex items-center gap-3">
            <img src="{{ asset('assets/img/logo.png') }}" alt="AL-FAZZA BAKERY" class="w-9 h-9 rounded-full object-cover bg-white p-0.5">
            <div>
                <h2 class="m-0 text-lg md:text-2xl tracking-wide font-bold leading-tight">
                    <i class="fa-solid fa-qrcode text-primary-brown"></i> {{ $tableNumber }}
                </h2>
                <p class="m-0 text-[11px] md:text-xs text-white/80 font-semibold tracking-wider">AL-FAZZA BAKERY • QR SELF-ORDERING</p>
            </div>
        </div>
    </header>

    <div class="flex flex-1 overflow-hidden relative">
        <!-- Katalog Produk -->
        <div id="qr-catalog-scroll" class="flex-[2] px-3 sm:px-5 pt-0 overflow-y-auto bg-bg-cream w-full">
            <div id="qr-search-sticky" class="sticky top-0 z-20 -mx-3 sm:-mx-5 px-3 sm:px-5 pt-3 pb-2.5 sm:pt-4 sm:pb-3 mb-3 bg-bg-cream transition-all duration-200">
                <div class="relative flex items-center">
                    <i class="fa-solid fa-magnifying-glass absolute left-4 text-primary-brown pointer-events-none text-sm"></i>
                    <input type="text" id="qr-search-input" class="w-full py-2.5 sm:py-3 pl-10 pr-10 border border-border-medium rounded-xl text-sm sm:text-base outline-none transition duration-200 bg-white focus:border-primary-brown focus:ring-2 focus:ring-primary-brown/20 shadow-xs" placeholder="Cari roti atau kue...">
                    <button type="button" id="qr-search-clear" aria-label="Hapus pencarian" class="hidden absolute right-3 w-7 h-7 rounded-full bg-bg-cream text-text-medium hover:bg-border-light hover:text-dark-brown items-center justify-center border-none cursor-pointer transition">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-[repeat(auto-fill,minmax(175px,1fr))] gap-3 sm:gap-4" id="qr-product-grid">
                @foreach($products as $p)
                <div class="qr-card relative bg-white rounded-xl overflow-hidden shadow-[0_2px_8px_rgba(0,0,0,0.06)] cursor-pointer border-2 border-transparent transition duration-200 hover:border-primary-brown hover:-translate-y-0.5 select-none flex flex-col"
                     data-id="{{ $p->id }}"
                     data-nama="{{ $p->nama }}"
                     data-harga="{{ $p->harga }}"
                     data-stok="{{ $p->stok }}"
                     onclick="addToQrCart(this)">
                    <div class="relative aspect-square w-full overflow-hidden bg-bg-cream/60 flex items-center justify-center">
                        <img loading="lazy" src="{{ asset($p->gambar) }}" alt="{{ $p->nama }}" class="qr-card-img w-full h-full object-contain object-center transition-transform duration-300">
                        <div id="card-stepper-{{ $p->id }}"
                             class="absolute bottom-2 right-2 z-10 h-7 rounded-full bg-[#4a3728] text-white inline-flex items-center justify-end shadow-md border-2 border-white transition-all duration-200 overflow-hidden">
                            <button type="button"
                                    id="card-dec-{{ $p->id }}"
                                    onclick="event.stopPropagation(); changeQrQty({{ $p->id }}, -1)"
                                    aria-label="Kurangi {{ $p->nama }}"
                                    class="hidden w-6 h-6 rounded-full bg-transparent hover:bg-white/15 text-white border-none items-center justify-center cursor-pointer text-[11px] shrink-0">
                                <i class="fa-solid fa-minus"></i>
                            </button>
                            <span id="card-qty-badge-{{ $p->id }}" class="hidden min-w-[18px] text-center text-xs font-extrabold leading-none px-0.5 select-none">0</span>
                            <button type="button"
                                    onclick="event.stopPropagation(); addToQrCart(this.closest('.qr-card'))"
                                    aria-label="Tambah {{ $p->nama }}"
                                    class="w-6 h-6 rounded-full bg-transparent hover:bg-white/15 text-white border-none inline-flex items-center justify-center cursor-pointer text-[11px] shrink-0">
                                <i id="card-add-icon-{{ $p->id }}" class="fa-solid fa-cart-shopping"></i>
                            </button>
                        </div>
                    </div>
                    <div class="p-2.5 sm:p-3 text-center flex-1 flex flex-col justify-between">
                        <div class="qr-card-title font-bold text-[0.85rem] sm:text-[0.95rem] text-text-dark mb-1 leading-snug line-clamp-2">{{ $p->nama }}</div>
                        <div>
                            <div class="text-primary-brown font-extrabold text-sm sm:text-base">Rp {{ number_format($p->harga, 0, ',', '.') }}</div>
                            <div class="text-[0.72rem] sm:text-[0.8rem] text-text-light mt-0.5" id="stok-display-{{ $p->id }}">Sisa: {{ $p->stok }} pcs</div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>

            <div id="qr-search-empty" class="hidden text-center py-12 px-4 text-text-light">
                <i class="fa-solid fa-magnifying-glass text-3xl text-primary-brown/60 mb-2.5"></i>
                <p class="font-bold text-text-dark m-0 mb-1">Produk tidak ditemukan</p>
                <p class="text-xs sm:text-sm m-0 mb-3">Coba kata kunci lain atau tampilkan semua menu.</p>
                <button type="button" id="qr-search-reset-btn" class="bg-primary-brown text-white border-none py-2 px-4 rounded-lg text-xs sm:text-sm font-bold cursor-pointer hover:bg-dark-brown transition">
                    Tampilkan Semua Menu
                </button>
            </div>
        </div>

        <!-- Overlay Mobile -->
        <div id="qr-cart-overlay" class="fixed inset-0 bg-black/50 z-[1400] hidden md:hidden"></div>

        <!-- Panel Keranjang Pesanan -->
        <div id="qr-cart-panel" class="fixed top-0 right-0 w-80 h-[100dvh] md:h-full transform translate-x-full md:relative md:translate-x-0 md:w-auto transition-transform z-[1500] bg-white border-l border-border-light flex flex-col min-h-0 shadow-[-2px_0_10px_rgba(0,0,0,0.05)] md:flex-1">
            <div class="p-4 sm:p-5 bg-bg-light border-b border-border-light flex justify-between md:justify-center items-center text-center shrink-0">
                <div id="qr-cart-header-target" class="inline-flex flex-col items-center">
                    <h3 class="m-0 flex items-center gap-2 text-base sm:text-lg">
                        <i class="fa-solid fa-basket-shopping text-primary-brown"></i>
                        <span>Keranjang Pesanan</span>
                    </h3>
                    <p class="text-text-light text-xs sm:text-sm m-0 font-semibold mt-0.5">{{ $tableNumber }}</p>
                </div>
                <button id="close-qr-cart" type="button" class="md:hidden bg-transparent border-none text-2xl cursor-pointer text-text-dark">
                    <i class="fa-solid fa-times"></i>
                </button>
            </div>

            <div class="flex-1 min-h-0 flex overflow-hidden relative" id="qr-cart-items-wrapper">
                <div class="qr-slide-track flex-1 flex overflow-x-auto snap-x snap-mandatory scroll-smooth h-full" style="touch-action: pan-x pan-y;" id="qr-cart-items">
                    <div class="w-full shrink-0 snap-start overflow-y-auto p-5">
                        <p class="text-center text-text-light mt-12">
                            <i class="fa-solid fa-basket-shopping text-3xl mb-2.5"></i><br>Belum ada produk dipilih.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Indikator Titik Slide Keranjang (muncul otomatis saat > 10 produk) -->
            <div id="qr-cart-slide-nav" class="hidden shrink-0 bg-white border-t border-border-light/60 py-2.5 px-4 items-center justify-center">
                <div id="qr-cart-slide-dots" class="flex items-center justify-center gap-2"></div>
            </div>

            <div class="p-4 sm:p-5 bg-bg-light border-t border-border-light shrink-0">
                <div class="flex justify-between mb-4 text-lg font-bold text-text-dark">
                    <span>Total Tagihan:</span>
                    <span id="qr-grand-total" class="text-danger">Rp 0</span>
                </div>

                <button type="button" class="w-full bg-text-success text-white border-none p-4 rounded-lg text-lg font-bold cursor-pointer transition duration-300 hover:bg-success" onclick="openQrOrderModal()">
                    <i class="fa-solid fa-paper-plane"></i> Kirim Pesanan
                </button>
            </div>
        </div>
    </div>

    <!-- Floating Bottom Cart Bar Mobile (muncul hanya saat keranjang ada isinya) -->
    <button id="fab-qr-cart" type="button"
            class="hidden fixed bottom-3.5 left-3.5 right-3.5 md:hidden bg-[#4a3728] hover:bg-[#3a2a1e] text-white rounded-xl py-3.5 px-4 items-center justify-between gap-2 shadow-[0_10px_28px_rgba(60,42,33,0.42)] ring-1 ring-white/20 z-[1300] cursor-pointer border-none transition active:scale-[0.99]">
        <div class="flex items-center gap-2 min-w-0 text-sm">
            <i class="fa-solid fa-cart-shopping text-[#f3dcc4] shrink-0"></i>
            <span class="font-semibold truncate"><span id="fab-qr-cart-count">0</span> item &middot; <strong id="fab-qr-cart-total">Rp 0</strong></span>
        </div>
        <span class="shrink-0 border-l border-white/25 pl-3 text-xs sm:text-sm font-bold inline-flex items-center gap-1.5 whitespace-nowrap">
            <span>Lihat Pesanan</span>
            <i class="fa-solid fa-arrow-right text-xs"></i>
        </span>
    </button>

    <!-- Modal Konfirmasi Kirim Pesanan -->
    <div id="qr-order-modal" class="hidden fixed inset-0 bg-black/60 z-[2000] justify-center items-center p-4">
        <div class="bg-white p-6 rounded-[10px] w-[90%] max-w-lg shadow-[0_10px_30px_rgba(0,0,0,0.2)] max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center gap-2 border-b-2 border-border-light pb-2.5 mb-4">
                <h3 class="m-0 text-base sm:text-lg leading-tight">Konfirmasi Pesanan</h3>
                <span class="bg-bg-cream text-dark-brown border border-primary-brown text-xs font-bold py-1 px-3 rounded-full whitespace-nowrap shrink-0 inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-chair"></i> {{ $tableNumber }}
                </span>
            </div>

            <div class="text-lg mb-4 flex justify-between items-center">
                <span>Total Tagihan:</span>
                <strong id="qr-modal-total" class="text-danger">Rp 0</strong>
            </div>

            <div class="mb-3.5">
                <label for="qr-customer-name" class="block font-bold mb-1 text-sm">Nama Pemesan (Opsional)</label>
                <input type="text" id="qr-customer-name" maxlength="100" class="w-full py-2.5 px-3.5 border border-border-medium rounded-lg text-sm outline-none focus:border-primary-brown" placeholder="Contoh: Budi">
            </div>

            <div class="mb-3.5">
                <label for="qr-order-notes" class="block font-bold mb-1 text-sm">Catatan Pesanan (Opsional)</label>
                <input type="text" id="qr-order-notes" maxlength="200" class="w-full py-2.5 px-3.5 border border-border-medium rounded-lg text-sm outline-none focus:border-primary-brown" placeholder="Contoh: Hangat / tanpa plastik">
            </div>

            <div class="mb-4">
                <label for="qr-payment-method" class="block font-bold mb-1.5 text-sm">Metode Pembayaran</label>
                <select id="qr-payment-method" onchange="updateQrPaymentHint()" class="w-full py-3 px-4 border border-border-medium rounded-lg text-base outline-none transition duration-300 focus:border-primary-brown bg-white">
                    <option value="Bayar di Kasir">Bayar di Kasir</option>
                    <option value="QRIS (Midtrans)">Pembayaran Digital - QRIS (Midtrans)</option>
                    <option value="Transfer (Midtrans)">Pembayaran Digital - Transfer / E-Wallet (Midtrans)</option>
                </select>
            </div>

            <div id="qr-payment-info" class="text-center mb-5 bg-bg-cream p-4 rounded-lg border border-dashed border-primary-brown">
                <div id="qr-payment-hint" class="text-sm text-text-medium">
                    <p class="font-bold text-dark-brown m-0 mb-1"><i class="fa-solid fa-cash-register"></i> Bayar di Kasir</p>
                    <p class="m-0">Pesanan akan langsung dikirim. Silakan lakukan pembayaran sesuai total tagihan di meja kasir.</p>
                </div>
                <div id="qr-snap-container" class="hidden mt-3"></div>
            </div>

            <div class="flex justify-end items-center gap-2.5">
                <button type="button" id="btn-cancel-qr" class="bg-white text-text-medium border border-border-medium py-2.5 px-4 rounded-lg text-sm font-semibold cursor-pointer transition duration-200 hover:bg-bg-light hover:text-text-dark whitespace-nowrap" onclick="closeQrOrderModal()">Batal</button>
                <button type="button" id="btn-submit-qr" class="flex-1 sm:flex-none py-2.5 px-5 bg-text-success text-white border-none rounded-lg text-sm font-bold cursor-pointer transition duration-200 hover:bg-success whitespace-nowrap shadow-sm" onclick="submitQrOrder()">Kirim Pesanan</button>
            </div>
        </div>
    </div>

    <script>
        let qrCart = [];
        let qrGrandTotal = 0;
        let pendingStatusRedirectUrl = null;

        document.addEventListener('DOMContentLoaded', function () {
            const catalogScroll = document.getElementById('qr-catalog-scroll');
            const searchSticky = document.getElementById('qr-search-sticky');
            const searchInput = document.getElementById('qr-search-input');
            const searchClear = document.getElementById('qr-search-clear');
            const searchEmpty = document.getElementById('qr-search-empty');
            const searchResetBtn = document.getElementById('qr-search-reset-btn');

            if (catalogScroll && searchSticky) {
                catalogScroll.addEventListener('scroll', function () {
                    const isScrolled = catalogScroll.scrollTop > 8;
                    searchSticky.classList.toggle('shadow-md', isScrolled);
                    searchSticky.classList.toggle('border-b', isScrolled);
                    searchSticky.classList.toggle('border-primary-brown/15', isScrolled);
                }, { passive: true });
            }

            function applyProductSearch(scrollToTop = false) {
                if (!searchInput) return;
                const raw = searchInput.value;
                const filter = raw.trim().toLowerCase();

                if (searchClear) {
                    const hasValue = raw.length > 0;
                    searchClear.classList.toggle('hidden', !hasValue);
                    searchClear.classList.toggle('inline-flex', hasValue);
                }

                let visibleCount = 0;
                document.querySelectorAll('.qr-card').forEach(card => {
                    const title = card.querySelector('.qr-card-title').textContent.toLowerCase();
                    const matches = title.includes(filter);
                    card.style.display = matches ? '' : 'none';
                    if (matches) visibleCount++;
                });

                if (searchEmpty) {
                    searchEmpty.classList.toggle('hidden', visibleCount > 0);
                }

                if (scrollToTop && catalogScroll && catalogScroll.scrollTop > 0) {
                    catalogScroll.scrollTo({ top: 0, behavior: 'smooth' });
                }
            }

            if (searchInput) {
                searchInput.addEventListener('input', function () {
                    applyProductSearch(true);
                });
            }

            function resetProductSearch() {
                if (!searchInput) return;
                searchInput.value = '';
                applyProductSearch(true);
                searchInput.focus();
            }

            searchClear?.addEventListener('click', resetProductSearch);
            searchResetBtn?.addEventListener('click', resetProductSearch);

            const fabCart = document.getElementById('fab-qr-cart');
            const closeCart = document.getElementById('close-qr-cart');
            const cartPanel = document.getElementById('qr-cart-panel');
            const overlay = document.getElementById('qr-cart-overlay');

            function toggleCart() {
                const isOpening = cartPanel.classList.contains('translate-x-full');
                cartPanel.classList.toggle('translate-x-full');
                overlay.classList.toggle('hidden');
                if (isOpening && qrCart.length > QR_CART_ITEMS_PER_SLIDE) {
                    requestAnimationFrame(() => goToQrCartSlide(qrCartCurrentSlide, false));
                }
            }

            fabCart?.addEventListener('click', toggleCart);
            closeCart?.addEventListener('click', toggleCart);
            overlay?.addEventListener('click', toggleCart);
        });

        async function addToQrCart(cardEl) {
            const id = cardEl.dataset.id;
            const nama = cardEl.dataset.nama;
            const harga = Number(cardEl.dataset.harga);

            try {
                const response = await fetch('/api/check-stock/' + id);
                const data = await response.json();

                if (!response.ok) {
                    Swal.fire({ icon: 'error', title: 'Error!', text: data.error || 'Gagal memeriksa stok produk.' });
                    return;
                }

                const stokAktual = Number(data.stok);
                const stokDisplay = document.getElementById('stok-display-' + id);
                if (stokDisplay) {
                    stokDisplay.innerText = 'Sisa: ' + stokAktual + ' pcs';
                }

                const existing = qrCart.find(i => i.id == id);
                if (existing) {
                    if (existing.qty + 1 > stokAktual) {
                        Swal.fire({ icon: 'warning', title: 'Stok Terbatas!', text: `Sisa stok tersedia hanya ${stokAktual} pcs.` });
                        return;
                    }
                    existing.qty += 1;
                    existing.stok = stokAktual;
                } else {
                    if (stokAktual < 1) {
                        Swal.fire({ icon: 'warning', title: 'Stok Habis!', text: 'Produk ini baru saja habis.' });
                        return;
                    }
                    qrCart.push({ id: Number(id), nama: nama, harga: harga, qty: 1, stok: stokAktual });
                }

                renderQrCart(Number(id));
                animateAddToCart(cardEl, nama);
            } catch (err) {
                console.error(err);
                Swal.fire({ icon: 'error', title: 'Koneksi Gagal', text: 'Tidak dapat menghubungi server untuk cek stok.' });
            }
        }

        let miniToastTimer = null;

        function isMobileFabVisible() {
            const fabCart = document.getElementById('fab-qr-cart');
            if (!fabCart) return false;
            const style = window.getComputedStyle(fabCart);
            const rect = fabCart.getBoundingClientRect();
            return style.display !== 'none' && style.visibility !== 'hidden' && rect.width > 0 && rect.height > 0;
        }

        function triggerCartTargetFeedback() {
            const fabCart = document.getElementById('fab-qr-cart');
            const fabCount = document.getElementById('fab-qr-cart-count');
            const desktopTarget = document.getElementById('qr-cart-header-target');
            const totalEl = document.getElementById('qr-grand-total');
            const isFabVisible = isMobileFabVisible();

            if (isFabVisible) {
                fabCart.classList.remove('qr-cart-bounce');
                void fabCart.offsetWidth;
                fabCart.classList.add('qr-cart-bounce');

                if (fabCount) {
                    fabCount.classList.remove('qr-badge-pop');
                    void fabCount.offsetWidth;
                    fabCount.classList.add('qr-badge-pop');
                }
            } else if (desktopTarget) {
                desktopTarget.classList.remove('qr-cart-bounce');
                void desktopTarget.offsetWidth;
                desktopTarget.classList.add('qr-cart-bounce');
            }

            if (totalEl) {
                totalEl.classList.remove('qr-badge-pop');
                void totalEl.offsetWidth;
                totalEl.classList.add('qr-badge-pop');
            }
        }

        function showAddMiniToast(nama) {
            const existing = document.getElementById('qr-add-mini-toast');
            if (existing) existing.remove();
            if (miniToastTimer) clearTimeout(miniToastTimer);

            const toast = document.createElement('div');
            toast.id = 'qr-add-mini-toast';
            toast.className = 'qr-mini-toast bg-[#4a3728]/70 backdrop-blur-[2px] text-white px-4 py-2 rounded-full shadow-lg flex items-center gap-2 text-xs md:text-sm font-semibold whitespace-nowrap border border-white/25';
            toast.innerHTML = `<span class="w-5 h-5 rounded-full bg-text-success text-white inline-flex items-center justify-center text-[10px] shrink-0"><i class="fa-solid fa-check"></i></span><span><strong>${escapeHtml(nama)}</strong> masuk keranjang</span>`;
            document.body.appendChild(toast);

            miniToastTimer = setTimeout(() => {
                toast.style.transition = 'opacity 250ms ease, transform 250ms ease';
                toast.style.opacity = '0';
                toast.style.transform = 'translate(-50%, 10px) scale(0.95)';
                setTimeout(() => toast.remove(), 260);
            }, 1500);
        }

        function animateAddToCart(cardEl, nama) {
            const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (navigator.vibrate) {
                navigator.vibrate(20);
            }

            // 1. Efek tekan & highlight pada kartu produk
            if (cardEl) {
                cardEl.classList.remove('qr-card-pop');
                void cardEl.offsetWidth;
                cardEl.classList.add('qr-card-pop');
                setTimeout(() => cardEl.classList.remove('qr-card-pop'), 360);

                // 2. Badge "+1" melayang naik dari kartu
                if (!prefersReducedMotion) {
                    const plusOne = document.createElement('span');
                    plusOne.className = 'qr-plus-one bg-text-success text-white text-xs font-extrabold px-2.5 py-1 rounded-full shadow-md border border-white';
                    plusOne.textContent = '+1';
                    cardEl.appendChild(plusOne);
                    setTimeout(() => plusOne.remove(), 720);
                }
            }

            showAddMiniToast(nama);

            // 3. Animasi gambar produk terbang melengkung menuju ikon keranjang
            const imgEl = cardEl?.querySelector('.qr-card-img');
            const fabCart = document.getElementById('fab-qr-cart');
            const desktopTarget = document.getElementById('qr-cart-header-target');
            const targetEl = isMobileFabVisible() ? fabCart : desktopTarget;

            if (prefersReducedMotion || !imgEl || !targetEl || typeof imgEl.animate !== 'function') {
                triggerCartTargetFeedback();
                return;
            }

            const startRect = imgEl.getBoundingClientRect();
            const endRect = targetEl.getBoundingClientRect();
            const thumbSize = 54;
            const startX = startRect.left + (startRect.width / 2) - (thumbSize / 2);
            const startY = startRect.top + (startRect.height / 2) - (thumbSize / 2);
            const endX = endRect.left + (endRect.width / 2) - (thumbSize / 2);
            const endY = endRect.top + (endRect.height / 2) - (thumbSize / 2);

            const deltaX = endX - startX;
            const deltaY = endY - startY;
            const arcLift = deltaY > 0 ? -40 : Math.max(-70, deltaY * 0.25 - 35);

            const flyer = document.createElement('img');
            flyer.src = imgEl.currentSrc || imgEl.src;
            flyer.alt = '';
            flyer.className = 'qr-flying-thumb';
            flyer.style.width = thumbSize + 'px';
            flyer.style.height = thumbSize + 'px';
            flyer.style.left = startX + 'px';
            flyer.style.top = startY + 'px';
            document.body.appendChild(flyer);

            const animation = flyer.animate([
                { transform: 'translate3d(0, 0, 0) scale(1.05) rotate(0deg)', opacity: 1 },
                { transform: `translate3d(${deltaX * 0.5}px, ${deltaY * 0.45 + arcLift}px, 0) scale(0.82) rotate(-10deg)`, opacity: 0.95, offset: 0.5 },
                { transform: `translate3d(${deltaX}px, ${deltaY}px, 0) scale(0.28) rotate(12deg)`, opacity: 0.3 }
            ], {
                duration: 500,
                easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                fill: 'forwards'
            });

            animation.onfinish = () => {
                flyer.remove();
                triggerCartTargetFeedback();
            };
        }

        async function changeQrQty(id, delta) {
            const item = qrCart.find(i => i.id == id);
            if (!item) return;

            if (delta > 0) {
                try {
                    const response = await fetch('/api/check-stock/' + id);
                    const data = await response.json();
                    if (response.ok) {
                        item.stok = Number(data.stok);
                        const stokDisplay = document.getElementById('stok-display-' + id);
                        if (stokDisplay) stokDisplay.innerText = 'Sisa: ' + item.stok + ' pcs';

                        if (item.qty + delta > item.stok) {
                            Swal.fire({ icon: 'warning', title: 'Batas Maksimal!', text: `Sisa stok aktual hanya ${item.stok} pcs.` });
                            return;
                        }
                    }
                } catch (err) {
                    console.error(err);
                    Swal.fire({ icon: 'error', title: 'Koneksi Gagal', text: 'Gagal memeriksa stok terbaru.' });
                    return;
                }
            }

            item.qty += delta;
            if (item.qty <= 0) {
                qrCart = qrCart.filter(i => i.id != id);
            }
            renderQrCart();
        }

        function setQrQty(id, value) {
            const item = qrCart.find(i => i.id == id);
            if (!item) return;

            const parsed = parseInt(value, 10);
            if (isNaN(parsed) || parsed < 1) {
                item.qty = 1;
            } else if (parsed > item.stok) {
                Swal.fire({ toast: true, position: 'top-end', icon: 'warning', title: 'Melebihi Stok!', text: `Stok tersedia hanya ${item.stok} pcs.`, showConfirmButton: false, timer: 2000 });
                item.qty = item.stok;
            } else {
                item.qty = parsed;
            }
            renderQrCart();
        }

        function escapeHtml(str) {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }

        function syncCardQtyBadges(highlightId = null) {
            const qtyById = new Map(qrCart.map(item => [Number(item.id), item.qty]));

            document.querySelectorAll('.qr-card').forEach(card => {
                const cardId = Number(card.dataset.id);
                const badge = document.getElementById('card-qty-badge-' + cardId);
                const decBtn = document.getElementById('card-dec-' + cardId);
                const addIcon = document.getElementById('card-add-icon-' + cardId);
                const stepper = document.getElementById('card-stepper-' + cardId);
                if (!badge) return;

                const qty = qtyById.get(cardId) || 0;
                if (qty > 0) {
                    badge.textContent = qty;
                    badge.classList.remove('hidden');
                    badge.classList.add('inline-block');
                    if (decBtn) {
                        decBtn.classList.remove('hidden');
                        decBtn.classList.add('inline-flex');
                    }
                    if (addIcon) {
                        addIcon.className = 'fa-solid fa-plus';
                    }
                    if (stepper) {
                        stepper.classList.add('px-1', 'gap-0.5');
                    }
                    if (highlightId !== null && cardId === Number(highlightId)) {
                        badge.classList.remove('qr-badge-pop');
                        void badge.offsetWidth;
                        badge.classList.add('qr-badge-pop');
                    }
                } else {
                    badge.textContent = '0';
                    badge.classList.add('hidden');
                    badge.classList.remove('inline-block');
                    if (decBtn) {
                        decBtn.classList.add('hidden');
                        decBtn.classList.remove('inline-flex');
                    }
                    if (addIcon) {
                        addIcon.className = 'fa-solid fa-cart-shopping';
                    }
                    if (stepper) {
                        stepper.classList.remove('px-1', 'gap-0.5');
                    }
                }
            });
        }

        function removeFromQrCart(id) {
            const item = qrCart.find(i => Number(i.id) === Number(id));
            if (!item) return;

            const rowEl = document.getElementById('qr-cart-row-' + id);
            const finalizeRemove = () => {
                qrCart = qrCart.filter(i => Number(i.id) !== Number(id));
                renderQrCart();
            };

            if (navigator.vibrate) {
                navigator.vibrate(15);
            }

            if (rowEl) {
                rowEl.style.transition = 'opacity 200ms ease, transform 200ms ease';
                rowEl.style.opacity = '0';
                rowEl.style.transform = 'translateX(20px)';
                setTimeout(finalizeRemove, 200);
            } else {
                finalizeRemove();
            }
        }

        const QR_CART_ITEMS_PER_SLIDE = 10;
        let qrCartCurrentSlide = 0;
        let qrCartSlideScrollTimer = null;

        function updateQrCartSlideUi(totalSlides) {
            const slideNav = document.getElementById('qr-cart-slide-nav');
            const dotsEl = document.getElementById('qr-cart-slide-dots');

            if (!slideNav) return;

            if (totalSlides <= 1) {
                slideNav.classList.add('hidden');
                slideNav.classList.remove('flex');
                return;
            }

            slideNav.classList.remove('hidden');
            slideNav.classList.add('flex');

            const safeIndex = Math.max(0, Math.min(qrCartCurrentSlide, totalSlides - 1));
            qrCartCurrentSlide = safeIndex;

            if (dotsEl) {
                let dotsHtml = '';
                for (let i = 0; i < totalSlides; i++) {
                    const active = i === safeIndex;
                    dotsHtml += `<span class="block h-2 rounded-full transition-all duration-300 ${active ? 'w-6 bg-dark-brown' : 'w-2 bg-primary-brown/35'}"></span>`;
                }
                dotsEl.innerHTML = dotsHtml;
            }
        }

        function goToQrCartSlide(index, smooth = true) {
            const container = document.getElementById('qr-cart-items');
            const totalSlides = Math.max(1, Math.ceil(qrCart.length / QR_CART_ITEMS_PER_SLIDE));
            const targetIndex = Math.max(0, Math.min(index, totalSlides - 1));
            qrCartCurrentSlide = targetIndex;

            if (container && container.clientWidth > 0) {
                container.scrollTo({
                    left: targetIndex * container.clientWidth,
                    behavior: smooth ? 'smooth' : 'auto'
                });
            }
            updateQrCartSlideUi(totalSlides);
        }

        function bindQrCartSlideScroll() {
            const container = document.getElementById('qr-cart-items');
            if (!container || container.dataset.slideBound === '1') return;
            container.dataset.slideBound = '1';

            let touchStartX = 0;
            let touchStartY = 0;
            let touchStartTime = 0;

            container.addEventListener('touchstart', function (e) {
                if (e.touches.length !== 1) return;
                touchStartX = e.touches[0].clientX;
                touchStartY = e.touches[0].clientY;
                touchStartTime = Date.now();
            }, { passive: true });

            container.addEventListener('touchend', function (e) {
                const totalSlides = Math.max(1, Math.ceil(qrCart.length / QR_CART_ITEMS_PER_SLIDE));
                if (totalSlides <= 1 || !e.changedTouches.length) return;

                const deltaX = e.changedTouches[0].clientX - touchStartX;
                const deltaY = e.changedTouches[0].clientY - touchStartY;
                const elapsed = Date.now() - touchStartTime;

                if (Math.abs(deltaX) > 36 && Math.abs(deltaX) > Math.abs(deltaY) * 1.15 && elapsed < 700) {
                    if (deltaX < 0 && qrCartCurrentSlide < totalSlides - 1) {
                        goToQrCartSlide(qrCartCurrentSlide + 1, true);
                    } else if (deltaX > 0 && qrCartCurrentSlide > 0) {
                        goToQrCartSlide(qrCartCurrentSlide - 1, true);
                    }
                }
            }, { passive: true });

            container.addEventListener('scroll', function () {
                if (qrCartSlideScrollTimer) clearTimeout(qrCartSlideScrollTimer);
                qrCartSlideScrollTimer = setTimeout(() => {
                    const totalSlides = Math.max(1, Math.ceil(qrCart.length / QR_CART_ITEMS_PER_SLIDE));
                    if (totalSlides <= 1 || container.clientWidth === 0) return;
                    const detected = Math.round(container.scrollLeft / container.clientWidth);
                    if (detected !== qrCartCurrentSlide) {
                        qrCartCurrentSlide = Math.max(0, Math.min(detected, totalSlides - 1));
                        updateQrCartSlideUi(totalSlides);
                    }
                }, 60);
            }, { passive: true });
        }

        function updateQrListPadding() {
            const gridEl = document.getElementById('qr-product-grid');
            const bar = document.getElementById('fab-qr-cart');
            if (!gridEl) return;

            const rect = bar && !bar.classList.contains('hidden') ? bar.getBoundingClientRect() : null;
            if (rect && rect.height > 0) {
                const viewportH = window.visualViewport ? window.visualViewport.height : window.innerHeight;
                const occupiedFromBottom = Math.max(Math.ceil(rect.height) + 14, Math.ceil(viewportH - rect.top));
                gridEl.style.setProperty('--qr-list-pad', (occupiedFromBottom + 24) + 'px');
                document.documentElement.style.setProperty('--qr-toast-bottom', (occupiedFromBottom + 10) + 'px');
            } else {
                gridEl.style.setProperty('--qr-list-pad', 'calc(24px + env(safe-area-inset-bottom, 0px))');
                document.documentElement.style.setProperty('--qr-toast-bottom', 'calc(24px + env(safe-area-inset-bottom, 0px))');
            }
        }

        window.addEventListener('resize', () => requestAnimationFrame(updateQrListPadding));
        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', () => requestAnimationFrame(updateQrListPadding));
        }
        document.addEventListener('DOMContentLoaded', () => {
            updateQrListPadding();
            setTimeout(updateQrListPadding, 150);
        });

        function renderQrCart(highlightId = null) {
            const container = document.getElementById('qr-cart-items');
            const totalEl = document.getElementById('qr-grand-total');
            const fabCart = document.getElementById('fab-qr-cart');
            const fabCount = document.getElementById('fab-qr-cart-count');
            const fabTotal = document.getElementById('fab-qr-cart-total');

            bindQrCartSlideScroll();
            syncCardQtyBadges(highlightId);

            if (qrCart.length === 0) {
                container.innerHTML = '<div class="w-full shrink-0 snap-start overflow-y-auto p-5"><p class="text-center text-text-light mt-12"><i class="fa-solid fa-basket-shopping text-3xl mb-2.5"></i><br>Belum ada produk dipilih.</p></div>';
                totalEl.textContent = 'Rp 0';
                qrGrandTotal = 0;
                qrCartCurrentSlide = 0;
                if (fabCount) fabCount.textContent = '0';
                if (fabTotal) fabTotal.textContent = 'Rp 0';
                if (fabCart) {
                    fabCart.classList.add('hidden');
                    fabCart.classList.remove('flex');
                    requestAnimationFrame(updateQrListPadding);
                }
                updateQrCartSlideUi(1);
                return;
            }

            let total = 0;
            const totalQty = qrCart.reduce((sum, item) => sum + item.qty, 0);
            const totalSlides = Math.ceil(qrCart.length / QR_CART_ITEMS_PER_SLIDE);

            if (highlightId !== null) {
                const idx = qrCart.findIndex(i => Number(i.id) === Number(highlightId));
                if (idx >= 0) {
                    qrCartCurrentSlide = Math.floor(idx / QR_CART_ITEMS_PER_SLIDE);
                }
            }
            if (qrCartCurrentSlide >= totalSlides) {
                qrCartCurrentSlide = totalSlides - 1;
            }

            let slidesHtml = '';

            for (let s = 0; s < totalSlides; s++) {
                const sliceStart = s * QR_CART_ITEMS_PER_SLIDE;
                const sliceItems = qrCart.slice(sliceStart, sliceStart + QR_CART_ITEMS_PER_SLIDE);
                let itemsHtml = '';

                sliceItems.forEach((item, localIdx) => {
                    const itemNumber = sliceStart + localIdx + 1;
                    const subtotal = item.harga * item.qty;
                    total += subtotal;
                    const flashClass = (highlightId !== null && Number(item.id) === Number(highlightId)) ? 'qr-item-flash px-2 -mx-2' : '';
                    itemsHtml += `
                        <div id="qr-cart-row-${item.id}" class="pb-3.5 mb-3.5 border-b border-dashed border-border-light last:border-b-0 last:mb-0 ${flashClass}">
                            <div class="flex justify-between items-start gap-2 mb-2.5">
                                <div class="min-w-0">
                                    <h4 class="text-[0.95rem] font-bold text-text-dark m-0 mb-0.5 leading-snug flex items-center gap-1.5">
                                        <span class="inline-flex items-center justify-center min-w-[24px] h-6 px-1.5 rounded-md bg-primary-brown/20 text-dark-brown border border-primary-brown/40 text-xs font-extrabold shrink-0">${itemNumber}</span>
                                        <span class="truncate">${escapeHtml(item.nama)}</span>
                                    </h4>
                                    <div class="text-[0.8rem] text-text-light">Rp ${item.harga.toLocaleString('id-ID')}</div>
                                </div>
                                <button type="button"
                                        onclick="removeFromQrCart(${item.id})"
                                        title="Hapus ${escapeHtml(item.nama)} dari keranjang"
                                        aria-label="Hapus ${escapeHtml(item.nama)} dari keranjang"
                                        class="shrink-0 w-9 h-9 -mt-1 -mr-1.5 inline-flex items-center justify-center rounded-full bg-transparent text-text-light hover:text-danger hover:bg-red-50 active:bg-red-100 border-none cursor-pointer transition">
                                    <i class="fa-solid fa-trash-can text-sm"></i>
                                </button>
                            </div>
                            <div class="flex justify-between items-center gap-2">
                                <div class="flex items-center gap-2">
                                    <button type="button" class="bg-bg-light border-none w-7 h-7 rounded-full cursor-pointer font-bold hover:bg-border-medium transition" onclick="changeQrQty(${item.id}, -1)">-</button>
                                    <input type="number" min="1" max="${item.stok}" value="${item.qty}" onchange="setQrQty(${item.id}, this.value)" class="w-12 h-7 text-center border border-border-dark rounded text-sm font-bold outline-none focus:border-primary-brown [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                                    <button type="button" class="bg-bg-light border-none w-7 h-7 rounded-full cursor-pointer font-bold hover:bg-border-medium transition" onclick="changeQrQty(${item.id}, 1)">+</button>
                                </div>
                                <div class="font-bold text-dark-brown">Rp ${subtotal.toLocaleString('id-ID')}</div>
                            </div>
                        </div>
                    `;
                });

                slidesHtml += `<div class="w-full shrink-0 snap-start overflow-y-auto p-4 sm:p-5 h-full" style="touch-action: pan-x pan-y;">${itemsHtml}</div>`;
            }

            container.innerHTML = slidesHtml;
            qrGrandTotal = total;
            const formattedTotal = 'Rp ' + total.toLocaleString('id-ID');
            totalEl.textContent = formattedTotal;
            if (fabCount) fabCount.textContent = totalQty;
            if (fabTotal) fabTotal.textContent = formattedTotal;
            if (fabCart) {
                fabCart.classList.remove('hidden');
                fabCart.classList.add('flex');
                requestAnimationFrame(updateQrListPadding);
            }

            updateQrCartSlideUi(totalSlides);
            requestAnimationFrame(() => goToQrCartSlide(qrCartCurrentSlide, highlightId !== null));
        }

        function updateQrPaymentHint() {
            const method = document.getElementById('qr-payment-method').value;
            const hint = document.getElementById('qr-payment-hint');

            if (method === 'Bayar di Kasir') {
                hint.innerHTML = `
                    <p class="font-bold text-dark-brown m-0 mb-1"><i class="fa-solid fa-cash-register"></i> Bayar di Kasir</p>
                    <p class="m-0">Pesanan akan langsung dikirim. Silakan lakukan pembayaran sesuai total tagihan di meja kasir.</p>
                `;
            } else {
                hint.innerHTML = `
                    <p class="font-bold text-dark-brown m-0 mb-1"><i class="fa-solid fa-qrcode"></i> Pembayaran Digital Midtrans</p>
                    <p class="m-0">Klik <strong>Kirim Pesanan</strong> untuk menampilkan pembayaran QRIS / Transfer via Midtrans. Status pembayaran akan diverifikasi setelah pembayaran selesai.</p>
                `;
            }
        }

        function openQrOrderModal() {
            if (qrCart.length === 0) {
                return Swal.fire({ icon: 'warning', title: 'Keranjang Kosong', text: 'Silakan pilih produk terlebih dahulu.' });
            }

            pendingStatusRedirectUrl = null;
            qrGrandTotal = qrCart.reduce((sum, item) => sum + (item.harga * item.qty), 0);
            document.getElementById('qr-modal-total').textContent = 'Rp ' + qrGrandTotal.toLocaleString('id-ID');

            const methodSelect = document.getElementById('qr-payment-method');
            const nameInput = document.getElementById('qr-customer-name');
            const notesInput = document.getElementById('qr-order-notes');
            const btnSubmit = document.getElementById('btn-submit-qr');
            const btnCancel = document.getElementById('btn-cancel-qr');
            const hint = document.getElementById('qr-payment-hint');
            const snapContainer = document.getElementById('qr-snap-container');

            methodSelect.disabled = false;
            nameInput.disabled = false;
            notesInput.disabled = false;
            btnSubmit.style.display = '';
            btnSubmit.disabled = false;
            btnSubmit.textContent = 'Kirim Pesanan';
            btnCancel.textContent = 'Batal';

            hint.classList.remove('hidden');
            snapContainer.classList.add('hidden');
            snapContainer.removeAttribute('style');
            snapContainer.innerHTML = '';
            updateQrPaymentHint();

            const modal = document.getElementById('qr-order-modal');
            modal.classList.add('flex');
            modal.classList.remove('hidden');
        }

        function closeQrOrderModal() {
            if (pendingStatusRedirectUrl) {
                window.location.href = pendingStatusRedirectUrl;
                return;
            }
            const modal = document.getElementById('qr-order-modal');
            modal.classList.remove('flex');
            modal.classList.add('hidden');
        }

        function submitQrOrder() {
            if (qrCart.length === 0) return;

            const methodSelect = document.getElementById('qr-payment-method');
            const nameInput = document.getElementById('qr-customer-name');
            const notesInput = document.getElementById('qr-order-notes');
            const btnSubmit = document.getElementById('btn-submit-qr');
            const btnCancel = document.getElementById('btn-cancel-qr');
            const hint = document.getElementById('qr-payment-hint');
            const snapContainer = document.getElementById('qr-snap-container');
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            const payload = {
                items: qrCart.map(item => ({ id: item.id, qty: item.qty })),
                payment_method: methodSelect.value,
                customer_name: nameInput.value,
                notes: notesInput.value,
            };

            btnSubmit.disabled = true;
            btnSubmit.style.display = 'none';
            methodSelect.disabled = true;
            nameInput.disabled = true;
            notesInput.disabled = true;

            hint.classList.add('hidden');
            snapContainer.classList.remove('hidden');
            snapContainer.style.display = 'block';
            snapContainer.innerHTML = '<div class="text-center py-5"><i class="fa-solid fa-circle-notch fa-spin text-3xl text-primary-brown mb-3"></i><br><strong>Mengirim pesanan...</strong></div>';

            fetch("{{ route('order.table.store', ['meja' => $tableSlug]) }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            })
            .then(async response => {
                const data = await response.json();
                if (!response.ok) {
                    const firstValidationErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                    throw new Error(firstValidationErr || data.error || data.message || 'Gagal mengirim pesanan.');
                }
                return data;
            })
            .then(data => {
                qrCart = [];
                renderQrCart();

                if (data.payment_method === 'Bayar di Kasir' || !data.snap_token) {
                    window.location.href = data.redirect_url;
                    return;
                }

                pendingStatusRedirectUrl = data.redirect_url;
                btnCancel.textContent = 'Lihat Status Pesanan';

                if (typeof window.snap === 'undefined') {
                    window.location.href = data.redirect_url;
                    return;
                }

                snapContainer.innerHTML = '';
                snapContainer.style = 'display: block; width: 100%; border-radius: 10px; overflow: hidden; border: 1px solid #e0e0e0; min-height: 350px;';

                window.snap.embed(data.snap_token, {
                    embedId: 'qr-snap-container',
                    onSuccess: function () {
                        window.location.href = data.redirect_url;
                    },
                    onPending: function () {
                        window.location.href = data.redirect_url;
                    },
                    onError: function () {
                        window.location.href = data.redirect_url;
                    }
                });
            })
            .catch(error => {
                console.error(error);
                snapContainer.innerHTML = `<p class="text-danger font-bold text-center m-0">${escapeHtml(error.message || 'Terjadi kesalahan saat mengirim pesanan.')}</p>`;
                btnSubmit.disabled = false;
                btnSubmit.style.display = '';
                methodSelect.disabled = false;
                nameInput.disabled = false;
                notesInput.disabled = false;
            });
        }
    </script>
</body>
</html>
