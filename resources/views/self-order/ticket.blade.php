@extends('layouts.main')

@section('content')
<div class="max-w-lg my-10 mx-auto px-5">
    <div class="bg-white rounded-3xl shadow-[0_8px_30px_rgba(74,59,50,0.12)] border border-border-cream overflow-hidden">
        <!-- Header Tiket Nomor Antrean -->
        <div class="bg-dark-brown text-white text-center px-6 py-8 relative">
            <span class="inline-flex items-center gap-1.5 bg-white/15 px-3 py-1 rounded-full text-xs font-bold mb-3">
                <span class="w-2 h-2 rounded-full bg-green-400 animate-pulse"></span> TIKET ANTREAN SELF-ORDER
            </span>
            <div class="text-xs uppercase tracking-widest text-white/75 mb-1">Nomor Antrean Anda</div>
            <div class="text-6xl font-black tracking-wider text-yellow-300 my-1">{{ $transaksi->queue_number }}</div>
            <div class="mt-3 flex justify-center gap-2 flex-wrap">
                <span class="bg-primary-brown text-white px-3 py-1 rounded-full text-xs font-bold">
                    <i class="fa-solid {{ $transaksi->dining_option === 'take-away' ? 'fa-bag-shopping' : 'fa-utensils' }}"></i>
                    {{ $transaksi->dining_option === 'take-away' ? 'Bawa Pulang (Take Away)' : 'Makan di Tempat (Dine-In)' }}
                </span>
                @if($transaksi->table_number)
                    <span class="bg-white/20 text-white px-3 py-1 rounded-full text-xs font-bold">Meja {{ $transaksi->table_number }}</span>
                @endif
            </div>
        </div>

        <div class="p-6 md:p-8">
            <!-- Status Banner Dinamis -->
            <div id="ticket-status-banner" class="rounded-2xl p-4 mb-6 text-center border-2">
                <div id="ticket-status-icon" class="text-3xl mb-1.5"></div>
                <div id="ticket-status-title" class="font-extrabold text-lg"></div>
                <div id="ticket-status-desc" class="text-xs mt-1"></div>
            </div>

            <!-- Rincian Singkat -->
            <div class="bg-bg-light rounded-xl p-4 mb-5 text-sm space-y-2 border border-border-light">
                <div class="flex justify-between">
                    <span class="text-text-light">No. Invoice</span>
                    <strong class="text-dark-brown">{{ $transaksi->invoice_number }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-text-light">Nama Pemesan</span>
                    <strong class="text-dark-brown">{{ $transaksi->customer_name }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-text-light">Pembayaran</span>
                    <span id="ticket-payment-status" class="font-bold uppercase text-xs px-2.5 py-0.5 rounded-full"></span>
                </div>
                <hr class="border-0 border-t border-dashed border-border-medium my-2">
                @foreach($transaksi->details as $detail)
                    <div class="flex justify-between text-xs">
                        <span>{{ $detail->product->nama ?? 'Produk Dihapus' }} <strong>(x{{ $detail->qty }})</strong></span>
                        <span class="font-semibold">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</span>
                    </div>
                @endforeach
                <hr class="border-0 border-t border-dashed border-border-medium my-2">
                <div class="flex justify-between text-base font-extrabold text-dark-brown">
                    <span>Total Bayar</span>
                    <span class="text-primary-brown">Rp {{ number_format($transaksi->total_amount, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col gap-2.5">
                @if($transaksi->payment_status === 'pending' && !empty($transaksi->snap_token))
                    <button type="button" id="btn-retry-midtrans" onclick="retrySelfOrderMidtrans('{{ $transaksi->snap_token }}')" class="w-full bg-warning hover:bg-orange-600 text-white border-none py-3 rounded-xl font-bold text-sm cursor-pointer transition">
                        <i class="fa-solid fa-qrcode"></i> Selesaikan Pembayaran QRIS / Midtrans
                    </button>
                @endif

                <a href="{{ route('tracking.index', ['invoice' => $transaksi->invoice_number]) }}" class="w-full bg-btn-navy hover:bg-btn-navy-hover text-white py-3 rounded-xl font-bold text-sm text-center transition block">
                    <i class="fa-solid fa-route"></i> Lihat Detail Tracking
                </a>

                <div class="grid grid-cols-2 gap-2.5">
                    <a href="{{ route('queue.display') }}" target="_blank" class="bg-bg-cream hover:bg-border-cream text-dark-brown border border-border-medium py-2.5 rounded-xl font-bold text-xs text-center transition block">
                        <i class="fa-solid fa-tv"></i> Layar Antrean
                    </a>
                    <a href="{{ route('self-order.index') }}" class="bg-primary-brown hover:bg-dark-brown text-white py-2.5 rounded-xl font-bold text-xs text-center transition block">
                        <i class="fa-solid fa-plus"></i> Pesan Lagi
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

@if(!empty($transaksi->snap_token))
<script src="https://app{{ config('midtrans.is_production') ? '' : '.sandbox' }}.midtrans.com/snap/snap.js" data-client-key="{{ config('midtrans.client_key') }}"></script>
@endif

<script>
    const TICKET_API_URL = "{{ route('api.tracking.status', ['invoice' => $transaksi->invoice_number]) }}";
    const IS_CASH_KASIR = {{ str_contains(strtolower($transaksi->payment_method ?? ''), 'kasir') ? 'true' : 'false' }};

    function retrySelfOrderMidtrans(token) {
        if (typeof window.snap === 'undefined') return;
        window.snap.pay(token, {
            onSuccess: () => location.reload(),
            onPending: () => location.reload(),
            onError: () => Swal.fire({ icon: 'error', text: 'Pembayaran gagal diproses.' })
        });
    }

    function renderTicketStatus(data) {
        const banner = document.getElementById('ticket-status-banner');
        const icon = document.getElementById('ticket-status-icon');
        const title = document.getElementById('ticket-status-title');
        const desc = document.getElementById('ticket-status-desc');
        const payEl = document.getElementById('ticket-payment-status');

        if (data.payment_status === 'success') {
            payEl.textContent = 'LUNAS';
            payEl.className = 'font-bold uppercase text-xs px-2.5 py-0.5 rounded-full bg-green-100 text-green-800';
            const retryBtn = document.getElementById('btn-retry-midtrans');
            if (retryBtn) retryBtn.classList.add('hidden');
        } else if (data.payment_status === 'failed') {
            payEl.textContent = 'DIBATALKAN';
            payEl.className = 'font-bold uppercase text-xs px-2.5 py-0.5 rounded-full bg-red-100 text-red-800';
        } else {
            payEl.textContent = IS_CASH_KASIR ? 'BAYAR DI KASIR' : 'MENUNGGU BAYAR';
            payEl.className = 'font-bold uppercase text-xs px-2.5 py-0.5 rounded-full bg-orange-100 text-orange-800';
        }

        if (data.payment_status === 'failed') {
            banner.className = 'rounded-2xl p-4 mb-6 text-center border-2 bg-red-50 border-red-200 text-red-800';
            icon.innerHTML = '<i class="fa-solid fa-circle-xmark"></i>';
            title.textContent = 'Pesanan Dibatalkan';
            desc.textContent = 'Pesanan ini telah dibatalkan.';
            return;
        }

        if (data.payment_status === 'pending') {
            banner.className = 'rounded-2xl p-4 mb-6 text-center border-2 bg-orange-50 border-orange-300 text-orange-800';
            icon.innerHTML = '<i class="fa-solid fa-cash-register"></i>';
            title.textContent = IS_CASH_KASIR ? 'Silakan Bayar Tunai di Kasir' : 'Menunggu Pembayaran QRIS';
            desc.textContent = IS_CASH_KASIR
                ? 'Sebutkan Nomor Antrean ' + data.queue_number + ' ke kasir untuk konfirmasi pembayaran tunai.'
                : 'Selesaikan pembayaran agar pesanan segera masuk ke dapur.';
            return;
        }

        if (data.order_status === 'dikirim') {
            banner.className = 'rounded-2xl p-4 mb-6 text-center border-2 bg-green-100 border-green-400 text-green-900 animate-pulse';
            icon.innerHTML = '<i class="fa-solid fa-bell-concierge"></i>';
            title.textContent = 'PESANAN SIAP DIAMBIL!';
            desc.textContent = 'Silakan ambil pesanan Anda di counter pengambilan dengan menunjukkan nomor ' + data.queue_number + '.';
        } else if (data.order_status === 'selesai') {
            banner.className = 'rounded-2xl p-4 mb-6 text-center border-2 bg-green-50 border-green-200 text-green-800';
            icon.innerHTML = '<i class="fa-solid fa-circle-check"></i>';
            title.textContent = 'Pesanan Selesai!';
            desc.textContent = 'Terima kasih telah memesan di Al-Fazza Bakery. Selamat menikmati!';
        } else {
            banner.className = 'rounded-2xl p-4 mb-6 text-center border-2 bg-blue-50 border-blue-200 text-blue-900';
            icon.innerHTML = '<i class="fa-solid fa-fire-burner"></i>';
            title.textContent = 'Sedang Disiapkan di Dapur';
            desc.textContent = 'Pembayaran lunas! Tim kami sedang menyiapkan roti dan kue pesanan Anda.';
        }
    }

    async function pollTicket() {
        try {
            const res = await fetch(TICKET_API_URL, { headers: { 'Accept': 'application/json' } });
            if (res.ok) {
                const data = await res.json();
                renderTicketStatus(data);
            }
        } catch (err) {
            console.warn(err);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        pollTicket();
        setInterval(pollTicket, 5000);
    });
</script>
@endsection

