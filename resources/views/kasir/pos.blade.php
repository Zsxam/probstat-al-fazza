<!DOCTYPE html>
<html lang="id">
<head>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mesin Kasir - Al-Fazza Bakery</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/logo.png') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script type="text/javascript"
            src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
            data-client-key="{{ config('midtrans.client_key') }}"></script>
</head>
<body class="bg-bg-gray flex flex-col h-screen overflow-hidden">

    <header class="bg-dark-brown text-white py-3.5 px-5 flex justify-between items-center shadow-[0_2px_10px_rgba(0,0,0,0.1)] z-10 gap-3">
        <div class="flex items-center gap-4">
            <h2 class="m-0 text-lg md:text-2xl whitespace-nowrap"><i class="fa-solid fa-cash-register"></i> POS Al-Fazza</h2>
            <!-- Switcher Tab POS vs Antrean Self-Order -->
            <div class="hidden sm:flex bg-white/10 p-1 rounded-lg gap-1">
                <button type="button" id="tab-pos-manual" onclick="switchPosTab('manual')" class="px-3.5 py-1.5 rounded-md text-xs md:text-sm font-bold border-none cursor-pointer transition bg-primary-brown text-white">
                    <i class="fa-solid fa-store"></i> Kasir Manual
                </button>
                <button type="button" id="tab-pos-selforder" onclick="switchPosTab('selforder')" class="px-3.5 py-1.5 rounded-md text-xs md:text-sm font-bold border-none cursor-pointer transition bg-transparent text-white/80 hover:text-white flex items-center gap-1.5">
                    <i class="fa-solid fa-ticket"></i> Antrean Self-Order
                    <span id="badge-selforder-count" class="bg-danger text-white text-[11px] px-1.5 py-0.5 rounded-full font-extrabold {{ ($pendingSelfOrderCount ?? 0) > 0 ? '' : 'hidden' }}">{{ $pendingSelfOrderCount ?? 0 }}</span>
                </button>
            </div>
        </div>

        <!-- Desktop Actions -->
        <div class="hidden md:flex items-center gap-3">
            <a href="{{ route('queue.display') }}" target="_blank" class="bg-white/15 hover:bg-white/25 text-white py-2 px-3 rounded-[5px] text-xs font-bold transition inline-flex items-center gap-1.5">
                <i class="fa-solid fa-tv"></i> Layar Antrean
            </a>
            <span class="text-sm"><i class="fa-solid fa-user-tie"></i> <strong>{{ Auth::user()->name ?? 'Kasir Tamu' }}</strong></span>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="bg-danger text-white border-none py-2 px-4 rounded-[5px] cursor-pointer font-bold transition duration-300 hover:bg-text-danger-dark text-sm"><i class="fa-solid fa-power-off"></i> Keluar</button>
            </form>
        </div>
        <!-- Mobile Actions -->
        <div class="flex md:hidden items-center gap-2">
            <button type="button" onclick="switchPosTab(currentPosTab === 'manual' ? 'selforder' : 'manual')" class="bg-primary-brown text-white border-none px-2.5 py-1.5 rounded text-xs font-bold cursor-pointer">
                <i class="fa-solid fa-ticket"></i> Kiosk <span id="badge-selforder-mobile" class="ml-1 bg-danger px-1.5 rounded-full">{{ $pendingSelfOrderCount ?? 0 }}</span>
            </button>
            <button id="mobile-settings-btn" class="text-white text-2xl focus:outline-none cursor-pointer bg-transparent border-none">
                <i class="fa-solid fa-gear"></i>
            </button>
        </div>
    </header>

    <!-- VIEW 1: KASIR MANUAL -->
    <div id="pos-manual-view" class="flex flex-1 overflow-hidden relative">
        <div class="flex-[2] p-5 overflow-y-auto bg-bg-cream w-full">
            <input type="text" id="pos-search-input" class="w-full py-3 px-5 border border-border-medium rounded-lg text-base mb-5 outline-none transition duration-300 focus:border-primary-brown focus:ring-2 focus:ring-primary-brown/20" placeholder="Cari nama roti (Contoh: Cheese Cake)...">
            
            <div class="grid grid-cols-[repeat(auto-fill,minmax(180px,1fr))] gap-4">
                @foreach($products as $p)
                <div class="pos-card bg-white rounded-lg overflow-hidden shadow-[0_2px_5px_rgba(0,0,0,0.05)] cursor-pointer border-2 border-transparent transition duration-200 hover:border-primary-brown hover:-translate-y-0.5" onclick="addToPosCart('{{ $p->id }}', '{{ $p->nama }}', '{{ $p->harga }}', {{ $p->stok }})">
                    <img loading="lazy" src="{{ asset($p->gambar) }}" alt="{{ $p->nama }}" class="w-full h-30 object-cover">
                    <div class="p-3 text-center">
                        <div class="pos-card-title font-bold text-[0.95rem] text-text-dark mb-1.5 whitespace-nowrap overflow-hidden text-ellipsis">{{ $p->nama }}</div>
                        <div class="text-primary-brown font-bold">Rp {{ number_format($p->harga, 0, ',', '.') }}</div>
                        <div class="text-[0.8rem] text-text-light mt-1" id="stok-display-{{ $p->id }}">Sisa: {{ $p->stok }} pcs</div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        <!-- Mobile Overlay -->
        <div id="pos-cart-overlay" class="fixed inset-0 bg-black/50 z-[1400] hidden md:hidden"></div>
        
        <div id="pos-cart-panel" class="fixed top-0 right-0 w-80 h-full transform translate-x-full md:relative md:translate-x-0 md:w-auto transition-transform z-[1500] bg-white border-l border-border-light flex flex-col shadow-[-2px_0_10px_rgba(0,0,0,0.05)] md:flex-1">
            <div class="p-5 bg-bg-light border-b border-border-light flex justify-between md:justify-center items-center text-center">
                <div>
                    <h3 class="m-0">Pesanan Saat Ini</h3>
                    <p class="text-text-light text-sm m-0">Kasir: {{ Auth::user()->name ?? 'Kasir Tamu' }}</p>
                </div>
                <button id="close-pos-cart" class="md:hidden bg-transparent border-none text-2xl cursor-pointer text-text-dark">
                    <i class="fa-solid fa-times"></i>
                </button>
            </div>
            
            <div class="flex-1 overflow-y-auto p-5" id="pos-cart-items"></div>

            <div class="p-5 bg-bg-light border-t border-border-light">
                <div class="flex justify-between mb-4 text-lg font-bold text-text-dark">
                    <span>Total Tagihan:</span>
                    <span id="pos-grand-total" class="text-danger">Rp 0</span>
                </div>
                
                <form action="{{ route('kasir.proses') }}" method="POST" id="form-pos">
                    @csrf
                    <input type="hidden" name="cart_data" id="cart-data-input">
                    <input type="hidden" name="payment_method" id="input-method">
                    <input type="hidden" name="amount_paid" id="input-paid">
                    <input type="hidden" name="change_amount" id="input-change">
                    
                    <button type="button" class="w-full bg-text-success text-white border-none p-4 rounded-lg text-lg font-bold cursor-pointer transition duration-300 hover:bg-success" onclick="openModal()"><i class="fa-solid fa-money-bill-wave"></i> PROSES PEMBAYARAN</button>
                </form>
            </div>
        </div>
    </div>

    <!-- VIEW 2: ANTREAN SELF-ORDER (BAYAR DI KASIR & PANGGIL ANTREAN) -->
    <div id="pos-selforder-view" class="hidden flex-1 overflow-y-auto bg-bg-cream p-5 md:p-8">
        <div class="max-w-7xl mx-auto">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-6">
                <div>
                    <h2 class="text-xl md:text-2xl font-extrabold text-dark-brown m-0">Manajemen Antrean Self-Order (Kiosk / QR)</h2>
                    <p class="text-sm text-text-muted m-0">Konfirmasi pembayaran tunai pelanggan mandiri & panggil nomor antrean ke layar TV.</p>
                </div>
                <div class="flex gap-2">
                    <button type="button" onclick="loadSelfOrders()" class="bg-primary-brown hover:bg-dark-brown text-white border-none px-4 py-2 rounded-lg text-sm font-bold cursor-pointer transition">
                        <i class="fa-solid fa-arrows-rotate"></i> Refresh
                    </button>
                    <a href="{{ route('self-order.index') }}" target="_blank" class="bg-btn-navy text-white px-4 py-2 rounded-lg text-sm font-bold transition inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-tablet-screen-button"></i> Buka Kiosk
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Kolom 1: Menunggu Pembayaran Cash di Kasir -->
                <div class="bg-white rounded-2xl shadow-sm border border-border-cream overflow-hidden">
                    <div class="bg-warning text-white px-5 py-3.5 font-bold flex justify-between items-center">
                        <span><i class="fa-solid fa-money-bill-wave"></i> Menunggu Bayar di Kasir</span>
                        <span id="so-pending-count" class="bg-black/20 px-2.5 py-0.5 rounded-full text-xs">0</span>
                    </div>
                    <div id="so-pending-list" class="p-4 space-y-3">
                        <p class="text-center text-text-light text-sm py-8">Belum ada pesanan menunggu pembayaran tunai.</p>
                    </div>
                </div>

                <!-- Kolom 2: Antrean Aktif (Dapur / Counter Pengambilan) -->
                <div class="bg-white rounded-2xl shadow-sm border border-border-cream overflow-hidden">
                    <div class="bg-success text-white px-5 py-3.5 font-bold flex justify-between items-center">
                        <span><i class="fa-solid fa-bell-concierge"></i> Antrean Lunas (Panggil & Serahkan)</span>
                        <span id="so-active-count" class="bg-black/20 px-2.5 py-0.5 rounded-full text-xs">0</span>
                    </div>
                    <div id="so-active-list" class="p-4 space-y-3">
                        <p class="text-center text-text-light text-sm py-8">Belum ada antrean aktif hari ini.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Floating Action Button for Mobile -->
    <button id="fab-cart" class="fixed bottom-5 right-5 w-14 h-14 bg-primary-brown rounded-full flex items-center justify-center text-white md:hidden shadow-lg z-[1300] cursor-pointer border-none hover:bg-dark-brown">
        <i class="fa-solid fa-shopping-cart text-xl"></i>
        <span id="fab-cart-count" class="absolute -top-1 -right-1 bg-danger text-white text-xs py-0.5 px-1.5 rounded-full font-bold">0</span>
    </button>

    <!-- Modal Pembayaran Kasir Manual -->
    <div id="payment-modal" class="hidden fixed inset-0 bg-black/60 z-[2000] justify-center items-center">
        <div class="bg-white p-6 rounded-[10px] w-[90%] max-w-lg shadow-[0_10px_30px_rgba(0,0,0,0.2)]">
            <h3 class="mb-4 border-b-2 border-border-light pb-2.5">Detail Pembayaran</h3>
            <div class="text-lg mb-5 flex justify-between">
                <span>Total Tagihan:</span>
                <strong id="modal-total-text" class="text-danger">Rp 0</strong>
            </div>

            <div class="mb-4">
                <label class="block font-bold mb-1">Metode Pembayaran</label>
                <select id="modal-method" class="w-full py-3 px-5 border border-border-medium rounded-lg text-base outline-none transition duration-300 focus:border-primary-brown focus:ring-2 focus:ring-primary-brown/20 mb-0" onchange="toggleCashInput()">
                    <option value="Cash">Tunai (Cash)</option>
                    <option value="Transfer">Transfer / QRIS (Midtrans)</option>
                </select>
            </div>

            <div id="cash-input-group" class="mb-4">
                <label class="block font-bold mb-1">Uang Diterima (Rp)</label>
                <input type="number" id="modal-paid" class="w-full py-3 px-5 border border-border-medium rounded-lg text-base outline-none transition duration-300 focus:border-primary-brown focus:ring-2 focus:ring-primary-brown/20 mb-0" placeholder="Contoh: 50000" onkeyup="calculateChange()" min="0" oninput="this.value = Math.abs(this.value)">
            </div>

            <div id="non-cash-info" class="hidden text-center mb-4 bg-bg-cream p-4 rounded-lg border border-dashed border-primary-brown">
                <p id="payment-instruction" class="text-sm mb-2.5"></p>
            </div>

            <div class="mb-5">
                <label class="block font-bold mb-1">Kembalian</label>
                <input type="text" id="modal-change" class="w-full py-3 px-5 border border-border-medium rounded-lg text-base outline-none transition duration-300 focus:border-primary-brown focus:ring-2 focus:ring-primary-brown/20 mb-0 bg-border-light font-bold" value="Rp 0" readonly>
            </div>

            <div class="flex justify-end gap-2.5">
                <button type="button" class="bg-gray-400 text-white border-none py-2 px-6 rounded cursor-pointer font-bold transition duration-300 hover:bg-gray-500" onclick="closeModal()">Batal</button>
                <button type="button" id="btn-submit-payment" class="w-auto py-2.5 px-5 bg-text-success text-white border-none rounded-lg font-bold cursor-pointer transition duration-300 hover:bg-success" onclick="submitFinalPayment()">Bayar & Simpan</button>
            </div>
        </div>
    </div>

    <!-- Mobile Settings Overlay -->
    <div id="settings-overlay" class="fixed inset-0 bg-black/50 z-[1400] hidden md:hidden"></div>
    <div id="settings-panel" class="fixed top-0 right-0 w-64 h-full transform translate-x-full transition-transform z-[1500] bg-white flex flex-col shadow-[-2px_0_10px_rgba(0,0,0,0.05)] md:hidden">
        <div class="p-5 bg-dark-brown text-white border-b border-border-light flex justify-between items-center">
            <button id="close-settings" class="bg-transparent border-none text-2xl cursor-pointer text-white">
                <i class="fa-solid fa-times"></i>
            </button>
        </div>
        <div class="p-5 flex flex-col gap-4">
            <div class="text-text-dark border-b border-border-light pb-4">
                <i class="fa-solid fa-user-tie text-primary-brown"></i> Kasir:<br>
                <strong class="text-lg">{{ Auth::user()->name ?? 'Kasir Tamu' }}</strong>
            </div>
            <a href="{{ route('queue.display') }}" target="_blank" class="bg-primary-brown text-white py-2.5 px-4 rounded font-bold text-center">
                <i class="fa-solid fa-tv"></i> Layar Antrean
            </a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full bg-danger text-white border-none py-3 px-4 rounded-[5px] cursor-pointer font-bold transition duration-300 hover:bg-text-danger-dark text-lg"><i class="fa-solid fa-power-off"></i> Keluar</button>
            </form>
        </div>
    </div>

    <script src="{{ asset('assets/js/script.js') }}?v={{ time() }}"></script>
    <script>
        const SELF_ORDERS_API = "{{ route('kasir.self-orders') }}";
        const CSRF_POS = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        let currentPosTab = 'manual';

        function switchPosTab(tab) {
            currentPosTab = tab;
            const manualView = document.getElementById('pos-manual-view');
            const soView = document.getElementById('pos-selforder-view');
            const tabManual = document.getElementById('tab-pos-manual');
            const tabSo = document.getElementById('tab-pos-selforder');
            const fabCart = document.getElementById('fab-cart');

            if (tab === 'manual') {
                manualView.classList.remove('hidden');
                manualView.classList.add('flex');
                soView.classList.add('hidden');
                if (tabManual) tabManual.className = 'px-3.5 py-1.5 rounded-md text-xs md:text-sm font-bold border-none cursor-pointer transition bg-primary-brown text-white';
                if (tabSo) tabSo.className = 'px-3.5 py-1.5 rounded-md text-xs md:text-sm font-bold border-none cursor-pointer transition bg-transparent text-white/80 hover:text-white flex items-center gap-1.5';
                if (fabCart) fabCart.classList.remove('hidden');
            } else {
                manualView.classList.add('hidden');
                manualView.classList.remove('flex');
                soView.classList.remove('hidden');
                if (tabSo) tabSo.className = 'px-3.5 py-1.5 rounded-md text-xs md:text-sm font-bold border-none cursor-pointer transition bg-primary-brown text-white flex items-center gap-1.5';
                if (tabManual) tabManual.className = 'px-3.5 py-1.5 rounded-md text-xs md:text-sm font-bold border-none cursor-pointer transition bg-transparent text-white/80 hover:text-white';
                if (fabCart) fabCart.classList.add('hidden');
                loadSelfOrders();
            }
        }

        function escHtml(str) {
            const d = document.createElement('div');
            d.textContent = str || '';
            return d.innerHTML;
        }

        async function loadSelfOrders() {
            try {
                const res = await fetch(SELF_ORDERS_API, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();

                const pending = data.pending_payment || [];
                const active = data.active_queue || [];

                const badge = document.getElementById('badge-selforder-count');
                const badgeMob = document.getElementById('badge-selforder-mobile');
                if (badge) {
                    badge.textContent = pending.length;
                    badge.classList.toggle('hidden', pending.length === 0);
                }
                if (badgeMob) badgeMob.textContent = pending.length;

                document.getElementById('so-pending-count').textContent = pending.length;
                document.getElementById('so-active-count').textContent = active.length;

                const pendingList = document.getElementById('so-pending-list');
                if (pending.length === 0) {
                    pendingList.innerHTML = '<p class="text-center text-text-light text-sm py-8">Belum ada pesanan menunggu pembayaran tunai.</p>';
                } else {
                    pendingList.innerHTML = pending.map(o => `
                        <div class="border border-orange-200 bg-orange-50/50 rounded-xl p-4">
                            <div class="flex justify-between items-start mb-2">
                                <div>
                                    <span class="bg-dark-brown text-yellow-300 font-black px-2.5 py-0.5 rounded text-sm">${escHtml(o.queue_number)}</span>
                                    <strong class="ml-2 text-dark-brown">${escHtml(o.customer_name)}</strong>
                                    <span class="ml-1.5 text-xs bg-white border border-border-medium px-2 py-0.5 rounded-full">${o.dining_option === 'take-away' ? 'Take Away' : ('Dine-In' + (o.table_number ? ' Meja ' + escHtml(o.table_number) : ''))}</span>
                                </div>
                                <span class="text-xs text-text-light">${o.time}</span>
                            </div>
                            <ul class="text-xs text-text-medium pl-4 mb-3 space-y-0.5">
                                ${o.items.map(i => `<li>${escHtml(i.nama)} (x${i.qty}) — Rp ${Number(i.subtotal).toLocaleString('id-ID')}</li>`).join('')}
                            </ul>
                            <div class="flex justify-between items-center pt-2 border-t border-orange-200">
                                <div class="font-extrabold text-dark-brown">Total: <span class="text-danger">Rp ${Number(o.total_amount).toLocaleString('id-ID')}</span></div>
                                <div class="flex gap-2">
                                    <button type="button" onclick="cancelSelfOrderPrompt(${o.id}, '${escHtml(o.queue_number)}')" class="bg-red-100 hover:bg-red-200 text-danger border-none px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer">Batal</button>
                                    <button type="button" onclick="confirmSelfOrderCash(${o.id}, '${escHtml(o.queue_number)}', ${o.total_amount})" class="bg-success hover:bg-green-700 text-white border-none px-3.5 py-1.5 rounded-lg text-xs font-bold cursor-pointer"><i class="fa-solid fa-check"></i> Terima Cash</button>
                                </div>
                            </div>
                        </div>
                    `).join('');
                }

                const activeList = document.getElementById('so-active-list');
                if (active.length === 0) {
                    activeList.innerHTML = '<p class="text-center text-text-light text-sm py-8">Belum ada antrean aktif hari ini.</p>';
                } else {
                    activeList.innerHTML = active.map(o => `
                        <div class="border ${o.order_status === 'dikirim' ? 'border-green-400 bg-green-50' : 'border-border-light bg-bg-light'} rounded-xl p-4">
                            <div class="flex justify-between items-start mb-2">
                                <div>
                                    <span class="bg-primary-brown text-white font-black px-2.5 py-0.5 rounded text-sm">${escHtml(o.queue_number)}</span>
                                    <strong class="ml-2 text-dark-brown">${escHtml(o.customer_name)}</strong>
                                    <span class="ml-1.5 text-[11px] font-bold px-2 py-0.5 rounded-full ${o.order_status === 'dikirim' ? 'bg-success text-white' : 'bg-orange-100 text-orange-800'}">
                                        ${o.order_status === 'dikirim' ? 'SIAP DIAMBIL' : 'DISIAPKAN'}
                                    </span>
                                </div>
                                <span class="text-xs text-text-light">${o.time}</span>
                            </div>
                            <ul class="text-xs text-text-medium pl-4 mb-3 space-y-0.5">
                                ${o.items.map(i => `<li>${escHtml(i.nama)} (x${i.qty})</li>`).join('')}
                            </ul>
                            <div class="flex justify-end gap-2 pt-2 border-t border-border-light">
                                ${o.order_status !== 'dikirim'
                                    ? `<button type="button" onclick="changeSelfOrderStatus(${o.id}, 'dikirim')" class="bg-warning hover:bg-orange-600 text-white border-none px-3.5 py-1.5 rounded-lg text-xs font-bold cursor-pointer"><i class="fa-solid fa-bell"></i> Panggil (Siap Diambil)</button>`
                                    : ''
                                }
                                <button type="button" onclick="changeSelfOrderStatus(${o.id}, 'selesai')" class="bg-success hover:bg-green-700 text-white border-none px-3.5 py-1.5 rounded-lg text-xs font-bold cursor-pointer"><i class="fa-solid fa-check-double"></i> Selesai Diambil</button>
                            </div>
                        </div>
                    `).join('');
                }
            } catch (e) {
                console.warn(e);
            }
        }

        async function confirmSelfOrderCash(id, queueNum, totalAmount) {
            const { value: amountPaid } = await Swal.fire({
                title: `Bayar Tunai ${queueNum}`,
                html: `<p style="margin-bottom:10px;">Total Tagihan: <strong>Rp ${Number(totalAmount).toLocaleString('id-ID')}</strong></p>`,
                input: 'number',
                inputLabel: 'Masukkan Uang Diterima (Rp)',
                inputValue: totalAmount,
                inputAttributes: { min: totalAmount },
                showCancelButton: true,
                confirmButtonText: 'Konfirmasi Lunas & Cetak Struk',
                cancelButtonText: 'Batal',
                preConfirm: (val) => {
                    if (!val || parseInt(val, 10) < totalAmount) {
                        Swal.showValidationMessage('Uang diterima kurang dari total tagihan!');
                    }
                    return parseInt(val, 10);
                }
            });

            if (!amountPaid) return;

            const res = await fetch(`/kasir/self-orders/${id}/bayar`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_POS },
                body: JSON.stringify({ amount_paid: amountPaid })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                const change = amountPaid - totalAmount;
                Swal.fire({
                    icon: 'success',
                    title: 'Pembayaran Berhasil!',
                    html: `Kembalian: <strong>Rp ${change.toLocaleString('id-ID')}</strong>`,
                    showCancelButton: true,
                    confirmButtonText: 'Lihat & Cetak Struk',
                    cancelButtonText: 'Tutup'
                }).then((r) => {
                    if (r.isConfirmed && data.receipt_url) {
                        window.open(data.receipt_url, '_blank');
                    }
                    loadSelfOrders();
                });
            } else {
                Swal.fire({ icon: 'error', text: data.message || 'Gagal memproses pembayaran.' });
            }
        }

        async function cancelSelfOrderPrompt(id, queueNum) {
            const confirm = await Swal.fire({
                title: `Batalkan ${queueNum}?`,
                text: 'Pesanan yang belum dibayar ini akan dibatalkan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Batalkan',
                cancelButtonText: 'Kembali'
            });
            if (!confirm.isConfirmed) return;

            const res = await fetch(`/kasir/self-orders/${id}/batal`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_POS }
            });
            if (res.ok) {
                loadSelfOrders();
            }
        }

        async function changeSelfOrderStatus(id, status) {
            const res = await fetch(`/kasir/self-orders/${id}/status`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_POS },
                body: JSON.stringify({ order_status: status })
            });
            if (res.ok) {
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: status === 'dikirim' ? 'Nomor antrean dipanggil ke layar TV!' : 'Pesanan ditandai selesai!', showConfirmButton: false, timer: 2000 });
                loadSelfOrders();
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const fabCart = document.getElementById('fab-cart');
            const closeCart = document.getElementById('close-pos-cart');
            const cartPanel = document.getElementById('pos-cart-panel');
            const overlay = document.getElementById('pos-cart-overlay');

            function toggleCart() {
                cartPanel.classList.toggle('translate-x-full');
                overlay.classList.toggle('hidden');
            }

            if(fabCart) fabCart.addEventListener('click', toggleCart);
            if(closeCart) closeCart.addEventListener('click', toggleCart);
            if(overlay) overlay.addEventListener('click', toggleCart);

            const settingsBtn = document.getElementById('mobile-settings-btn');
            const closeSettings = document.getElementById('close-settings');
            const settingsPanel = document.getElementById('settings-panel');
            const settingsOverlay = document.getElementById('settings-overlay');

            function toggleSettings() {
                settingsPanel.classList.toggle('translate-x-full');
                settingsOverlay.classList.toggle('hidden');
            }

            if(settingsBtn) settingsBtn.addEventListener('click', toggleSettings);
            if(closeSettings) closeSettings.addEventListener('click', toggleSettings);
            if(settingsOverlay) settingsOverlay.addEventListener('click', toggleSettings);

            // Auto-poll self-orders setiap 5 detik agar kasir langsung tahu jika ada pelanggan pesan mandiri
            loadSelfOrders();
            setInterval(loadSelfOrders, 5000);
        });
    </script>
</body>
</html>
