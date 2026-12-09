@extends('layouts.main')

@section('content')
<div class="max-w-lg my-12 mx-auto p-5">
    
    <div class="bg-white rounded-2xl p-8 text-center shadow-[0_4px_15px_rgba(0,0,0,0.1)]" style="border-top: 8px solid {{ $ui['color'] }};">
        
        <div class="w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-5 text-4xl" style="background: {{ $ui['bg_color'] }}; color: {{ $ui['color'] }};">
            <i class="fa-solid {{ $ui['icon'] }}"></i>
        </div>

        <h2 class="mb-1.5 font-bold text-2xl" style="color: {{ $ui['color'] }};">{{ $ui['title'] }}</h2>
        <p class="text-text-muted text-base mb-6">{{ $ui['message'] }}</p>

        <div class="bg-bg-light rounded-xl p-5 text-left mb-6 text-sm leading-[1.6]">
            <div class="flex justify-between border-b border-dashed border-border-medium pb-2 mb-2">
                <span class="text-text-light">No. Invoice</span>
                <strong class="text-text-dark">{{ $transaksi->invoice_number }}</strong>
            </div>
            <div class="flex justify-between border-b border-dashed border-border-medium pb-2 mb-2">
                <span class="text-text-light">Metode Pembayaran</span>
                <span class="font-medium uppercase">{{ $transaksi->payment_method ?? 'Midtrans' }}</span>
            </div>
            <div class="flex justify-between border-b border-dashed border-border-medium pb-2 mb-2">
                <span class="text-text-light">Status</span>
                <span class="py-0.5 px-2.5 rounded-3xl text-xs font-bold" style="background: {{ $ui['bg_color'] }}; color: {{ $ui['color'] }};">{{ $ui['badge'] }}</span>
            </div>
            <div class="flex justify-between border-b border-dashed border-border-medium pb-2 mb-2 mt-4">
                <span class="text-text-light">Nama Pelanggan</span>
                <strong class="text-text-dark text-right">{{ $transaksi->customer_name }}<br><small class="font-normal">{{ $transaksi->customer_phone }}</small></strong>
            </div>

            @if($transaksi->order_type != 'kasir')
            @php $invShipMethod = $transaksi->shipping_method ?? 'kurir_toko'; @endphp
            <div class="flex justify-between border-b border-dashed border-border-medium pb-2 mb-2">
                <span class="text-text-light">Metode Pengiriman</span>
                <span class="text-text-dark font-semibold text-right">
                    @if($invShipMethod === 'ekspedisi')
                        Ekspedisi ({{ $transaksi->expedition_service ?? 'Reguler' }})
                    @elseif($invShipMethod === 'ambil_toko')
                        Ambil di Toko (Pick-Up)
                    @else
                        Kurir Al-Fazza{{ $transaksi->shipping_distance_km ? ' (~' . number_format($transaksi->shipping_distance_km, 1) . ' km)' : '' }}
                    @endif
                </span>
            </div>
            @if($transaksi->tracking_number)
            <div class="flex justify-between border-b border-dashed border-border-medium pb-2 mb-2">
                <span class="text-text-light">Nomor Resi</span>
                <strong class="text-blue-700 font-mono">{{ $transaksi->tracking_number }}</strong>
            </div>
            @endif
            <div class="flex justify-between border-b border-dashed border-border-medium pb-2 mb-2">
                <span class="text-text-light">Alamat Pengiriman</span>
                <span class="text-text-dark text-right max-w-[60%] text-sm">{{ $transaksi->delivery_address ?? 'Ambil di Toko' }}</span>
            </div>
            @endif

            @if($transaksi->order_type == 'custom-order')
            <div class="flex justify-between border-b border-dashed border-border-medium pb-2 mb-2">
                <span class="text-text-light">Jenis Pesanan</span>
                <span class="bg-badge-purple text-white py-0.5 px-2 rounded text-xs font-bold">Custom Cake</span>
            </div>
            @elseif($transaksi->order_type == 'online')
            <div class="flex justify-between items-start gap-3 border-b border-dashed border-border-medium pb-2 mb-2">
                <span class="text-text-light shrink-0">Jenis Pesanan</span>
                <div class="flex flex-wrap justify-end gap-1.5">
                    <span class="bg-badge-blue text-white py-0.5 px-2 rounded text-xs font-bold inline-flex items-center whitespace-nowrap">Web (Online)</span>
                    @if($transaksi->is_sameday)
                        <span class="bg-orange-500 text-white py-0.5 px-2 rounded text-xs font-bold inline-flex items-center gap-1 whitespace-nowrap"><i class="fa-solid fa-bolt"></i> Same-Day</span>
                    @endif
                </div>
            </div>
            @endif
            <div class="mb-3.5">
                <strong class="text-text-dark block mb-2.5">Detail Pesanan:</strong>
                @if($transaksi->order_type == 'custom-order')
                    <div class="text-sm text-text-dark bg-gray-50 p-4 rounded-lg border border-border-light leading-relaxed">
                        {!! str_replace(' | ', '<br>', e($transaksi->custom_details)) !!}
                    </div>
                @else
                    @foreach($transaksi->details as $detail)
                        <div class="flex justify-between items-center border-b border-border-light pb-2.5 mb-2.5">
                            <div>
                                <span class="text-text-dark font-medium block">{{ $detail->product->nama }} (x{{ $detail->qty }})</span>
                                <span class="text-text-light text-sm">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</span>
                            </div>
                            @if($transaksi->order_status == 'selesai')
                                @php
                                    $hasReviewed = \App\Models\Review::where('transaction_id', $transaksi->id)
                                        ->where('product_id', $detail->product_id)
                                        ->exists();
                                @endphp
                                @if($hasReviewed)
                                    <span class="bg-success-bg text-text-success py-1 px-2.5 rounded-3xl text-xs font-bold"><i class="fa-solid fa-check"></i> Telah Dinilai</span>
                                @else
                                    <a href="{{ route('review.create', ['invoice' => $transaksi->invoice_number, 'product_id' => $detail->product_id]) }}" class="bg-primary-brown text-white py-1 px-2.5 rounded-3xl text-xs font-bold no-underline inline-block"><i class="fa-solid fa-star"></i> Beri Penilaian</a>
                                @endif
                            @endif
                        </div>
                    @endforeach
                @endif
            </div>

            @if(in_array($transaksi->order_type, ['online', 'custom-order']))
            <div class="flex justify-between border-b border-dashed border-border-medium pb-2 mb-2 text-sm">
                <span class="text-text-light">Ongkos Kirim</span>
                <span class="font-bold {{ ($transaksi->shipping_cost ?? 0) > 0 ? 'text-text-dark' : 'text-success' }}">
                    {{ ($transaksi->shipping_cost ?? 0) > 0 ? 'Rp ' . number_format($transaksi->shipping_cost, 0, ',', '.') : 'Gratis (Rp 0)' }}
                </span>
            </div>
            @endif

            <div class="flex justify-between mt-4 text-lg">
                <strong>Total Bayar</strong>
                <strong class="text-primary-brown">Rp {{ number_format($transaksi->total_amount, 0, ',', '.') }}</strong>
            </div>
        </div>

        <div class="flex flex-col gap-2.5">
            @if($transaksi->payment_status == 'pending' && !empty($transaksi->snap_token))
                <button type="button" onclick="bukaMidtransUlang('{{ $transaksi->snap_token }}')" class="bg-warning text-white p-3 rounded-lg border-none font-bold cursor-pointer text-base w-full transition-all duration-300 hover:bg-warning-hover">
                    <i class="fa-solid fa-wallet"></i> LANJUTKAN PEMBAYARAN
                </button>
                <button type="button" onclick="location.reload()" class="bg-white text-dark-brown border border-border-medium p-2.5 rounded-lg font-bold cursor-pointer text-sm w-full transition-all duration-300 hover:bg-bg-cream">
                    <i class="fa-solid fa-arrows-rotate"></i> Sudah Bayar? Cek Status Pembayaran
                </button>
            @endif

            <a href="{{ route('tracking.index', ['invoice' => $transaksi->invoice_number]) }}" class="bg-btn-navy text-white p-3 rounded-lg no-underline font-bold transition-all duration-300 text-center block hover:bg-btn-navy-hover">
                <i class="fa-solid fa-location-crosshairs"></i> Lacak Pesanan Live{{ $transaksi->is_sameday ? ' (Same-Day Map)' : '' }}
            </a>

            <a href="/" class="bg-primary-brown text-white p-3 rounded-lg no-underline font-bold transition-all duration-300 text-center block hover:bg-dark-brown">
                <i class="fa-solid fa-house"></i> Kembali ke Beranda
            </a>
        </div>

    </div>
</div>

@if($transaksi->payment_status == 'pending' && !empty($transaksi->snap_token))
    <script src="https://app{{ config('midtrans.is_production') ? '' : '.sandbox' }}.midtrans.com/snap/snap.js" data-client-key="{{ config('midtrans.client_key') }}"></script>
    
    <script>
        function playPaymentSuccessSound() {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                const ctx = new AudioCtx();
                if (ctx.state === 'suspended') ctx.resume().catch(() => {});
                const now = ctx.currentTime + 0.02;
                const compressor = ctx.createDynamicsCompressor();
                compressor.threshold.setValueAtTime(-18, now);
                compressor.knee.setValueAtTime(6, now);
                compressor.ratio.setValueAtTime(12, now);
                compressor.attack.setValueAtTime(0.003, now);
                compressor.release.setValueAtTime(0.15, now);

                const masterGain = ctx.createGain();
                masterGain.gain.setValueAtTime(1.6, now);
                compressor.connect(masterGain);
                masterGain.connect(ctx.destination);

                const notes = [
                    { freq: 1046.50, delay: 0.00, dur: 0.28 },
                    { freq: 1318.51, delay: 0.12, dur: 0.28 },
                    { freq: 1567.98, delay: 0.24, dur: 0.36 },
                    { freq: 2093.00, delay: 0.36, dur: 0.55 },
                    { freq: 1567.98, delay: 0.68, dur: 0.28 },
                    { freq: 2093.00, delay: 0.80, dur: 0.65 }
                ];

                notes.forEach((n) => {
                    const startAt = now + n.delay;
                    const osc1 = ctx.createOscillator();
                    const gain1 = ctx.createGain();
                    osc1.type = 'sawtooth';
                    osc1.frequency.setValueAtTime(n.freq, startAt);
                    gain1.gain.setValueAtTime(0.001, startAt);
                    gain1.gain.linearRampToValueAtTime(0.65, startAt + 0.01);
                    gain1.gain.exponentialRampToValueAtTime(0.001, startAt + n.dur);
                    osc1.connect(gain1);
                    gain1.connect(compressor);
                    osc1.start(startAt);
                    osc1.stop(startAt + n.dur + 0.02);

                    const osc2 = ctx.createOscillator();
                    const gain2 = ctx.createGain();
                    osc2.type = 'triangle';
                    osc2.frequency.setValueAtTime(n.freq, startAt);
                    gain2.gain.setValueAtTime(0.001, startAt);
                    gain2.gain.linearRampToValueAtTime(1.0, startAt + 0.01);
                    gain2.gain.exponentialRampToValueAtTime(0.001, startAt + n.dur);
                    osc2.connect(gain2);
                    gain2.connect(compressor);
                    osc2.start(startAt);
                    osc2.stop(startAt + n.dur + 0.02);
                });
            } catch (_) {}
        }

        function bukaMidtransUlang(token) {
            window.snap.pay(token, {
                onSuccess: function(result) {
                    playPaymentSuccessSound();
                    try { navigator.vibrate?.([150, 80, 150]); } catch (_) {}
                    setTimeout(function() {
                        location.reload(); // Refresh halaman agar UI berubah jadi HIJAU/LUNAS
                    }, 1500);
                },
                onPending: function(result) {
                    location.reload();
                },
                onError: function(result) {
                    Swal.fire({ icon: 'error', title: 'Oops...', text: 'Pembayaran gagal diproses!' });
                },
                onClose: function() {
                    location.reload(); // Cek otomatis status terbaru ke Midtrans jika sudah sempat membayar
                }
            });
        }

        (function () {
            const checkUrl = @json(route('api.tracking.status', ['invoice' => $transaksi->invoice_number]));
            let isChecking = false;
            const timer = setInterval(async () => {
                if (isChecking) return;
                isChecking = true;
                try {
                    const res = await fetch(checkUrl, { headers: { 'Accept': 'application/json' } });
                    if (res.ok) {
                        const data = await res.json();
                        if (data.payment_status === 'success') {
                            clearInterval(timer);
                            playPaymentSuccessSound();
                            try { navigator.vibrate?.([150, 80, 150]); } catch (_) {}
                            setTimeout(() => location.reload(), 1500);
                        }
                    }
                } catch (_) {} finally {
                    isChecking = false;
                }
            }, 2000);
        })();
    </script>
@endif
@php
    $isDraftTerminal = $transaksi->order_status === 'ditolak'
        || $transaksi->payment_status === 'failed'
        || ($transaksi->order_status === 'selesai' && $transaksi->payment_status === 'success');

    $draftOrderPayload = [
        'invoice' => $transaksi->invoice_number,
        'customer_name' => $transaksi->customer_name,
        'total_formatted' => 'Rp ' . number_format($transaksi->total_amount, 0, ',', '.'),
        'created_at_label' => $transaksi->created_at ? $transaksi->created_at->translatedFormat('d M Y, H:i') : '-',
        'invoice_url' => route('checkout.invoice', ['invoice' => $transaksi->invoice_number, 'token' => $transaksi->token]),
        'track_url' => route('tracking.index', ['invoice' => $transaksi->invoice_number]),
        'check_url' => route('api.tracking.status', ['invoice' => $transaksi->invoice_number]),
    ];
@endphp
<script>
    (function () {
        const DRAFTS_KEY = 'alfazza_online_order_drafts';
        const LEGACY_KEY = 'alfazza_active_online_order';
        const isTerminal = @json($isDraftTerminal);
        const currentOrder = @json($draftOrderPayload);
        const currentInvoice = currentOrder.invoice;

        try {
            let drafts = [];
            const rawDrafts = localStorage.getItem(DRAFTS_KEY);
            if (rawDrafts) {
                const parsed = JSON.parse(rawDrafts);
                if (Array.isArray(parsed)) drafts = parsed;
            }
            const rawLegacy = localStorage.getItem(LEGACY_KEY);
            if (rawLegacy) {
                try {
                    const legacy = JSON.parse(rawLegacy);
                    if (legacy && legacy.invoice && !drafts.some(d => d.invoice === legacy.invoice)) {
                        drafts.push(legacy);
                    }
                } catch (_) {}
                localStorage.removeItem(LEGACY_KEY);
            }

            drafts = drafts.filter(d => d && d.invoice && d.invoice !== currentInvoice);

            if (!isTerminal) {
                drafts.unshift(currentOrder);
            }

            if (drafts.length > 0) {
                localStorage.setItem(DRAFTS_KEY, JSON.stringify(drafts.slice(0, 20)));
            } else {
                localStorage.removeItem(DRAFTS_KEY);
            }
        } catch (_) {}
    })();
</script>
@endsection