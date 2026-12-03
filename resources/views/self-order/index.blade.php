<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Mandiri (Self-Order) - Al-Fazza Bakery</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://app{{ config('midtrans.is_production') ? '' : '.sandbox' }}.midtrans.com/snap/snap.js" data-client-key="{{ config('midtrans.client_key') }}"></script>
</head>
<body class="bg-bg-cream font-sans min-h-screen flex flex-col">

    <!-- Top Kiosk Header -->
    <header class="bg-dark-brown text-white px-4 md:px-8 py-3.5 shadow-md sticky top-0 z-40">
        <div class="max-w-7xl mx-auto flex justify-between items-center gap-3">
            <div class="flex items-center gap-3">
                <img src="{{ asset('assets/img/footer-logo.png') }}" alt="Al-Fazza" class="h-11 md:h-14">
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-base md:text-2xl font-extrabold m-0">AL-FAZZA SELF-ORDER</h1>
                        <span class="hidden sm:inline-block bg-primary-brown text-white text-[11px] font-bold px-2.5 py-0.5 rounded-full">KIOSK / QR MODE</span>
                    </div>
                    <p class="text-xs text-white/75 m-0">Pesan langsung tanpa antre lama di kasir!</p>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                <a href="{{ route('queue.display') }}" target="_blank" class="bg-white/15 hover:bg-white/25 text-white px-3 py-2 rounded-lg text-xs md:text-sm font-bold transition inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-tv"></i> <span class="hidden sm:inline">Layar Antrean</span>
                </a>
                <a href="{{ url('/') }}" class="bg-primary-brown hover:opacity-90 text-white px-3 py-2 rounded-lg text-xs md:text-sm font-bold transition inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-house"></i> <span class="hidden sm:inline">Beranda</span>
                </a>
            </div>
        </div>
    </header>

    <!-- Main Kiosk Layout -->
    <div class="max-w-7xl w-full mx-auto px-4 md:px-6 py-6 flex-1 flex flex-col lg:flex-row gap-6 pb-28 lg:pb-8">
        <!-- Left: Dining Mode, Categories & Menu Grid -->
        <div class="flex-1 min-w-0">
            <!-- Step 1: Pilih Makan di Tempat / Bawa Pulang -->
            <div class="bg-white rounded-2xl p-4 md:p-5 shadow-sm border border-border-cream mb-5">
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-primary-brown">Langkah 1</span>
                        <h2 class="text-base md:text-lg font-extrabold text-dark-brown m-0">Mau Dinikmati di Mana?</h2>
                    </div>
                    <div class="flex gap-2.5">
                        <button type="button" id="btn-dine-in" onclick="selectDiningOption('dine-in')" class="flex-1 sm:flex-none px-4 py-2.5 rounded-xl font-bold text-sm border-2 cursor-pointer transition flex items-center justify-center gap-2 bg-primary-brown text-white border-primary-brown shadow-sm">
                            <i class="fa-solid fa-utensils"></i> Makan di Tempat
                        </button>
                        <button type="button" id="btn-take-away" onclick="selectDiningOption('take-away')" class="flex-1 sm:flex-none px-4 py-2.5 rounded-xl font-bold text-sm border-2 cursor-pointer transition flex items-center justify-center gap-2 bg-white text-dark-brown border-border-medium hover:border-primary-brown">
                            <i class="fa-solid fa-bag-shopping"></i> Bawa Pulang
                        </button>
                    </div>
                </div>
            </div>

            <!-- Step 2: Filter Kategori & Pencarian -->
            <div class="bg-white rounded-2xl p-4 md:p-5 shadow-sm border border-border-cream mb-5">
                <div class="flex flex-col md:flex-row justify-between items-stretch md:items-center gap-3 mb-4">
                    <div class="flex gap-2 overflow-x-auto pb-1" id="category-tabs">
                        <button type="button" onclick="filterKioskCategory('all', this)" class="cat-tab active px-4 py-2 rounded-full text-xs md:text-sm font-bold border-none cursor-pointer transition whitespace-nowrap bg-dark-brown text-white">Semua Menu</button>
                        <button type="button" onclick="filterKioskCategory('bolu', this)" class="cat-tab px-4 py-2 rounded-full text-xs md:text-sm font-bold border-none cursor-pointer transition whitespace-nowrap bg-bg-cream text-dark-brown hover:bg-border-cream">🍰 Bolu</button>
                        <button type="button" onclick="filterKioskCategory('pastry', this)" class="cat-tab px-4 py-2 rounded-full text-xs md:text-sm font-bold border-none cursor-pointer transition whitespace-nowrap bg-bg-cream text-dark-brown hover:bg-border-cream">🥐 Pastry</button>
                        <button type="button" onclick="filterKioskCategory('roti', this)" class="cat-tab px-4 py-2 rounded-full text-xs md:text-sm font-bold border-none cursor-pointer transition whitespace-nowrap bg-bg-cream text-dark-brown hover:bg-border-cream">🥖 Roti</button>
                        <button type="button" onclick="filterKioskCategory('cookies', this)" class="cat-tab px-4 py-2 rounded-full text-xs md:text-sm font-bold border-none cursor-pointer transition whitespace-nowrap bg-bg-cream text-dark-brown hover:bg-border-cream">🍪 Cookies</button>
                    </div>

                    <div class="relative w-full md:w-64">
                        <i class="fa-solid fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-text-light text-sm"></i>
                        <input type="text" id="kiosk-search" oninput="applyKioskFilters()" placeholder="Cari roti/kue..." class="w-full pl-9 pr-3 py-2 border border-border-medium rounded-xl text-sm outline-none focus:border-primary-brown">
                    </div>
                </div>

                <!-- Menu Cards Grid -->
                <div id="kiosk-menu-grid" class="grid grid-cols-2 sm:grid-cols-3 gap-3.5 md:gap-4">
                    @foreach($products as $p)
                        <div class="kiosk-card bg-white rounded-2xl border border-border-cream shadow-sm overflow-hidden flex flex-col hover:shadow-md transition"
                             data-id="{{ $p->id }}"
                             data-kategori="{{ strtolower($p->kategori) }}"
                             data-nama="{{ strtolower($p->nama) }}">
                            <div class="relative bg-[#FBF8F5] aspect-[4/3] p-3 flex items-center justify-center overflow-hidden">
                                <img loading="lazy" src="{{ asset($p->gambar) }}" alt="{{ $p->nama }}" class="w-full h-full object-contain">
                                <span class="absolute top-2 right-2 bg-white/95 text-dark-brown text-[11px] font-bold px-2 py-0.5 rounded-full shadow-sm border border-border-cream">
                                    Stok: {{ $p->stok }}
                                </span>
                            </div>
                            <div class="p-3.5 flex-1 flex flex-col">
                                <span class="text-[11px] font-semibold uppercase tracking-wide text-text-slate">{{ $p->kategori }}</span>
                                <h3 class="text-sm md:text-base font-extrabold text-dark-brown m-0 mb-1 truncate">{{ $p->nama }}</h3>
                                <div class="text-primary-brown font-black text-sm md:text-base mb-3">Rp {{ number_format($p->harga, 0, ',', '.') }}</div>

                                <div class="mt-auto" id="card-action-{{ $p->id }}">
                                    <button type="button" onclick="kioskAddItem({{ $p->id }}, '{{ addslashes($p->nama) }}', {{ $p->harga }}, {{ $p->stok }}, '{{ asset($p->gambar) }}')" class="w-full bg-primary-brown hover:bg-dark-brown text-white border-none py-2 rounded-xl font-bold text-xs md:text-sm cursor-pointer transition flex items-center justify-center gap-1.5">
                                        <i class="fa-solid fa-plus"></i> Tambah
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Right: Order Summary & Instant Checkout Panel (Desktop Sticky) -->
        <aside id="kiosk-cart-drawer" class="fixed inset-0 z-50 bg-black/50 hidden lg:block lg:static lg:bg-transparent lg:w-96 shrink-0">
            <div class="bg-white w-full max-w-md ml-auto h-full lg:h-auto lg:sticky lg:top-24 lg:rounded-2xl shadow-xl lg:shadow-sm border border-border-cream flex flex-col overflow-hidden">
                <div class="bg-primary-brown text-white px-5 py-4 flex justify-between items-center">
                    <div>
                        <h3 class="m-0 text-lg font-extrabold flex items-center gap-2">
                            <i class="fa-solid fa-basket-shopping"></i> Pesanan Anda
                        </h3>
                        <span id="summary-dining-badge" class="text-xs text-white/90 font-medium">Mode: Makan di Tempat</span>
                    </div>
                    <button type="button" onclick="toggleMobileCart(false)" class="lg:hidden bg-transparent border-none text-white text-2xl cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <!-- Cart Items List -->
                <div id="kiosk-cart-items" class="p-4 flex-1 overflow-y-auto max-h-[300px] lg:max-h-[260px] space-y-3">
                    <div class="text-center py-8 text-text-light text-sm">
                        <i class="fa-solid fa-bread-slice text-3xl mb-2 text-border-medium"></i><br>
                        Belum ada menu yang dipilih.
                    </div>
                </div>

                <!-- Customer Quick Info & Payment Choice -->
                <div class="p-4 bg-bg-cream border-t border-border-cream space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-dark-brown mb-1">Nama Pemesan *</label>
                            <input type="text" id="kiosk-name" placeholder="Contoh: Azka" class="w-full px-3 py-2 bg-white border border-border-medium rounded-lg text-sm outline-none focus:border-primary-brown">
                        </div>

                        <div id="table-number-wrapper">
                            <label class="block text-xs font-bold text-dark-brown mb-1">No. Meja (Opsional)</label>
                            <input type="text" id="kiosk-table" value="{{ $prefillTable }}" placeholder="Contoh: 04" class="w-full px-3 py-2 bg-white border border-border-medium rounded-lg text-sm outline-none focus:border-primary-brown">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-dark-brown mb-1">Catatan (Opsional)</label>
                            <input type="text" id="kiosk-notes" placeholder="Contoh: Potong 2" class="w-full px-3 py-2 bg-white border border-border-medium rounded-lg text-sm outline-none focus:border-primary-brown">
                        </div>
                    </div>

                    <!-- Metode Bayar -->
                    <div>
                        <label class="block text-xs font-bold text-dark-brown mb-1.5">Pilih Pembayaran *</label>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" id="pay-opt-cash" onclick="selectPaymentChoice('cash_kasir')" class="p-2.5 rounded-xl border-2 border-primary-brown bg-white text-dark-brown font-bold text-xs cursor-pointer transition text-center flex flex-col items-center gap-1">
                                <i class="fa-solid fa-money-bill-wave text-lg text-success"></i>
                                <span>Bayar di Kasir</span>
                                <span class="text-[10px] font-normal text-text-light">Dapat No. Antrean</span>
                            </button>
                            <button type="button" id="pay-opt-midtrans" onclick="selectPaymentChoice('midtrans')" class="p-2.5 rounded-xl border-2 border-border-medium bg-white text-text-medium font-bold text-xs cursor-pointer transition text-center flex flex-col items-center gap-1">
                                <i class="fa-solid fa-qrcode text-lg text-btn-navy"></i>
                                <span>QRIS / E-Wallet</span>
                                <span class="text-[10px] font-normal text-text-light">Bayar Langsung</span>
                            </button>
                        </div>
                    </div>

                    <div class="flex justify-between items-center pt-2 border-t border-border-medium">
                        <span class="font-bold text-dark-brown text-sm">Total Bayar</span>
                        <span id="kiosk-total-text" class="font-black text-xl text-primary-brown">Rp 0</span>
                    </div>

                    <button type="button" id="btn-kiosk-submit" onclick="submitSelfOrder()" class="w-full bg-btn-navy hover:bg-btn-navy-hover text-white border-none py-3.5 rounded-xl font-extrabold text-sm md:text-base cursor-pointer transition flex items-center justify-center gap-2 shadow-md">
                        <i class="fa-solid fa-ticket"></i> PESAN & AMBIL ANTREAN
                    </button>
                </div>
            </div>
        </aside>
    </div>

    <!-- Mobile Sticky Bottom Checkout Bar -->
    <div class="lg:hidden fixed bottom-0 left-0 right-0 bg-white border-t border-border-medium px-4 py-3 shadow-[0_-4px_15px_rgba(0,0,0,0.1)] z-40 flex justify-between items-center">
        <div>
            <div class="text-xs text-text-light font-semibold"><span id="mobile-item-count">0</span> Item dipilih</div>
            <div id="mobile-total-text" class="text-lg font-black text-primary-brown">Rp 0</div>
        </div>
        <button type="button" onclick="toggleMobileCart(true)" class="bg-btn-navy text-white border-none px-5 py-3 rounded-xl font-bold text-sm cursor-pointer flex items-center gap-2">
            <i class="fa-solid fa-basket-shopping"></i> Lihat & Bayar
        </button>
    </div>

    <script>
        const PROCESS_URL = "{{ route('self-order.process') }}";
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        let kioskCart = [];
        let activeCategory = 'all';
        let diningOption = 'dine-in';
        let paymentChoice = 'cash_kasir';

        function selectDiningOption(mode) {
            diningOption = mode;
            const btnDine = document.getElementById('btn-dine-in');
            const btnTake = document.getElementById('btn-take-away');
            const tableWrap = document.getElementById('table-number-wrapper');
            const badge = document.getElementById('summary-dining-badge');

            if (mode === 'dine-in') {
                btnDine.className = 'flex-1 sm:flex-none px-4 py-2.5 rounded-xl font-bold text-sm border-2 cursor-pointer transition flex items-center justify-center gap-2 bg-primary-brown text-white border-primary-brown shadow-sm';
                btnTake.className = 'flex-1 sm:flex-none px-4 py-2.5 rounded-xl font-bold text-sm border-2 cursor-pointer transition flex items-center justify-center gap-2 bg-white text-dark-brown border-border-medium hover:border-primary-brown';
                tableWrap.classList.remove('hidden');
                badge.textContent = 'Mode: Makan di Tempat (Dine-In)';
            } else {
                btnTake.className = 'flex-1 sm:flex-none px-4 py-2.5 rounded-xl font-bold text-sm border-2 cursor-pointer transition flex items-center justify-center gap-2 bg-primary-brown text-white border-primary-brown shadow-sm';
                btnDine.className = 'flex-1 sm:flex-none px-4 py-2.5 rounded-xl font-bold text-sm border-2 cursor-pointer transition flex items-center justify-center gap-2 bg-white text-dark-brown border-border-medium hover:border-primary-brown';
                tableWrap.classList.add('hidden');
                badge.textContent = 'Mode: Bawa Pulang (Take Away)';
            }
        }

        function selectPaymentChoice(choice) {
            paymentChoice = choice;
            const btnCash = document.getElementById('pay-opt-cash');
            const btnMid = document.getElementById('pay-opt-midtrans');
            const submitBtn = document.getElementById('btn-kiosk-submit');

            if (choice === 'cash_kasir') {
                btnCash.className = 'p-2.5 rounded-xl border-2 border-primary-brown bg-bg-warning-light/40 text-dark-brown font-bold text-xs cursor-pointer transition text-center flex flex-col items-center gap-1';
                btnMid.className = 'p-2.5 rounded-xl border-2 border-border-medium bg-white text-text-medium font-bold text-xs cursor-pointer transition text-center flex flex-col items-center gap-1';
                submitBtn.innerHTML = '<i class="fa-solid fa-ticket"></i> PESAN & AMBIL ANTREAN';
            } else {
                btnMid.className = 'p-2.5 rounded-xl border-2 border-btn-navy bg-blue-50 text-btn-navy font-bold text-xs cursor-pointer transition text-center flex flex-col items-center gap-1';
                btnCash.className = 'p-2.5 rounded-xl border-2 border-border-medium bg-white text-text-medium font-bold text-xs cursor-pointer transition text-center flex flex-col items-center gap-1';
                submitBtn.innerHTML = '<i class="fa-solid fa-qrcode"></i> BAYAR MANDIRI (QRIS)';
            }
        }

        function filterKioskCategory(cat, btnEl) {
            activeCategory = cat;
            document.querySelectorAll('.cat-tab').forEach(b => {
                b.className = 'cat-tab px-4 py-2 rounded-full text-xs md:text-sm font-bold border-none cursor-pointer transition whitespace-nowrap bg-bg-cream text-dark-brown hover:bg-border-cream';
            });
            btnEl.className = 'cat-tab active px-4 py-2 rounded-full text-xs md:text-sm font-bold border-none cursor-pointer transition whitespace-nowrap bg-dark-brown text-white';
            applyKioskFilters();
        }

        function applyKioskFilters() {
            const keyword = (document.getElementById('kiosk-search')?.value || '').toLowerCase().trim();
            document.querySelectorAll('.kiosk-card').forEach(card => {
                const matchCat = activeCategory === 'all' || card.dataset.kategori === activeCategory;
                const matchText = !keyword || card.dataset.nama.includes(keyword);
                card.style.display = (matchCat && matchText) ? 'flex' : 'none';
            });
        }

        function kioskAddItem(id, nama, harga, stok, gambar) {
            const existing = kioskCart.find(i => i.id === id);
            if (existing) {
                if (existing.quantity >= stok) {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'warning', title: 'Stok maksimal tercapai!', showConfirmButton: false, timer: 1800 });
                    return;
                }
                existing.quantity++;
            } else {
                kioskCart.push({ id, nama, harga, stok, gambar, quantity: 1 });
            }
            renderKioskUI();
        }

        function kioskChangeQty(id, delta) {
            const idx = kioskCart.findIndex(i => i.id === id);
            if (idx === -1) return;
            const item = kioskCart[idx];
            const nextQty = item.quantity + delta;
            if (nextQty <= 0) {
                kioskCart.splice(idx, 1);
            } else if (nextQty > item.stok) {
                Swal.fire({ toast: true, position: 'top-end', icon: 'warning', title: `Sisa stok hanya ${item.stok} pcs`, showConfirmButton: false, timer: 1800 });
                return;
            } else {
                item.quantity = nextQty;
            }
            renderKioskUI();
        }

        function renderKioskUI() {
            // Update card buttons
            document.querySelectorAll('.kiosk-card').forEach(card => {
                const id = parseInt(card.dataset.id, 10);
                const actionBox = document.getElementById('card-action-' + id);
                const inCart = kioskCart.find(i => i.id === id);
                if (!actionBox) return;

                if (inCart) {
                    actionBox.innerHTML = `
                        <div class="flex items-center justify-between bg-bg-cream border border-primary-brown rounded-xl p-1">
                            <button type="button" onclick="kioskChangeQty(${id}, -1)" class="w-8 h-8 rounded-lg bg-white text-dark-brown font-black border border-border-medium cursor-pointer hover:bg-gray-100">-</button>
                            <span class="font-extrabold text-dark-brown text-sm">${inCart.quantity}</span>
                            <button type="button" onclick="kioskChangeQty(${id}, 1)" class="w-8 h-8 rounded-lg bg-primary-brown text-white font-black border-none cursor-pointer hover:bg-dark-brown">+</button>
                        </div>
                    `;
                } else {
                    const img = card.querySelector('img')?.getAttribute('src') || '';
                    const title = card.querySelector('h3')?.textContent.replace(/'/g, "\\'") || '';
                    const priceText = card.querySelector('.text-primary-brown')?.textContent || '0';
                    const price = parseInt(priceText.replace(/[^0-9]/g, ''), 10) || 0;
                    const stokText = card.querySelector('span.absolute')?.textContent || '0';
                    const stok = parseInt(stokText.replace(/[^0-9]/g, ''), 10) || 0;

                    actionBox.innerHTML = `
                        <button type="button" onclick="kioskAddItem(${id}, '${title}', ${price}, ${stok}, '${img}')" class="w-full bg-primary-brown hover:bg-dark-brown text-white border-none py-2 rounded-xl font-bold text-xs md:text-sm cursor-pointer transition flex items-center justify-center gap-1.5">
                            <i class="fa-solid fa-plus"></i> Tambah
                        </button>
                    `;
                }
            });

            // Update cart panel
            const container = document.getElementById('kiosk-cart-items');
            let grandTotal = 0;
            let totalQty = 0;

            if (kioskCart.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-8 text-text-light text-sm">
                        <i class="fa-solid fa-bread-slice text-3xl mb-2 text-border-medium"></i><br>
                        Belum ada menu yang dipilih.
                    </div>
                `;
            } else {
                container.innerHTML = kioskCart.map(item => {
                    const sub = item.harga * item.quantity;
                    grandTotal += sub;
                    totalQty += item.quantity;
                    return `
                        <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-dashed border-border-light">
                            <div class="min-w-0">
                                <div class="font-bold text-sm text-dark-brown truncate">${item.nama}</div>
                                <div class="text-xs text-primary-brown font-semibold">Rp ${sub.toLocaleString('id-ID')}</div>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <button type="button" onclick="kioskChangeQty(${item.id}, -1)" class="w-6 h-6 rounded border border-border-medium bg-white text-dark-brown font-bold cursor-pointer">-</button>
                                <span class="w-6 text-center text-xs font-extrabold">${item.quantity}</span>
                                <button type="button" onclick="kioskChangeQty(${item.id}, 1)" class="w-6 h-6 rounded border-none bg-primary-brown text-white font-bold cursor-pointer">+</button>
                            </div>
                        </div>
                    `;
                }).join('');
            }

            document.getElementById('kiosk-total-text').textContent = 'Rp ' + grandTotal.toLocaleString('id-ID');
            document.getElementById('mobile-total-text').textContent = 'Rp ' + grandTotal.toLocaleString('id-ID');
            document.getElementById('mobile-item-count').textContent = totalQty;
        }

        function toggleMobileCart(show) {
            const drawer = document.getElementById('kiosk-cart-drawer');
            if (!drawer) return;
            if (show) {
                drawer.classList.remove('hidden');
            } else {
                drawer.classList.add('hidden');
            }
        }

        async function submitSelfOrder() {
            if (kioskCart.length === 0) {
                Swal.fire({ icon: 'warning', title: 'Menu Kosong', text: 'Silakan pilih minimal 1 roti atau kue terlebih dahulu.' });
                return;
            }

            const nama = (document.getElementById('kiosk-name')?.value || '').trim();
            if (!nama) {
                Swal.fire({ icon: 'warning', title: 'Nama Belum Diisi', text: 'Mohon masukkan nama panggilan Anda untuk panggilan antrean.' });
                document.getElementById('kiosk-name')?.focus();
                return;
            }

            const tableNumber = diningOption === 'dine-in' ? (document.getElementById('kiosk-table')?.value || '').trim() : null;
            const notes = (document.getElementById('kiosk-notes')?.value || '').trim();

            const btn = document.getElementById('btn-kiosk-submit');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Memproses pesanan...';

            try {
                const res = await fetch(PROCESS_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                    body: JSON.stringify({
                        items: kioskCart.map(i => ({ id: i.id, quantity: i.quantity })),
                        customer_name: nama,
                        dining_option: diningOption,
                        table_number: tableNumber || null,
                        payment_choice: paymentChoice,
                        notes: notes || null,
                    })
                });

                const data = await res.json();

                if (!res.ok || !data.success) {
                    const errMsg = data.error || data.message || 'Gagal memproses pesanan mandiri.';
                    Swal.fire({ icon: 'error', title: 'Gagal', text: errMsg });
                    btn.disabled = false;
                    selectPaymentChoice(paymentChoice);
                    return;
                }

                if (data.payment_choice === 'midtrans' && data.snap_token) {
                    window.snap.pay(data.snap_token, {
                        onSuccess: () => { window.location.href = data.ticket_url; },
                        onPending: () => { window.location.href = data.ticket_url; },
                        onError: () => {
                            Swal.fire({ icon: 'error', text: 'Pembayaran gagal. Anda tetap bisa melanjutkan dari tiket antrean.' })
                                .then(() => { window.location.href = data.ticket_url; });
                        },
                        onClose: () => { window.location.href = data.ticket_url; }
                    });
                } else {
                    window.location.href = data.ticket_url;
                }
            } catch (err) {
                console.error(err);
                Swal.fire({ icon: 'error', title: 'Error Koneksi', text: 'Terjadi kesalahan saat menghubungi server.' });
                btn.disabled = false;
                selectPaymentChoice(paymentChoice);
            }
        }
    </script>
</body>
</html>

