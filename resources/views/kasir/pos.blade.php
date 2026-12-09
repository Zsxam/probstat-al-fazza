<!DOCTYPE html>
<html lang="id">
<head>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Pesanan non QR - Al-Fazza Bakery</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/logo.png') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body class="bg-bg-gray flex flex-col h-[100dvh] overflow-hidden font-sans text-text-dark">

    <!-- Header Halaman Terpisah Pesanan Produk non QR (serasi dengan halaman produk QR) -->
    <header class="bg-dark-brown text-white py-3.5 px-4 sm:px-5 flex justify-between items-center gap-3 shadow-[0_2px_10px_rgba(0,0,0,0.1)] z-30 shrink-0">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('kasir.nonqr.index') }}" class="bg-primary-brown hover:opacity-90 text-white no-underline py-1.5 px-3 rounded-lg text-xs sm:text-sm font-bold inline-flex items-center gap-1.5 transition shrink-0">
                <i class="fa-solid fa-arrow-left"></i>
                <span class="hidden sm:inline">Panel Pesanan non QR</span>
                <span class="sm:hidden">Kembali</span>
            </a>
            <div class="flex items-center gap-2.5 min-w-0">
                <img src="{{ asset('assets/img/logo.png') }}" alt="AL-FAZZA BAKERY" class="w-8 h-8 sm:w-9 sm:h-9 rounded-full object-cover bg-white p-0.5 shrink-0">
                <div class="min-w-0">
                    <h1 class="m-0 text-base sm:text-xl tracking-wide font-bold leading-tight truncate">
                        <i class="fa-solid fa-cash-register text-primary-brown"></i> Pesanan non QR
                    </h1>
                    <p class="m-0 text-[10px] sm:text-xs text-white/80 font-semibold tracking-wider truncate">AL-FAZZA BAKERY &bull; KATALOG PEMESANAN KASIR</p>
                </div>
            </div>
        </div>
        <div class="hidden md:flex items-center gap-3 text-xs sm:text-sm shrink-0">
            <span class="text-white/90"><i class="fa-solid fa-user-tie text-primary-brown mr-1"></i> Kasir: <strong>{{ Auth::user()->name ?? 'Kasir' }}</strong></span>
        </div>
    </header>

    <div class="flex flex-1 overflow-hidden relative">
        <!-- Katalog Produk (Tampilan sama seperti Pesanan QR) -->
        <div class="flex-[2] px-3 sm:px-5 pb-20 md:pb-6 overflow-y-auto bg-bg-cream w-full">
            <div class="sticky top-0 z-20 -mx-3 sm:-mx-5 px-3 sm:px-5 pt-3 pb-2.5 sm:pt-4 sm:pb-3 mb-3 bg-bg-cream border-b border-border-cream/60">
                <div class="relative flex items-center">
                    <i class="fa-solid fa-magnifying-glass absolute left-4 text-primary-brown pointer-events-none text-sm"></i>
                    <input type="text" id="pos-search-input" class="w-full py-2.5 sm:py-3 pl-10 pr-10 border border-border-medium rounded-xl text-sm sm:text-base outline-none transition duration-200 bg-white focus:border-primary-brown focus:ring-2 focus:ring-primary-brown/20 shadow-xs" placeholder="Cari roti atau kue...">
                    <button type="button" id="pos-search-clear" aria-label="Hapus pencarian" class="hidden absolute right-3 w-7 h-7 rounded-full bg-bg-cream text-text-medium hover:bg-border-light hover:text-dark-brown items-center justify-center border-none cursor-pointer transition">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-[repeat(auto-fill,minmax(175px,1fr))] gap-3 sm:gap-4" id="pos-product-grid">
                @foreach($products as $p)
                    <div class="pos-card relative bg-white rounded-xl overflow-hidden shadow-[0_2px_8px_rgba(0,0,0,0.06)] cursor-pointer border-2 border-transparent transition duration-200 hover:border-primary-brown hover:-translate-y-0.5 select-none flex flex-col"
                         data-id="{{ $p->id }}"
                         data-nama="{{ $p->nama }}"
                         data-harga="{{ $p->harga }}"
                         data-stok="{{ $p->stok }}"
                         onclick="handlePosCardAdd(this)">
                        <div class="relative aspect-square w-full overflow-hidden bg-bg-cream/60 flex items-center justify-center">
                            <img loading="lazy" src="{{ asset($p->gambar) }}" alt="{{ $p->nama }}" class="w-full h-full object-contain object-center transition-transform duration-300">
                            <div id="pos-stepper-{{ $p->id }}"
                                 class="absolute bottom-2 right-2 z-10 h-7 rounded-full bg-[#4a3728] text-white inline-flex items-center justify-end shadow-md border-2 border-white transition-all duration-200 overflow-hidden">
                                <button type="button"
                                        id="pos-dec-{{ $p->id }}"
                                        onclick="event.stopPropagation(); adjustPosCardQty('{{ $p->id }}', -1)"
                                        aria-label="Kurangi {{ $p->nama }}"
                                        class="hidden w-6 h-6 rounded-full bg-transparent hover:bg-white/15 text-white border-none items-center justify-center cursor-pointer text-[11px] shrink-0">
                                    <i class="fa-solid fa-minus"></i>
                                </button>
                                <span id="pos-qty-badge-{{ $p->id }}" class="hidden min-w-[18px] text-center text-xs font-extrabold leading-none px-0.5 select-none">0</span>
                                <button type="button"
                                        onclick="event.stopPropagation(); handlePosCardAdd(this.closest('.pos-card'))"
                                        aria-label="Tambah {{ $p->nama }}"
                                        class="w-6 h-6 rounded-full bg-transparent hover:bg-white/15 text-white border-none inline-flex items-center justify-center cursor-pointer text-[11px] shrink-0">
                                    <i id="pos-add-icon-{{ $p->id }}" class="fa-solid fa-cart-shopping"></i>
                                </button>
                            </div>
                        </div>
                        <div class="p-2.5 sm:p-3 text-center flex-1 flex flex-col justify-between">
                            <div class="pos-card-title font-bold text-[0.85rem] sm:text-[0.95rem] text-text-dark mb-1 leading-snug line-clamp-2">{{ $p->nama }}</div>
                            <div>
                                <div class="text-primary-brown font-extrabold text-sm sm:text-base">Rp {{ number_format($p->harga, 0, ',', '.') }}</div>
                                <div class="text-[0.72rem] sm:text-[0.8rem] text-text-light mt-0.5" id="stok-display-{{ $p->id }}">Sisa: {{ $p->stok }} pcs</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div id="pos-search-empty" class="hidden text-center py-12 px-4 text-text-light">
                <i class="fa-solid fa-magnifying-glass text-3xl text-primary-brown/60 mb-2.5"></i>
                <p class="font-bold text-text-dark m-0 mb-1">Produk tidak ditemukan</p>
                <p class="text-xs sm:text-sm m-0 mb-3">Coba kata kunci lain atau tampilkan semua menu.</p>
                <button type="button" id="pos-search-reset" class="bg-primary-brown text-white border-none py-2 px-4 rounded-lg text-xs sm:text-sm font-bold cursor-pointer hover:bg-dark-brown transition">
                    Tampilkan Semua Menu
                </button>
            </div>
        </div>

        <!-- Mobile Overlay -->
        <div id="pos-cart-overlay" class="fixed inset-0 bg-black/50 z-[1400] hidden md:hidden"></div>

        <!-- Panel Keranjang Pesanan non QR -->
        <div id="pos-cart-panel" class="fixed top-0 right-0 w-80 sm:w-96 h-[100dvh] md:h-full transform translate-x-full md:relative md:translate-x-0 md:w-88 lg:w-96 transition-transform z-[1500] bg-white border-l border-border-light flex flex-col min-h-0 shadow-[-2px_0_10px_rgba(0,0,0,0.05)] shrink-0">
            <div class="p-4 sm:p-5 bg-bg-light border-b border-border-light flex justify-between md:justify-center items-center text-center shrink-0">
                <div>
                    <h3 class="m-0 text-base sm:text-lg font-bold flex items-center justify-center gap-2">
                        <i class="fa-solid fa-basket-shopping text-primary-brown"></i>
                        <span>Keranjang Pesanan</span>
                    </h3>
                    <p class="text-text-light text-xs m-0 mt-0.5">Kasir: {{ Auth::user()->name ?? 'Kasir' }}</p>
                </div>
                <button id="close-pos-cart" type="button" class="md:hidden bg-transparent border-none text-2xl cursor-pointer text-text-dark">
                    <i class="fa-solid fa-times"></i>
                </button>
            </div>

            @if(isset($tables) && $tables->count() > 0)
                @php
                    $occupiedCount = $tables->filter(fn ($t) => $t->status === 'terisi' || ($t->active_orders_count ?? 0) > 0)->count();
                    $availableCount = $tables->count() - $occupiedCount;
                @endphp
                <div class="px-4 py-3 bg-bg-cream/60 border-b border-border-light shrink-0">
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label for="pos-table-select" class="block text-[11px] font-bold text-text-medium uppercase tracking-wider m-0">
                            <i class="fa-solid fa-chair text-primary-brown mr-1"></i> Pilih Meja
                        </label>
                        <div class="flex items-center gap-1.5 text-[10px] font-bold">
                            <span class="px-2 py-0.5 rounded-full bg-green-100 text-green-800">{{ $availableCount }} Kosong</span>
                            @if($occupiedCount > 0)
                                <span class="px-2 py-0.5 rounded-full bg-orange-100 text-orange-800">{{ $occupiedCount }} Terisi</span>
                            @endif
                        </div>
                    </div>
                    <select id="pos-table-select" class="w-full py-2 px-2.5 border border-border-medium rounded-lg text-xs font-semibold bg-white text-dark-brown outline-none focus:border-primary-brown cursor-pointer">
                        <option value="">Bawa Pulang / Tanpa Meja</option>
                        @foreach($tables as $tb)
                            @php
                                $tbHasQrActive = ($tb->active_orders_count ?? 0) > 0;
                                $tbIsOccupied = $tb->status === 'terisi' || $tbHasQrActive;
                            @endphp
                            <option value="{{ $tb->nomor_meja }}" @disabled($tbIsOccupied)>
                                @if($tbIsOccupied)
                                    {{ $tb->nomor_meja }} — Sedang Terisi ({{ $tbHasQrActive ? 'Pesanan QR' : 'Pesanan non QR' }})
                                @else
                                    {{ $tb->nomor_meja }} ({{ $tb->kapasitas }} Kursi) — Tersedia
                                @endif
                            </option>
                        @endforeach
                    </select>
                    @if($availableCount === 0)
                        <div class="mt-1.5 text-[11px] font-semibold text-amber-800 bg-amber-50 border border-amber-200 rounded-md px-2.5 py-1 flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-info text-amber-600"></i>
                            <span>Semua meja sedang terisi — hanya tersedia Bawa Pulang.</span>
                        </div>
                    @endif
                </div>
            @endif

            <div class="flex-1 min-h-0 overflow-y-auto p-4 sm:p-5" id="pos-cart-items"></div>

            <div class="p-4 sm:p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] bg-bg-light border-t border-border-light shrink-0">
                <div class="flex justify-between mb-3.5 text-base sm:text-lg font-bold text-text-dark">
                    <span>Total Tagihan:</span>
                    <span id="pos-grand-total" class="text-danger">Rp 0</span>
                </div>

                <form action="{{ route('kasir.proses') }}" method="POST" id="form-pos">
                    @csrf
                    <input type="hidden" name="cart_data" id="cart-data-input">
                    <input type="hidden" name="payment_method" id="input-method" value="Cash">

                    <button type="button" class="w-full bg-[#4a3728] hover:bg-[#3a2a1e] text-white border-none py-3.5 px-4 rounded-xl text-sm sm:text-base font-bold cursor-pointer transition duration-300 flex items-center justify-center gap-2 shadow-sm" onclick="openCashPaymentModal()">
                        <i class="fa-solid fa-money-bill-wave"></i> BAYAR TUNAI
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Floating Action Button Mobile -->
    <button id="fab-cart" type="button" class="fixed bottom-5 right-5 w-14 h-14 bg-[#4a3728] rounded-full flex items-center justify-center text-white md:hidden shadow-lg z-[1300] cursor-pointer border-none hover:bg-[#3a2a1e]">
        <i class="fa-solid fa-shopping-cart text-xl"></i>
        <span id="fab-cart-count" class="absolute -top-1 -right-1 bg-danger text-white text-xs py-0.5 px-1.5 rounded-full font-bold">0</span>
    </button>

    <!-- Modal Pembayaran Tunai (Khusus Pesanan non QR — Tanpa Pembayaran Digital) -->
    <div id="payment-modal" class="hidden fixed inset-0 bg-black/60 z-[2000] justify-center items-center p-4">
        <div class="bg-white p-6 rounded-2xl w-[92%] max-w-lg shadow-[0_10px_30px_rgba(0,0,0,0.2)] max-h-[90vh] overflow-y-auto">
            <h3 class="mt-0 mb-4 border-b-2 border-border-light pb-2.5 text-lg font-bold text-dark-brown flex items-center gap-2">
                <i class="fa-solid fa-money-bill-wave text-success"></i> Detail Pembayaran Tunai
            </h3>
            <div class="text-base sm:text-lg mb-4 flex justify-between items-center bg-bg-cream px-4 py-3 rounded-xl border border-border-cream">
                <span class="font-semibold text-dark-brown">Total Tagihan:</span>
                <strong id="modal-total-text" class="text-danger text-lg sm:text-xl">Rp 0</strong>
            </div>

            <div class="mb-3.5">
                <label for="pos-customer-name" class="block font-bold mb-1 text-xs sm:text-sm text-text-dark">Nama Pelanggan (Opsional)</label>
                <input type="text" id="pos-customer-name" maxlength="100" class="w-full py-2.5 px-3.5 border border-border-medium rounded-lg text-sm outline-none focus:border-primary-brown bg-white" placeholder="Contoh: Budi (kosongkan untuk Pelanggan Toko)">
            </div>

            <div class="mb-3">
                <label for="pos-amount-paid" class="block font-bold mb-1 text-xs sm:text-sm text-text-dark">Uang Diterima (Rp) *</label>
                <input type="number" id="pos-amount-paid" min="0" step="500" oninput="recalcPosChange()" class="w-full py-2.5 px-3.5 border-2 border-border-medium rounded-lg text-base font-bold outline-none focus:border-primary-brown bg-white" placeholder="Masukkan nominal uang tunai...">
                <div class="flex flex-wrap gap-1.5 mt-2">
                    <button type="button" onclick="setQuickCash('exact')" class="py-1 px-2.5 rounded-lg text-xs font-bold bg-bg-cream hover:bg-[#ead8c6] text-dark-brown border border-primary-brown/25 cursor-pointer transition">Uang Pas</button>
                    <button type="button" onclick="setQuickCash(20000)" class="py-1 px-2.5 rounded-lg text-xs font-bold bg-bg-light hover:bg-gray-200 text-text-dark border border-border-medium cursor-pointer transition">Rp 20.000</button>
                    <button type="button" onclick="setQuickCash(50000)" class="py-1 px-2.5 rounded-lg text-xs font-bold bg-bg-light hover:bg-gray-200 text-text-dark border border-border-medium cursor-pointer transition">Rp 50.000</button>
                    <button type="button" onclick="setQuickCash(100000)" class="py-1 px-2.5 rounded-lg text-xs font-bold bg-bg-light hover:bg-gray-200 text-text-dark border border-border-medium cursor-pointer transition">Rp 100.000</button>
                </div>
            </div>

            <div class="mb-5 p-3.5 rounded-xl bg-bg-light border border-border-light flex justify-between items-center">
                <span class="text-sm font-bold text-text-medium">Kembalian:</span>
                <strong id="pos-change-text" class="text-base sm:text-lg font-extrabold text-success">Rp 0</strong>
            </div>

            <div class="flex justify-end gap-2.5">
                <button type="button" class="bg-gray-400 text-white border-none py-2.5 px-5 rounded-lg cursor-pointer font-bold text-sm transition duration-300 hover:bg-gray-500" onclick="closeCashPaymentModal()">Batal</button>
                <button type="button" id="btn-submit-payment" class="w-auto py-2.5 px-5 bg-success text-white border-none rounded-lg font-bold text-sm cursor-pointer transition duration-300 hover:bg-green-700" onclick="submitCashPosPayment()">
                    <i class="fa-solid fa-check mr-1"></i> Bayar &amp; Simpan
                </button>
            </div>
        </div>
    </div>

    <script src="{{ asset('assets/js/script.js') }}?v={{ time() }}"></script>
    <script>
        let currentPosTotal = 0;

        function syncPosCardBadges() {
            document.querySelectorAll('.pos-card').forEach((card) => {
                const id = card.dataset.id;
                const item = (typeof posCart !== 'undefined') ? posCart.find(i => String(i.id) === String(id)) : null;
                const qty = item ? item.qty : 0;

                const decBtn = document.getElementById('pos-dec-' + id);
                const qtyBadge = document.getElementById('pos-qty-badge-' + id);
                const addIcon = document.getElementById('pos-add-icon-' + id);

                if (qty > 0) {
                    card.classList.add('border-primary-brown');
                    card.classList.remove('border-transparent');
                    if (decBtn) { decBtn.classList.remove('hidden'); decBtn.classList.add('inline-flex'); }
                    if (qtyBadge) { qtyBadge.classList.remove('hidden'); qtyBadge.textContent = qty; }
                    if (addIcon) { addIcon.className = 'fa-solid fa-plus'; }
                } else {
                    card.classList.remove('border-primary-brown');
                    card.classList.add('border-transparent');
                    if (decBtn) { decBtn.classList.add('hidden'); decBtn.classList.remove('inline-flex'); }
                    if (qtyBadge) { qtyBadge.classList.add('hidden'); qtyBadge.textContent = '0'; }
                    if (addIcon) { addIcon.className = 'fa-solid fa-cart-shopping'; }
                }
            });
        }

        async function handlePosCardAdd(cardEl) {
            if (!cardEl) return;
            await addToPosCart(cardEl.dataset.id, cardEl.dataset.nama, cardEl.dataset.harga, Number(cardEl.dataset.stok));
            syncPosCardBadges();
        }

        async function adjustPosCardQty(id, delta) {
            if (typeof changePosQty === 'function') {
                await changePosQty(id, delta);
            }
            syncPosCardBadges();
        }

        const _origRenderPosCart = typeof renderPosCart === 'function' ? renderPosCart : null;
        if (_origRenderPosCart) {
            window.renderPosCart = function () {
                _origRenderPosCart();
                syncPosCardBadges();
            };
        }

        function openCashPaymentModal() {
            if (typeof posCart === 'undefined' || posCart.length === 0) {
                return Swal.fire({ icon: 'warning', title: 'Keranjang Kosong', text: 'Silakan pilih produk terlebih dahulu.' });
            }

            currentPosTotal = posCart.reduce((sum, item) => sum + (item.harga * item.qty), 0);
            document.getElementById('modal-total-text').textContent = 'Rp ' + currentPosTotal.toLocaleString('id-ID');

            const paidInput = document.getElementById('pos-amount-paid');
            paidInput.value = currentPosTotal;
            recalcPosChange();

            const btnSubmit = document.getElementById('btn-submit-payment');
            if (btnSubmit) {
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = '<i class="fa-solid fa-check mr-1"></i> Bayar & Simpan';
            }

            const modal = document.getElementById('payment-modal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => paidInput.select(), 60);
        }

        function closeCashPaymentModal() {
            const modal = document.getElementById('payment-modal');
            modal.classList.remove('flex');
            modal.classList.add('hidden');
        }

        function setQuickCash(val) {
            const paidInput = document.getElementById('pos-amount-paid');
            paidInput.value = val === 'exact' ? currentPosTotal : val;
            recalcPosChange();
        }

        function recalcPosChange() {
            const paid = Number(document.getElementById('pos-amount-paid')?.value || 0);
            const changeEl = document.getElementById('pos-change-text');
            const btnSubmit = document.getElementById('btn-submit-payment');
            if (!changeEl) return;

            const diff = paid - currentPosTotal;
            if (diff < 0) {
                changeEl.textContent = 'Kurang Rp ' + Math.abs(diff).toLocaleString('id-ID');
                changeEl.className = 'text-base sm:text-lg font-extrabold text-danger';
                if (btnSubmit) btnSubmit.disabled = true;
            } else {
                changeEl.textContent = 'Rp ' + diff.toLocaleString('id-ID');
                changeEl.className = 'text-base sm:text-lg font-extrabold text-success';
                if (btnSubmit) btnSubmit.disabled = false;
            }
        }

        function submitCashPosPayment() {
            const paid = Number(document.getElementById('pos-amount-paid')?.value || 0);
            if (paid < currentPosTotal) {
                return Swal.fire({ icon: 'warning', title: 'Uang Kurang', text: 'Nominal uang diterima kurang dari total tagihan.' });
            }

            const tableSelect = document.getElementById('pos-table-select');
            const selectedTable = tableSelect ? tableSelect.value : '';
            const customerName = (document.getElementById('pos-customer-name')?.value || '').trim();
            const btnSubmit = document.getElementById('btn-submit-payment');
            const csrfToken = document.querySelector('meta[name="csrf-token"]');

            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin mr-1"></i> Memproses...';
            }

            fetch("/kasir/proses", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": csrfToken.getAttribute('content')
                },
                body: JSON.stringify({
                    cart_data: JSON.stringify(posCart),
                    payment_method: 'Cash',
                    amount_paid: paid,
                    table_number: selectedTable || null,
                    customer_name: customerName || null
                })
            })
            .then(async response => {
                const data = await response.json();
                if (!response.ok) {
                    throw new Error(data.error || data.message || 'Gagal memproses transaksi.');
                }
                return data;
            })
            .then(data => {
                window.location.href = data.redirect_url || ("/kasir/selesai/" + data.transaction_id);
            })
            .catch(error => {
                Swal.fire({ icon: 'error', title: 'Gagal', text: error.message || 'Terjadi kesalahan koneksi server.' });
                if (btnSubmit) {
                    btnSubmit.disabled = false;
                    btnSubmit.innerHTML = '<i class="fa-solid fa-check mr-1"></i> Bayar & Simpan';
                }
            });
        }

        document.addEventListener('DOMContentLoaded', function () {
            const fabCart = document.getElementById('fab-cart');
            const closeCart = document.getElementById('close-pos-cart');
            const cartPanel = document.getElementById('pos-cart-panel');
            const overlay = document.getElementById('pos-cart-overlay');

            function toggleCart() {
                cartPanel.classList.toggle('translate-x-full');
                overlay.classList.toggle('hidden');
            }

            if (fabCart) fabCart.addEventListener('click', toggleCart);
            if (closeCart) closeCart.addEventListener('click', toggleCart);
            if (overlay) overlay.addEventListener('click', toggleCart);

            const searchInput = document.getElementById('pos-search-input');
            const clearBtn = document.getElementById('pos-search-clear');
            const resetBtn = document.getElementById('pos-search-reset');
            const emptyBox = document.getElementById('pos-search-empty');

            function applyPosSearch() {
                const q = (searchInput?.value || '').toLowerCase().trim();
                if (clearBtn) {
                    clearBtn.classList.toggle('hidden', q === '');
                    clearBtn.classList.toggle('inline-flex', q !== '');
                }
                let visible = 0;
                document.querySelectorAll('.pos-card').forEach((card) => {
                    const match = (card.dataset.nama || '').toLowerCase().includes(q);
                    card.style.display = match ? '' : 'none';
                    if (match) visible++;
                });
                if (emptyBox) emptyBox.classList.toggle('hidden', visible > 0);
            }

            searchInput?.addEventListener('input', applyPosSearch);
            clearBtn?.addEventListener('click', () => { searchInput.value = ''; applyPosSearch(); searchInput.focus(); });
            resetBtn?.addEventListener('click', () => { searchInput.value = ''; applyPosSearch(); });

            if (typeof renderPosCart === 'function') renderPosCart();
        });
    </script>
</body>
</html>
