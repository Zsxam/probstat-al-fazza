@extends('layouts.main')

@section('content')
    <div class="max-w-6xl my-10 mx-auto px-5 flex flex-col lg:flex-row gap-8 items-start">
        <div class="flex-2 bg-white p-8 rounded-lg shadow-[0_2px_10px_rgba(0,0,0,0.05)] w-full">
            <h2 class="text-primary-brown border-b-2 border-border-light pb-2.5 mb-5 mt-0 font-bold text-2xl">Informasi Pemesan</h2>
            <form id="checkoutForm" class="text-sm">
                
                <div class="flex gap-4 mb-6 flex-wrap text-sm">
                    <div class="flex-1 min-w-48 mb-4">
                        <label class="block mb-1.5 font-medium text-sm">Nama Pemesan *</label>
                        <input type="text" id="nama" required placeholder="Masukkan nama lengkap" class="form-input">
                    </div>
                    
                    <div class="flex-1 min-w-48 mb-4">
                        <label class="block mb-1.5 font-medium text-sm">Email *</label>
                        <input type="email" id="email" required placeholder="Masukkan email aktif" class="form-input">
                    </div>
                    
                    <div class="flex-1 min-w-48 mb-4">
                        <label class="block mb-1.5 font-medium text-sm">No. WhatsApp *</label>
                        <input type="tel" id="nohp" required placeholder="Contoh: 081234567890" class="form-input" maxlength="13" oninput="updateCharCount('nohp', 13)">
                        <div class="text-right text-xs text-gray-400 mt-1"><span id="nohp-count">0</span>/13</div>
                    </div>
                </div>

                <h2 class="text-primary-brown border-b-2 border-border-light pb-2.5 mb-5 mt-8 font-bold text-2xl">Informasi Pengiriman</h2>

                <!-- Pilihan 3 Metode Pengiriman Hybrid -->
                <div class="mb-5">
                    <label class="block mb-2 font-bold text-sm text-dark-brown">Pilih Metode Pengiriman *</label>
                    <input type="hidden" id="shipping_method" value="kurir_toko">

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <!-- Opsi 1: Kurir Internal Al-Fazza -->
                        <button type="button" id="card-method-kurir_toko" onclick="selectShippingMethod('kurir_toko')" class="shipping-method-card text-left p-3.5 rounded-xl border-2 border-primary-brown bg-bg-cream/80 cursor-pointer transition hover:border-primary-brown">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="w-8 h-8 rounded-lg bg-primary-brown text-white flex items-center justify-center text-sm">
                                    <i class="fa-solid fa-motorcycle"></i>
                                </span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-orange-100 text-orange-700">Maks. 15 km</span>
                            </div>
                            <div class="font-bold text-sm text-dark-brown">Kurir Al-Fazza</div>
                            <p class="text-[11px] text-text-muted m-0 mt-0.5 leading-snug">≤ 2 km Gratis • &gt; 2 km Rp 5rb + Rp 2,5rb/km. Lacak GPS Live.</p>
                        </button>

                        <!-- Opsi 2: Ekspedisi Luar Kota (Khusus Cookies) -->
                        <button type="button" id="card-method-ekspedisi" onclick="selectShippingMethod('ekspedisi')" class="shipping-method-card text-left p-3.5 rounded-xl border-2 border-border-light bg-white cursor-pointer transition hover:border-primary-brown">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="w-8 h-8 rounded-lg bg-blue-600 text-white flex items-center justify-center text-sm">
                                    <i class="fa-solid fa-box-open"></i>
                                </span>
                                <span id="badge-ekspedisi-elig" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-100 text-blue-700">Khusus Cookies</span>
                            </div>
                            <div class="font-bold text-sm text-dark-brown">Ekspedisi Luar Kota</div>
                            <p class="text-[11px] text-text-muted m-0 mt-0.5 leading-snug">JNE / J&amp;T / Paxel (mulai Rp 18rb). Hanya untuk Cookies tahan lama.</p>
                        </button>

                        <!-- Opsi 3: Ambil di Toko (Pick-Up) -->
                        <button type="button" id="card-method-ambil_toko" onclick="selectShippingMethod('ambil_toko')" class="shipping-method-card text-left p-3.5 rounded-xl border-2 border-border-light bg-white cursor-pointer transition hover:border-primary-brown">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="w-8 h-8 rounded-lg bg-success text-white flex items-center justify-center text-sm">
                                    <i class="fa-solid fa-store"></i>
                                </span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-green-100 text-green-700">Gratis Ongkir</span>
                            </div>
                            <div class="font-bold text-sm text-dark-brown">Ambil di Toko</div>
                            <p class="text-[11px] text-text-muted m-0 mt-0.5 leading-snug">Ambil langsung di Al-Fazza Bakery. Cocok untuk semua produk.</p>
                        </button>
                    </div>

                    <!-- Alert Dinamis Hasil Validasi Ongkir & Radius dari Server -->
                    <div id="shipping-rule-alert" class="hidden mt-3 p-3.5 rounded-xl border text-xs leading-relaxed"></div>
                </div>

                <!-- Pilihan Layanan Ekspedisi (Muncul jika Ekspedisi Luar Kota dipilih) -->
                <div id="expedition-options-block" class="hidden mb-5 bg-blue-50/70 border border-blue-200 rounded-xl p-4">
                    <label for="expedition_service" class="block mb-2 font-bold text-sm text-blue-900">
                        <i class="fa-solid fa-truck-fast mr-1"></i> Pilih Layanan Ekspedisi *
                    </label>
                    <select id="expedition_service" onchange="requestShippingQuote()" class="form-input bg-white font-semibold">
                        <option value="JNE Reguler">JNE Reguler — Rp 18.000 (Estimasi 2-3 hari kerja)</option>
                        <option value="J&T Express">J&amp;T Express — Rp 20.000 (Estimasi 2-3 hari kerja)</option>
                        <option value="Paxel Next-Day">Paxel Next-Day — Rp 28.000 (Estimasi 1 hari kerja / Frozen-Safe)</option>
                    </select>
                    <p class="text-[11px] text-blue-700 m-0 mt-1.5">
                        <i class="fa-solid fa-circle-info"></i> Nomor Resi akan diinput oleh Admin setelah paket diserahkan ke pihak ekspedisi dan muncul di halaman <strong>Lacak Pesanan</strong>.
                    </p>
                </div>

                <!-- Informasi Lokasi Toko (Muncul jika Ambil di Toko dipilih) -->
                <div id="pickup-info-block" class="hidden mb-5 bg-green-50 border border-green-200 rounded-xl p-4">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                        <div>
                            <div class="font-bold text-sm text-green-900 flex items-center gap-1.5">
                                <i class="fa-solid fa-shop text-success"></i> Lokasi Pengambilan Pesanan (Gratis Ongkir)
                            </div>
                            <p class="text-xs text-green-800 m-0 mt-1">
                                <strong>Al-Fazza Bakery</strong> — Jl. Edelweis III No.16 blok J2, Bandung.<br>
                                Tunjukkan Nomor Invoice Anda kepada kasir saat mengambil pesanan.
                            </p>
                        </div>
                        <a href="https://www.google.com/maps/search/?api=1&query=-6.9484908,107.7289165" target="_blank" class="bg-success hover:bg-green-700 text-white px-3.5 py-2 rounded-lg text-xs font-bold no-underline inline-flex items-center gap-1.5 whitespace-nowrap transition">
                            <i class="fa-solid fa-diamond-turn-right"></i> Buka Google Maps
                        </a>
                    </div>
                </div>
                
                <div class="mb-5">
                    <label id="label-tanggal-kirim" class="block mb-1.5 font-medium text-sm">Tanggal Pengiriman *</label>
                    <input type="date" id="tanggal_kirim" required min="{{ date('Y-m-d') }}" class="form-input" onchange="checkSameDayBanner()">
                    <div id="sameday-banner" class="hidden mt-2.5 flex items-center gap-2.5 bg-orange-50 border border-orange-200 text-orange-700 p-3 rounded-lg text-xs font-semibold">
                        <i class="fa-solid fa-bolt text-base text-orange-500"></i>
                        <span><strong>Pengiriman Same-Day Aktif!</strong> Anda dapat melacak posisi kurir secara real-time di peta setelah pesanan dikirim.</span>
                    </div>
                </div>

                <!-- Alur Pengisian Alamat & Pin Peta Tersinkron 2 Arah -->
                <div id="shipping-address-block" class="mb-6 bg-bg-cream/60 border border-border-cream rounded-xl p-4">
                    <div class="flex flex-wrap justify-between items-center gap-2 mb-3">
                        <div>
                            <div class="font-bold text-sm text-dark-brown flex items-center gap-1.5">
                                <i class="fa-solid fa-map-location-dot text-primary-brown"></i> Alamat &amp; Titik Pengiriman *
                            </div>
                            <p class="text-xs text-text-muted m-0 mt-0.5">
                                <strong>Cara mudah:</strong> Tandai titik di peta agar alamat &amp; ongkir terisi otomatis, <em>atau</em> ketik alamat di bawah lalu pin peta akan menyesuaikan otomatis.
                            </p>
                        </div>
                        <button type="button" onclick="useMyCurrentLocation()" class="bg-white hover:bg-border-cream text-dark-brown border border-border-medium px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer transition inline-flex items-center gap-1.5 shadow-xs">
                            <i class="fa-solid fa-location-crosshairs text-danger"></i> Gunakan Lokasi Saya
                        </button>
                    </div>

                    <!-- Step A: Peta Interaktif -->
                    <div class="mb-3">
                        <div id="checkout-pin-map" class="w-full h-60 rounded-xl border border-border-medium overflow-hidden z-10"></div>
                        <input type="hidden" id="destination_lat" value="">
                        <input type="hidden" id="destination_lng" value="">
                        <div class="flex flex-wrap justify-between items-center gap-2 mt-1.5">
                            <div id="pin-status-text" class="text-xs text-text-light">
                                <i class="fa-solid fa-hand-pointer"></i> Klik / geser pin di peta untuk mengisi alamat &amp; menghitung ongkir otomatis.
                            </div>
                            <div id="checkout-distance-badge" class="hidden text-xs font-bold text-primary-brown bg-white px-2.5 py-0.5 rounded-full border border-border-cream"></div>
                        </div>
                    </div>

                    <!-- Step B: Textarea Detail Alamat (Sinkron 2 Arah dengan Peta) -->
                    <div>
                        <div class="flex justify-between items-center mb-1.5">
                            <label for="alamat" class="font-medium text-sm m-0">Detail Alamat Pengiriman *</label>
                            <button type="button" id="btn-geocode-address" onclick="searchAddressOnMap(true)" class="bg-primary-brown hover:bg-dark-brown text-white border-none px-3 py-1 rounded-lg text-xs font-bold cursor-pointer transition inline-flex items-center gap-1.5">
                                <i class="fa-solid fa-magnifying-glass-location"></i> Cari di Peta
                            </button>
                        </div>
                        <textarea id="alamat" rows="3" required maxlength="300" placeholder="Contoh: Jl. Raya Cibiru No. 10, Bandung (atau klik langsung di peta atas, lalu tambahkan nomor rumah/patokan)" class="form-input bg-white" oninput="handleAddressInput()"></textarea>
                        <div class="flex justify-between items-center mt-1">
                            <span id="geocode-sync-hint" class="text-[11px] text-text-light">Alamat &amp; pin peta tersinkron otomatis.</span>
                            <span class="text-xs text-gray-400"><span id="alamat-count">0</span>/300 karakter</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 bg-green-100 p-4 rounded-lg text-success mt-5">
                    <i class="fa-solid fa-shield-halved text-2xl"></i>
                    <p class="m-0 text-sm leading-normal">Pembayaran diproses secara aman dan otomatis melalui Midtrans. <strong>Invoice akan dikirimkan ke Email Anda.</strong></p>
                </div>

                <div class="flex items-center gap-2.5 bg-yellow-100 p-4 rounded-lg text-warning-dark mt-4">
                    <i class="fa-solid fa-triangle-exclamation text-2xl"></i>
                    <p class="m-0 text-sm leading-normal"><strong>Peringatan:</strong> Mohon pastikan memilih metode pembayaran yang tepat. Metode pembayaran tidak dapat diubah setelah Anda melanjutkan ke halaman Midtrans.</p>
                </div>
                
            </form>
        </div>

        <div class="flex-1 sticky top-5 w-full">
            <div class="bg-white rounded-lg overflow-hidden shadow-[0_2px_10px_rgba(0,0,0,0.05)] mb-5">
                <div class="bg-primary-brown text-white p-4">
                    <h3 class="m-0 text-lg font-bold">Ringkasan Pesanan</h3>
                </div>
                
                <div class="p-5 border-b border-dashed border-border-light" id="checkout-order-list">
                    </div>

                <div class="p-5">
                    <div class="flex justify-between mb-2.5 text-sm">
                        <span>Total Harga Produk</span>
                        <span id="checkout-subtotal">Rp 0</span>
                    </div>
                    <div class="flex justify-between items-start mb-2.5 text-sm">
                        <div>
                            <span>Ongkos Kirim</span>
                            <span id="checkout-shipping-label" class="block text-[11px] text-text-light">Kurir Al-Fazza</span>
                        </div>
                        <span id="checkout-shipping-cost" class="font-semibold text-dark-brown">Gratis (Rp 0)</span>
                    </div>
                    <div class="flex justify-between text-lg font-bold text-dark-brown mt-4 border-t-2 border-border-light pt-4">
                        <span>Total Bayar</span>
                        <span id="checkout-grandtotal">Rp 0</span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg overflow-hidden shadow-[0_2px_10px_rgba(0,0,0,0.05)] mb-5">
                <div class="bg-primary-brown text-white p-4">
                    <h3 class="m-0 text-lg font-bold">Catatan</h3>
                </div>
                <textarea id="catatan" rows="3" maxlength="200" placeholder="Tulis catatan pesanan (Opsional)" class="w-full border-none p-5 resize-none outline-none font-inherit" oninput="updateCharCount('catatan', 200)"></textarea>
                <div class="text-right text-xs text-gray-400 px-5 pb-3"><span id="catatan-count">0</span>/200 karakter</div>
            </div>

            <button type="button" class="w-full bg-btn-navy text-white p-4 border-none rounded-xl text-base sm:text-lg font-bold cursor-pointer transition-colors duration-300 hover:bg-btn-navy-hover flex justify-center items-center gap-2.5 shadow-[0_4px_6px_rgba(0,0,0,0.1)] mt-5" onclick="payNow()">
                <i class="fa-solid fa-credit-card"></i> PESAN &amp; BAYAR SEKARANG
            </button>
            <a href="/" class="w-full mt-3 py-3 px-4 rounded-xl text-sm font-bold text-text-muted hover:text-dark-brown bg-white hover:bg-bg-cream border border-border-medium transition flex items-center justify-center no-underline">
                Batal &amp; Kembali ke Beranda
            </a>
        </div>
    </div>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://app{{ config('midtrans.is_production') ? '' : '.sandbox' }}.midtrans.com/snap/snap.js" data-client-key="{{ config('midtrans.client_key') }}"></script>
    <script>
        const CHECKOUT_FORM_DRAFT_KEY = 'alfazza_checkout_form_draft';
        const CHECKOUT_DRAFT_FIELDS = ['nama', 'email', 'nohp', 'alamat', 'tanggal_kirim', 'catatan'];

        function saveCheckoutFormDraft() {
            try {
                const payload = {};
                CHECKOUT_DRAFT_FIELDS.forEach((id) => {
                    const el = document.getElementById(id);
                    if (el) payload[id] = el.value;
                });
                localStorage.setItem(CHECKOUT_FORM_DRAFT_KEY, JSON.stringify(payload));
            } catch (_) {}
        }

        function restoreCheckoutFormDraft() {
            try {
                const raw = localStorage.getItem(CHECKOUT_FORM_DRAFT_KEY);
                if (!raw) return;
                const payload = JSON.parse(raw);
                if (!payload || typeof payload !== 'object') return;
                CHECKOUT_DRAFT_FIELDS.forEach((id) => {
                    const el = document.getElementById(id);
                    if (el && typeof payload[id] === 'string' && payload[id] !== '') {
                        el.value = payload[id];
                    }
                });
                if (typeof updateCharCount === 'function') {
                    updateCharCount('nohp', 13);
                    updateCharCount('catatan', 200);
                }
            } catch (_) {}
        }

        document.addEventListener('DOMContentLoaded', () => {
            restoreCheckoutFormDraft();
            CHECKOUT_DRAFT_FIELDS.forEach((id) => {
                const el = document.getElementById(id);
                if (el) {
                    el.addEventListener('input', saveCheckoutFormDraft);
                    el.addEventListener('change', saveCheckoutFormDraft);
                }
            });
        });

        const STORE_POS = [-6.9484908, 107.7289165];
        const SHIPPING_QUOTE_URL = "{{ route('api.checkout.shipping-quote') }}";
        let checkoutMap = null;
        let checkoutPin = null;
        let checkoutRouteLine = null;
        let geocodeDebounceTimer = null;
        let isUpdatingFromMap = false;
        let lastMeasuredRoadKm = null;

        window.checkoutShippingState = {
            allowed: true,
            message: '',
            all_cookies: false,
            shipping_method: 'kurir_toko',
            expedition_service: null,
            shipping_distance_km: null,
            shipping_cost: 0,
            subtotal: 0,
            grand_total: 0
        };

        function checkSameDayBanner() {
            const val = document.getElementById('tanggal_kirim')?.value;
            const method = document.getElementById('shipping_method')?.value || 'kurir_toko';
            const today = "{{ date('Y-m-d') }}";
            const banner = document.getElementById('sameday-banner');
            if (!banner) return;
            if (val === today && method === 'kurir_toko') {
                banner.classList.remove('hidden');
            } else {
                banner.classList.add('hidden');
            }
        }

        function selectShippingMethod(method) {
            const hiddenInput = document.getElementById('shipping_method');
            if (hiddenInput) hiddenInput.value = method;
            window.checkoutShippingState.shipping_method = method;

            document.querySelectorAll('.shipping-method-card').forEach(card => {
                card.classList.remove('border-primary-brown', 'bg-bg-cream/80', 'shadow-sm');
                card.classList.add('border-border-light', 'bg-white');
            });

            const activeCard = document.getElementById('card-method-' + method);
            if (activeCard) {
                activeCard.classList.remove('border-border-light', 'bg-white');
                activeCard.classList.add('border-primary-brown', 'bg-bg-cream/80', 'shadow-sm');
            }

            const expBlock = document.getElementById('expedition-options-block');
            const pickupBlock = document.getElementById('pickup-info-block');
            const addrBlock = document.getElementById('shipping-address-block');
            const alamatEl = document.getElementById('alamat');
            const labelTanggal = document.getElementById('label-tanggal-kirim');

            if (expBlock) expBlock.classList.toggle('hidden', method !== 'ekspedisi');
            if (pickupBlock) pickupBlock.classList.toggle('hidden', method !== 'ambil_toko');
            if (addrBlock) addrBlock.classList.toggle('hidden', method === 'ambil_toko');
            if (alamatEl) alamatEl.required = (method !== 'ambil_toko');
            if (labelTanggal) {
                labelTanggal.textContent = method === 'ambil_toko' ? 'Tanggal Pengambilan di Toko *' : 'Tanggal Pengiriman *';
            }

            if (method !== 'ambil_toko' && checkoutMap) {
                setTimeout(() => checkoutMap.invalidateSize(), 150);
            }

            checkSameDayBanner();
            requestShippingQuote();
        }

        function renderShippingQuoteUI(quote) {
            const alertBox = document.getElementById('shipping-rule-alert');
            const shippingCostEl = document.getElementById('checkout-shipping-cost');
            const shippingLabelEl = document.getElementById('checkout-shipping-label');
            const grandTotalEl = document.getElementById('checkout-grandtotal');
            const subtotalEl = document.getElementById('checkout-subtotal');
            const ekspBadge = document.getElementById('badge-ekspedisi-elig');

            if (ekspBadge) {
                if (quote.all_cookies) {
                    ekspBadge.textContent = 'Tersedia (Cookies)';
                    ekspBadge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-green-100 text-green-700';
                } else {
                    ekspBadge.textContent = 'Khusus Cookies';
                    ekspBadge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-gray-100 text-gray-500';
                }
            }

            if (subtotalEl && typeof quote.subtotal === 'number') {
                subtotalEl.textContent = `Rp ${quote.subtotal.toLocaleString('id-ID')}`;
            }

            if (shippingLabelEl) {
                if (quote.shipping_method === 'ambil_toko') {
                    shippingLabelEl.textContent = 'Ambil di Toko (Pick-Up)';
                } else if (quote.shipping_method === 'ekspedisi') {
                    shippingLabelEl.textContent = quote.expedition_service ? `Ekspedisi (${quote.expedition_service})` : 'Ekspedisi Luar Kota';
                } else {
                    shippingLabelEl.textContent = quote.distance_km !== null
                        ? `Kurir Al-Fazza (~${quote.distance_km} km)`
                        : 'Kurir Al-Fazza (tandai peta)';
                }
            }

            if (shippingCostEl) {
                if (!quote.allowed) {
                    shippingCostEl.textContent = 'Tidak Tersedia';
                    shippingCostEl.className = 'font-bold text-danger';
                } else if (quote.shipping_cost === 0) {
                    shippingCostEl.textContent = 'Gratis (Rp 0)';
                    shippingCostEl.className = 'font-bold text-success';
                } else {
                    shippingCostEl.textContent = `Rp ${quote.shipping_cost.toLocaleString('id-ID')}`;
                    shippingCostEl.className = 'font-bold text-dark-brown';
                }
            }

            if (grandTotalEl && typeof quote.grand_total === 'number') {
                grandTotalEl.textContent = `Rp ${quote.grand_total.toLocaleString('id-ID')}`;
            }

            if (alertBox) {
                if (!quote.allowed) {
                    let quickActions = `<button type="button" onclick="selectShippingMethod('ambil_toko')" class="mt-2 mr-2 bg-success hover:bg-green-700 text-white border-none px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer"><i class="fa-solid fa-store mr-1"></i> Pindah ke Ambil di Toko (Gratis)</button>`;
                    if (quote.shipping_method === 'kurir_toko' && quote.all_cookies) {
                        quickActions = `<button type="button" onclick="selectShippingMethod('ekspedisi')" class="mt-2 mr-2 bg-blue-600 hover:bg-blue-700 text-white border-none px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer"><i class="fa-solid fa-box-open mr-1"></i> Pindah ke Ekspedisi Luar Kota</button>` + quickActions;
                    }
                    alertBox.className = 'mt-3 p-3.5 rounded-xl border border-red-300 bg-red-50 text-red-800 text-xs leading-relaxed';
                    alertBox.innerHTML = `<div class="font-bold mb-1"><i class="fa-solid fa-circle-exclamation mr-1"></i> Pengiriman Belum Memenuhi Syarat</div><div>${quote.message}</div><div class="flex flex-wrap">${quickActions}</div>`;
                } else {
                    alertBox.className = 'mt-3 p-3 rounded-xl border border-green-200 bg-green-50 text-green-800 text-xs leading-relaxed flex items-center gap-2';
                    alertBox.innerHTML = `<i class="fa-solid fa-circle-check text-success text-sm"></i><span>${quote.message}</span>`;
                }
                alertBox.classList.remove('hidden');
            }
        }

        async function requestShippingQuote() {
            const rawCart = JSON.parse(localStorage.getItem('alfazza_cart')) || [];
            const currentCart = rawCart
                .map(i => ({ id: parseInt(i?.id, 10), quantity: Math.max(1, parseInt(i?.quantity, 10) || 1) }))
                .filter(i => !isNaN(i.id) && i.id > 0);
            if (currentCart.length === 0) return;

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const method = document.getElementById('shipping_method')?.value || 'kurir_toko';
            const latVal = document.getElementById('destination_lat')?.value;
            const lngVal = document.getElementById('destination_lng')?.value;
            const expService = document.getElementById('expedition_service')?.value || 'JNE Reguler';

            try {
                const res = await fetch(SHIPPING_QUOTE_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        items: currentCart,
                        shipping_method: method,
                        destination_lat: latVal ? parseFloat(latVal) : null,
                        destination_lng: lngVal ? parseFloat(lngVal) : null,
                        expedition_service: method === 'ekspedisi' ? expService : null,
                        shipping_distance_km: lastMeasuredRoadKm
                    })
                });
                if (!res.ok) return;
                const quote = await res.json();
                window.checkoutShippingState = {
                    ...quote,
                    shipping_distance_km: quote.distance_km
                };
                renderShippingQuoteUI(quote);
            } catch (err) {
                console.warn('Shipping quote error:', err);
            }
        }

        async function updateCheckoutDistancePreview(lat, lng) {
            const badge = document.getElementById('checkout-distance-badge');
            if (!badge) return;

            // Gambar preview jalur motor tercepat (OSM routed-bike + fallback OSRM driving) & pilih rute terpendek
            const coords = `${STORE_POS[1]},${STORE_POS[0]};${lng},${lat}`;
            const endpoints = [
                `https://routing.openstreetmap.de/routed-bike/route/v1/driving/${coords}?overview=simplified&geometries=geojson&alternatives=true`,
                `https://router.project-osrm.org/route/v1/driving/${coords}?overview=simplified&geometries=geojson&alternatives=true`
            ];

            let bestRoute = null;
            for (const url of endpoints) {
                try {
                    const res = await fetch(url);
                    if (!res.ok) continue;
                    const data = await res.json();
                    if (data.code === 'Ok' && Array.isArray(data.routes) && data.routes.length > 0) {
                        bestRoute = data.routes.reduce((a, b) => (b.distance < a.distance ? b : a));
                        break;
                    }
                } catch (_) {}
            }

            if (bestRoute) {
                const kmNum = parseFloat((bestRoute.distance / 1000).toFixed(2));
                lastMeasuredRoadKm = kmNum;
                const km = kmNum.toFixed(1);
                const mins = Math.max(4, Math.ceil((kmNum / 24) * 60));
                badge.innerHTML = `<i class="fa-solid fa-route"></i> Jarak jalan: ~${km} km (±${mins} mnt)`;
                badge.classList.remove('hidden');

                const latLngs = bestRoute.geometry.coordinates.map(c => [c[1], c[0]]);
                if (checkoutRouteLine) {
                    checkoutRouteLine.setLatLngs(latLngs);
                } else if (checkoutMap) {
                    checkoutRouteLine = L.polyline(latLngs, { color: '#a67c52', weight: 3.5, dashArray: '6, 6', opacity: 0.85 }).addTo(checkoutMap);
                }
            } else {
                // Fallback Haversine jika kedua router sedang sibuk
                const R = 6371;
                const dLat = (lat - STORE_POS[0]) * Math.PI / 180;
                const dLon = (lng - STORE_POS[1]) * Math.PI / 180;
                const a = Math.sin(dLat / 2) ** 2 + Math.cos(STORE_POS[0] * Math.PI / 180) * Math.cos(lat * Math.PI / 180) * Math.sin(dLon / 2) ** 2;
                const km = (R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a))).toFixed(1);
                lastMeasuredRoadKm = null;
                badge.innerHTML = `<i class="fa-solid fa-route"></i> Estimasi jarak: ~${km} km`;
                badge.classList.remove('hidden');
            }
            requestShippingQuote();
        }

        async function reverseGeocodeToAddress(lat, lng) {
            const hint = document.getElementById('geocode-sync-hint');
            const alamatEl = document.getElementById('alamat');
            if (!alamatEl) return;

            if (hint) hint.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-primary-brown"></i> Mengambil alamat dari titik peta...';

            try {
                const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}&accept-language=id`;
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) throw new Error('Reverse geocode failed');
                const data = await res.json();

                if (data && data.display_name) {
                    const cleanAddress = data.display_name.substring(0, 300);
                    isUpdatingFromMap = true;
                    alamatEl.value = cleanAddress;
                    if (typeof updateCharCount === 'function') updateCharCount('alamat', 300);
                    setTimeout(() => { isUpdatingFromMap = false; }, 100);

                    if (hint) hint.innerHTML = '<span class="text-success font-semibold"><i class="fa-solid fa-check"></i> Alamat diisi otomatis dari peta (bisa ditambah patokan/no. rumah).</span>';
                } else {
                    if (hint) hint.textContent = 'Koordinat ditandai. Silakan lengkapi detail alamat secara manual.';
                }
            } catch (err) {
                console.warn('Reverse geocoding error:', err);
                if (hint) hint.textContent = 'Koordinat ditandai. Silakan ketik detail alamat Anda.';
            }
        }

        function setCheckoutPin(lat, lng, shouldFillAddress = true) {
            document.getElementById('destination_lat').value = lat.toFixed(7);
            document.getElementById('destination_lng').value = lng.toFixed(7);
            document.getElementById('pin-status-text').innerHTML = `<span class="text-success font-semibold"><i class="fa-solid fa-circle-check"></i> Titik ditandai (${lat.toFixed(5)}, ${lng.toFixed(5)})</span>`;

            if (checkoutPin) {
                checkoutPin.setLatLng([lat, lng]);
            } else if (checkoutMap) {
                checkoutPin = L.marker([lat, lng], { draggable: true }).addTo(checkoutMap);
                checkoutPin.on('dragend', () => {
                    const p = checkoutPin.getLatLng();
                    setCheckoutPin(p.lat, p.lng, true);
                });
            }

            updateCheckoutDistancePreview(lat, lng);

            if (shouldFillAddress) {
                reverseGeocodeToAddress(lat, lng);
            }
        }

        function handleAddressInput() {
            if (typeof updateCharCount === 'function') updateCharCount('alamat', 300);
            if (isUpdatingFromMap) return;

            clearTimeout(geocodeDebounceTimer);
            const val = (document.getElementById('alamat')?.value || '').trim();
            if (val.length < 6) return;

            const hint = document.getElementById('geocode-sync-hint');
            if (hint) hint.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-primary-brown"></i> Menyelaraskan peta dengan alamat...';

            geocodeDebounceTimer = setTimeout(() => {
                searchAddressOnMap(false);
            }, 1100);
        }

        async function searchAddressOnMap(showNotFoundAlert = false) {
            const val = (document.getElementById('alamat')?.value || '').trim();
            const hint = document.getElementById('geocode-sync-hint');
            const btn = document.getElementById('btn-geocode-address');

            if (val.length < 3) {
                if (showNotFoundAlert) {
                    Swal.fire({ icon: 'warning', text: 'Ketik alamat terlebih dahulu sebelum mencari di peta.' });
                }
                return;
            }

            if (btn) btn.disabled = true;
            if (hint) hint.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-primary-brown"></i> Mencari lokasi alamat di peta...';

            try {
                // Prioritaskan area Indonesia (bias viewbox sekitar Bandung Raya agar hasil akurat)
                const query = encodeURIComponent(val);
                const url = `https://nominatim.openstreetmap.org/search?format=jsonv2&countrycodes=id&limit=1&q=${query}`;
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) throw new Error('Geocode search failed');
                const results = await res.json();

                if (Array.isArray(results) && results.length > 0) {
                    const lat = parseFloat(results[0].lat);
                    const lng = parseFloat(results[0].lon);
                    setCheckoutPin(lat, lng, false); // Jangan timpa ketikan detail user!
                    if (checkoutMap) checkoutMap.setView([lat, lng], 16);
                    if (hint) hint.innerHTML = '<span class="text-success font-semibold"><i class="fa-solid fa-map-pin"></i> Pin peta berhasil diarahkan ke lokasi alamat Anda!</span>';
                } else {
                    if (hint) hint.innerHTML = '<span class="text-orange-600"><i class="fa-solid fa-circle-info"></i> Alamat spesifik belum ditemukan di peta. Anda bisa geser pin manual di peta.</span>';
                    if (showNotFoundAlert) {
                        Swal.fire({ icon: 'info', title: 'Lokasi Belum Ditemukan', text: 'Coba tulis nama jalan/kecamatan/kota yang lebih umum, atau klik langsung pada peta.' });
                    }
                }
            } catch (err) {
                console.warn('Forward geocoding error:', err);
                if (hint) hint.textContent = 'Gagal mencari peta otomatis. Anda tetap bisa klik peta secara manual.';
            } finally {
                if (btn) btn.disabled = false;
            }
        }

        function useMyCurrentLocation() {
            if (!navigator.geolocation) {
                Swal.fire({ icon: 'warning', text: 'Browser Anda tidak mendukung fitur lokasi GPS.' });
                return;
            }
            const pinStatus = document.getElementById('pin-status-text');
            if (pinStatus) pinStatus.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mendeteksi posisi GPS Anda...';

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    setCheckoutPin(pos.coords.latitude, pos.coords.longitude, true);
                    if (checkoutMap) checkoutMap.setView([pos.coords.latitude, pos.coords.longitude], 16);
                },
                () => {
                    if (pinStatus) pinStatus.textContent = 'Izin GPS ditolak. Klik peta atau ketik alamat secara manual.';
                    Swal.fire({ icon: 'info', text: 'Izin lokasi ditolak. Anda bisa klik langsung di peta atau mengetik alamat di bawah.' });
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        }

        document.addEventListener("DOMContentLoaded", function() {
            if (typeof renderCheckoutSummary === "function") {
                renderCheckoutSummary();
            }
            checkSameDayBanner();
            requestShippingQuote();

            const mapEl = document.getElementById('checkout-pin-map');
            if (mapEl && typeof L !== 'undefined') {
                checkoutMap = L.map('checkout-pin-map').setView(STORE_POS, 14);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap'
                }).addTo(checkoutMap);

                const storeIcon = L.divIcon({
                    html: '<div style="background:#4a3b32;color:#fff;width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:3px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,0.3);font-size:14px;"><i class="fa-solid fa-store"></i></div>',
                    className: '', iconSize: [34, 34], iconAnchor: [17, 17]
                });

                L.marker(STORE_POS, { icon: storeIcon })
                    .addTo(checkoutMap).bindPopup('<strong>Al-Fazza Bakery</strong><br>Jl. Edelweis III No.16 blok J2');

                checkoutMap.on('click', (e) => {
                    setCheckoutPin(e.latlng.lat, e.latlng.lng, true);
                });
            }
        });
        const noHpInput = document.getElementById('nohp');

        if (noHpInput) {
            noHpInput.addEventListener("input", function (e) {
                this.value = this.value.replace(/[^0-9]/g, '');
            });
        }
    </script>
@endsection