<!DOCTYPE html>
<html lang="id">
<head>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemesanan {{ $tableNumber }} - AL-FAZZA BAKERY</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/logo.png') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script type="text/javascript"
            src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
            data-client-key="{{ config('midtrans.client_key') }}"></script>
</head>
<body class="bg-bg-gray flex flex-col h-screen overflow-hidden">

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
        <div class="bg-primary-brown text-white py-1.5 px-4 rounded-full font-bold text-xs md:text-sm flex items-center gap-2 shadow-sm">
            <i class="fa-solid fa-utensils"></i>
            <span>Pemesanan Pelanggan</span>
        </div>
    </header>

    <div class="flex flex-1 overflow-hidden relative">
        <!-- Katalog Produk -->
        <div class="flex-[2] p-5 overflow-y-auto bg-bg-cream w-full">
            <input type="text" id="qr-search-input" class="w-full py-3 px-5 border border-border-medium rounded-lg text-base mb-5 outline-none transition duration-300 bg-white focus:border-primary-brown focus:ring-2 focus:ring-primary-brown/20" placeholder="Cari nama roti (Contoh: Cheese Cake)...">

            <div class="grid grid-cols-[repeat(auto-fill,minmax(180px,1fr))] gap-4" id="qr-product-grid">
                @foreach($products as $p)
                <div class="qr-card bg-white rounded-lg overflow-hidden shadow-[0_2px_5px_rgba(0,0,0,0.05)] cursor-pointer border-2 border-transparent transition duration-200 hover:border-primary-brown hover:-translate-y-0.5"
                     data-id="{{ $p->id }}"
                     data-nama="{{ $p->nama }}"
                     data-harga="{{ $p->harga }}"
                     data-stok="{{ $p->stok }}"
                     onclick="addToQrCart(this)">
                    <img loading="lazy" src="{{ asset($p->gambar) }}" alt="{{ $p->nama }}" class="w-full h-30 object-cover">
                    <div class="p-3 text-center">
                        <div class="qr-card-title font-bold text-[0.95rem] text-text-dark mb-1.5 whitespace-nowrap overflow-hidden text-ellipsis">{{ $p->nama }}</div>
                        <div class="text-primary-brown font-bold">Rp {{ number_format($p->harga, 0, ',', '.') }}</div>
                        <div class="text-[0.8rem] text-text-light mt-1" id="stok-display-{{ $p->id }}">Sisa: {{ $p->stok }} pcs</div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        <!-- Overlay Mobile -->
        <div id="qr-cart-overlay" class="fixed inset-0 bg-black/50 z-[1400] hidden md:hidden"></div>

        <!-- Panel Keranjang Pesanan -->
        <div id="qr-cart-panel" class="fixed top-0 right-0 w-80 h-full transform translate-x-full md:relative md:translate-x-0 md:w-auto transition-transform z-[1500] bg-white border-l border-border-light flex flex-col shadow-[-2px_0_10px_rgba(0,0,0,0.05)] md:flex-1">
            <div class="p-5 bg-bg-light border-b border-border-light flex justify-between md:justify-center items-center text-center">
                <div>
                    <h3 class="m-0">Keranjang Pesanan</h3>
                    <p class="text-text-light text-sm m-0 font-semibold">{{ $tableNumber }}</p>
                </div>
                <button id="close-qr-cart" type="button" class="md:hidden bg-transparent border-none text-2xl cursor-pointer text-text-dark">
                    <i class="fa-solid fa-times"></i>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-5" id="qr-cart-items">
                <p class="text-center text-text-light mt-12">
                    <i class="fa-solid fa-basket-shopping text-3xl mb-2.5"></i><br>Belum ada produk dipilih.
                </p>
            </div>

            <div class="p-5 bg-bg-light border-t border-border-light">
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

    <!-- Floating Action Button Mobile -->
    <button id="fab-qr-cart" type="button" class="fixed bottom-5 right-5 w-14 h-14 bg-primary-brown rounded-full flex items-center justify-center text-white md:hidden shadow-lg z-[1300] cursor-pointer border-none hover:bg-dark-brown">
        <i class="fa-solid fa-shopping-cart text-xl"></i>
        <span id="fab-qr-cart-count" class="absolute -top-1 -right-1 bg-danger text-white text-xs py-0.5 px-1.5 rounded-full font-bold">0</span>
    </button>

    <!-- Modal Konfirmasi Kirim Pesanan -->
    <div id="qr-order-modal" class="hidden fixed inset-0 bg-black/60 z-[2000] justify-center items-center p-4">
        <div class="bg-white p-6 rounded-[10px] w-[90%] max-w-lg shadow-[0_10px_30px_rgba(0,0,0,0.2)] max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center border-b-2 border-border-light pb-2.5 mb-4">
                <h3 class="m-0">Konfirmasi Pesanan</h3>
                <span class="bg-bg-cream text-dark-brown border border-primary-brown text-xs font-bold py-1 px-3 rounded-full">
                    <i class="fa-solid fa-chair"></i> {{ $tableNumber }}
                </span>
            </div>

            <div class="text-lg mb-4 flex justify-between items-center">
                <span>Total Tagihan:</span>
                <strong id="qr-modal-total" class="text-danger">Rp 0</strong>
            </div>

            <div class="mb-3.5">
                <label for="qr-customer-name" class="block font-bold mb-1 text-sm">Nama Pemesan (Opsional)</label>
                <input type="text" id="qr-customer-name" maxlength="100" class="w-full py-2.5 px-4 border border-border-medium rounded-lg text-sm outline-none focus:border-primary-brown" placeholder="Contoh: Budi (Kosongkan untuk {{ $tableNumber }})">
            </div>

            <div class="mb-3.5">
                <label for="qr-order-notes" class="block font-bold mb-1 text-sm">Catatan Pesanan (Opsional)</label>
                <input type="text" id="qr-order-notes" maxlength="200" class="w-full py-2.5 px-4 border border-border-medium rounded-lg text-sm outline-none focus:border-primary-brown" placeholder="Contoh: Disajikan hangat / tanpa kantong plastik">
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
                    <p class="m-0">Pesanan akan langsung dikirim ke kasir. Silakan lakukan pembayaran di meja kasir untuk verifikasi.</p>
                </div>
                <div id="qr-snap-container" class="hidden mt-3"></div>
            </div>

            <div class="flex justify-end gap-2.5">
                <button type="button" id="btn-cancel-qr" class="bg-gray-400 text-white border-none py-2.5 px-6 rounded-lg cursor-pointer font-bold transition duration-300 hover:bg-gray-500" onclick="closeQrOrderModal()">Batal</button>
                <button type="button" id="btn-submit-qr" class="w-auto py-2.5 px-5 bg-text-success text-white border-none rounded-lg font-bold cursor-pointer transition duration-300 hover:bg-success" onclick="submitQrOrder()">Kirim Pesanan</button>
            </div>
        </div>
    </div>

    <script>
        let qrCart = [];
        let qrGrandTotal = 0;
        let pendingStatusRedirectUrl = null;

        document.addEventListener('DOMContentLoaded', function () {
            const searchInput = document.getElementById('qr-search-input');
            if (searchInput) {
                searchInput.addEventListener('input', function () {
                    const filter = this.value.toLowerCase();
                    document.querySelectorAll('.qr-card').forEach(card => {
                        const title = card.querySelector('.qr-card-title').textContent.toLowerCase();
                        card.style.display = title.includes(filter) ? '' : 'none';
                    });
                });
            }

            const fabCart = document.getElementById('fab-qr-cart');
            const closeCart = document.getElementById('close-qr-cart');
            const cartPanel = document.getElementById('qr-cart-panel');
            const overlay = document.getElementById('qr-cart-overlay');

            function toggleCart() {
                cartPanel.classList.toggle('translate-x-full');
                overlay.classList.toggle('hidden');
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

                renderQrCart();
            } catch (err) {
                console.error(err);
                Swal.fire({ icon: 'error', title: 'Koneksi Gagal', text: 'Tidak dapat menghubungi server untuk cek stok.' });
            }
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

        function renderQrCart() {
            const container = document.getElementById('qr-cart-items');
            const totalEl = document.getElementById('qr-grand-total');
            const fabCount = document.getElementById('fab-qr-cart-count');

            if (qrCart.length === 0) {
                container.innerHTML = '<p class="text-center text-text-light mt-12"><i class="fa-solid fa-basket-shopping text-3xl mb-2.5"></i><br>Belum ada produk dipilih.</p>';
                totalEl.textContent = 'Rp 0';
                qrGrandTotal = 0;
                if (fabCount) fabCount.textContent = '0';
                return;
            }

            let total = 0;
            let html = '';

            qrCart.forEach(item => {
                const subtotal = item.harga * item.qty;
                total += subtotal;
                html += `
                    <div class="flex justify-between items-center pb-4 mb-4 border-b border-dashed border-border-light">
                        <div>
                            <h4 class="text-[0.95rem] text-text-dark m-0 mb-1">${escapeHtml(item.nama)}</h4>
                            <div class="text-[0.85rem] text-text-light">Rp ${item.harga.toLocaleString('id-ID')}</div>
                            <div class="text-[0.75rem] text-text-light">Stok: ${item.stok} pcs</div>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" class="bg-bg-light border-none w-6 h-6 rounded-full cursor-pointer font-bold hover:bg-border-medium transition" onclick="changeQrQty(${item.id}, -1)">-</button>
                            <input type="number" min="1" max="${item.stok}" value="${item.qty}" onchange="setQrQty(${item.id}, this.value)" class="w-12 h-7 text-center border border-border-dark rounded text-sm font-bold outline-none focus:border-primary-brown [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                            <button type="button" class="bg-bg-light border-none w-6 h-6 rounded-full cursor-pointer font-bold hover:bg-border-medium transition" onclick="changeQrQty(${item.id}, 1)">+</button>
                        </div>
                        <div class="font-bold">Rp ${subtotal.toLocaleString('id-ID')}</div>
                    </div>
                `;
            });

            container.innerHTML = html;
            qrGrandTotal = total;
            totalEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
            if (fabCount) fabCount.textContent = qrCart.reduce((sum, item) => sum + item.qty, 0);
        }

        function updateQrPaymentHint() {
            const method = document.getElementById('qr-payment-method').value;
            const hint = document.getElementById('qr-payment-hint');

            if (method === 'Bayar di Kasir') {
                hint.innerHTML = `
                    <p class="font-bold text-dark-brown m-0 mb-1"><i class="fa-solid fa-cash-register"></i> Bayar di Kasir</p>
                    <p class="m-0">Pesanan langsung dikirim ke kasir. Pembayaran dilakukan di meja kasir dan menunggu verifikasi kasir.</p>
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
