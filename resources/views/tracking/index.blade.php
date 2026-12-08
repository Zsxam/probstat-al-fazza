@extends('layouts.main')

@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>
    @keyframes alfazzaStepWiggle {
        0%, 55%, 100% { transform: scale(1.08) rotate(0deg); }
        10% { transform: scale(1.15) rotate(-11deg); }
        20% { transform: scale(1.15) rotate(11deg); }
        30% { transform: scale(1.12) rotate(-8deg); }
        40% { transform: scale(1.10) rotate(6deg); }
        48% { transform: scale(1.08) rotate(-3deg); }
    }
    .alfazza-step-wiggle {
        animation: alfazzaStepWiggle 1.5s ease-in-out infinite;
    }
</style>

<div class="max-w-5xl my-8 md:my-10 mx-auto px-5">
    @if($notFound)
        <div class="mb-5">
            <a href="{{ route('tracking.index') }}" class="inline-flex items-center gap-2 text-sm font-bold text-primary-brown hover:text-dark-brown no-underline">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Lacak &amp; Draft Pesanan
            </a>
        </div>
        <!-- Kotak Pencarian Ulang -->
        <div class="bg-white rounded-2xl p-5 md:p-6 shadow-xs border border-border-cream mb-5">
            <form action="{{ route('tracking.index') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-text-light"></i>
                    <input type="text" name="invoice" value="{{ $query }}" placeholder="Masukkan No. Invoice (ALF-... / CST-...) atau Kode QR (MRK-01)..." required class="w-full pl-11 pr-4 py-3 border-2 border-border-medium rounded-xl text-sm md:text-base outline-none focus:border-primary-brown transition">
                </div>
                <button type="submit" class="bg-primary-brown text-white px-6 py-3 rounded-xl font-bold text-sm md:text-base border-none cursor-pointer hover:bg-dark-brown transition flex items-center justify-center gap-2 shadow-xs">
                    <i class="fa-solid fa-route"></i> Lacak Lagi
                </button>
            </form>
        </div>
        <div class="bg-bg-danger-light border-l-4 border-danger text-text-danger-dark p-6 rounded-xl shadow-sm text-center">
            <i class="fa-solid fa-circle-exclamation text-4xl mb-3"></i>
            <h3 class="text-lg font-bold m-0 mb-1">Pesanan Tidak Ditemukan</h3>
            <p class="m-0 text-sm">Nomor invoice atau kode pesanan <strong>"{{ $query }}"</strong> tidak ditemukan. Periksa kembali penulisan kode pesanan Anda.</p>
        </div>
    @elseif($transaction && $trackingPayload)
        <div class="mb-5">
            <a href="{{ route('tracking.index') }}" class="inline-flex items-center gap-2 text-sm font-bold text-primary-brown hover:text-dark-brown no-underline bg-white px-4 py-2 rounded-xl border border-border-cream shadow-xs transition">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Lacak &amp; Draft Pesanan
            </a>
        </div>
        <!-- Live Tracking Dashboard -->
        <div id="tracking-root" class="space-y-6">
            <!-- Top Summary Card -->
            <div class="bg-white rounded-2xl p-6 md:p-8 shadow-[0_4px_20px_rgba(0,0,0,0.06)] border border-border-cream">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 border-b border-border-light pb-5 mb-6">
                    <div>
                        <div class="flex flex-wrap items-center gap-2 mb-1.5">
                            <span class="text-xs font-bold uppercase tracking-wider text-text-light">Pemesan</span>
                            <span id="live-indicator" class="inline-flex items-center gap-1.5 bg-green-50 text-green-700 border border-green-200 px-2.5 py-0.5 rounded-full text-xs font-bold">
                                <span class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span> LIVE AUTO-UPDATE
                            </span>
                            @if($transaction->is_sameday && $trackingPayload['is_delivery_order'])
                                <span class="inline-flex items-center gap-1 bg-orange-100 text-orange-700 border border-orange-200 px-2.5 py-0.5 rounded-full text-xs font-bold">
                                    <i class="fa-solid fa-bolt"></i> SAME-DAY DELIVERY
                                </span>
                            @endif
                            @if($trackingPayload['is_expedition_order'])
                                <span class="inline-flex items-center gap-1 bg-blue-100 text-blue-800 border border-blue-200 px-2.5 py-0.5 rounded-full text-xs font-bold">
                                    <i class="fa-solid fa-box-open"></i> EKSPEDISI ({{ $trackingPayload['expedition_service'] ?? 'Luar Kota' }})
                                </span>
                            @elseif($trackingPayload['is_pickup_order'])
                                <span class="inline-flex items-center gap-1 bg-green-100 text-green-800 border border-green-200 px-2.5 py-0.5 rounded-full text-xs font-bold">
                                    <i class="fa-solid fa-store"></i> AMBIL DI TOKO
                                </span>
                            @endif
                            @if($transaction->order_type === 'qr')
                                <span class="inline-flex items-center gap-1 bg-teal-100 text-teal-800 border border-teal-200 px-2.5 py-0.5 rounded-full text-xs font-bold">
                                    <i class="fa-solid fa-qrcode"></i> QR SELF-ORDER ({{ $transaction->table_number ?? 'Dine-In' }})
                                </span>
                            @endif
                        </div>
                        <h2 class="text-xl md:text-2xl font-extrabold text-dark-brown m-0">
                            {{ $trackingPayload['customer_name'] }}
                        </h2>
                        <p class="text-xs text-text-medium mt-1 mb-0">
                            No. Invoice: <span class="font-mono font-semibold text-dark-brown">{{ $transaction->invoice_number }}</span>
                            @if($trackingPayload['short_code'])
                                <span class="ml-1 text-[11px] bg-primary-brown text-white px-2 py-0.5 rounded align-middle">Kode: {{ $trackingPayload['short_code'] }}</span>
                            @endif
                            • Dibuat: {{ $trackingPayload['created_at'] }}
                        </p>
                    </div>

                    <div class="flex flex-col items-start md:items-end gap-1.5">
                        <span id="payment-badge" class="px-3 py-1 rounded-full text-xs font-bold {{ $transaction->payment_status === 'success' ? 'bg-green-100 text-green-800' : ($transaction->payment_status === 'pending' ? 'bg-orange-100 text-orange-800' : 'bg-red-100 text-red-800') }}">
                            Pembayaran: {{ strtoupper($transaction->payment_status === 'success' ? 'LUNAS' : $transaction->payment_status) }}
                        </span>
                        <span id="eta-badge" class="text-sm font-semibold text-primary-brown">
                            <i class="fa-regular fa-clock"></i>
                            <span id="eta-text">{{ $transaction->estimated_arrival ?? ($transaction->delivery_date ? 'Jadwal: ' . \Carbon\Carbon::parse($transaction->delivery_date)->translatedFormat('d M Y') : 'Sedang diproses') }}</span>
                        </span>
                        <span class="text-[11px] text-text-lighter">Terakhir sinkron: <span id="last-sync-time">{{ now()->format('H:i:s') }}</span></span>
                    </div>
                </div>

                <!-- Rejected Banner (Khusus jika pesanan QR ditolak) -->
                <div id="rejected-banner" class="{{ $transaction->order_status === 'ditolak' ? '' : 'hidden' }} bg-bg-danger-light border-l-4 border-danger text-text-danger-dark p-4 rounded-xl mb-5 font-bold text-sm">
                    <i class="fa-solid fa-circle-xmark"></i> Mohon maaf, pesanan ini telah dibatalkan / ditolak oleh kasir.
                </div>

                <!-- Visual Progress Stepper -->
                @php
                    $isQr = $transaction->order_type === 'qr';
                    $isExpedition = $trackingPayload['is_expedition_order'];
                    $isPickup = $trackingPayload['is_pickup_order'];
                    if ($isQr) {
                        $steps = [
                            ['key' => 'baru', 'label' => 'Pesanan Masuk', 'icon' => 'fa-receipt'],
                            ['key' => 'dikonfirmasi', 'label' => 'Dikonfirmasi', 'icon' => 'fa-clipboard-check'],
                            ['key' => 'diproses', 'label' => 'Sedang Diproses', 'icon' => 'fa-fire-burner'],
                            ['key' => 'siap_disajikan', 'label' => 'Siap Disajikan', 'icon' => 'fa-bell-concierge'],
                            ['key' => 'selesai', 'label' => 'Selesai', 'icon' => 'fa-circle-check'],
                        ];
                    } elseif ($isPickup) {
                        $steps = [
                            ['key' => 'baru', 'label' => 'Pesanan Diterima', 'icon' => 'fa-clipboard-check'],
                            ['key' => 'diproses', 'label' => 'Sedang Diproses', 'icon' => 'fa-bread-slice'],
                            ['key' => 'dikirim', 'label' => 'Siap Diambil', 'icon' => 'fa-store'],
                            ['key' => 'selesai', 'label' => 'Pesanan Diambil', 'icon' => 'fa-circle-check'],
                        ];
                    } elseif ($isExpedition) {
                        $steps = [
                            ['key' => 'baru', 'label' => 'Pesanan Diterima', 'icon' => 'fa-clipboard-check'],
                            ['key' => 'diproses', 'label' => 'Sedang Dikemas', 'icon' => 'fa-box'],
                            ['key' => 'dikirim', 'label' => 'Dikirim Ekspedisi', 'icon' => 'fa-truck-fast'],
                            ['key' => 'selesai', 'label' => 'Pesanan Tiba', 'icon' => 'fa-house-circle-check'],
                        ];
                    } else {
                        $steps = [
                            ['key' => 'baru', 'label' => 'Pesanan Diterima', 'icon' => 'fa-clipboard-check'],
                            ['key' => 'diproses', 'label' => 'Sedang Diproses', 'icon' => 'fa-bread-slice'],
                            ['key' => 'dikirim', 'label' => 'Sedang Diantar', 'icon' => 'fa-motorcycle'],
                            ['key' => 'selesai', 'label' => 'Pesanan Tiba', 'icon' => 'fa-house-circle-check'],
                        ];
                    }
                @endphp

                <div class="relative pt-2 pb-4" id="stepper-container">
                    <div class="hidden sm:block absolute top-8 left-[10%] right-[10%] h-1.5 bg-gray-200 rounded-full z-0">
                        <div id="stepper-progress-bar" class="h-full bg-primary-brown rounded-full transition-all duration-500" style="width: 0%;"></div>
                    </div>

                    <div class="grid grid-cols-2 {{ $isQr ? 'sm:grid-cols-5' : 'sm:grid-cols-4' }} gap-4 relative z-10">
                        @foreach($steps as $idx => $step)
                            <div class="step-item flex flex-col items-center text-center" data-step-index="{{ $idx }}" data-step-key="{{ $step['key'] }}">
                                <div class="step-circle w-12 h-12 rounded-full flex items-center justify-center text-lg font-bold border-4 border-white shadow-md transition-all duration-300 bg-gray-200 text-gray-500">
                                    <i class="fa-solid {{ $step['icon'] }}"></i>
                                </div>
                                <span class="step-label mt-2.5 text-xs md:text-sm font-bold text-gray-400 transition-colors">{{ $step['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Live Map Card (Khusus Pesanan Online / Custom Delivery — tampil hanya saat status Sedang Diantar / dikirim) -->
            @if($trackingPayload['is_delivery_order'])
                <div id="live-delivery-map-card" class="{{ $transaction->order_status === 'dikirim' ? '' : 'hidden' }} bg-white rounded-2xl overflow-hidden shadow-[0_4px_20px_rgba(0,0,0,0.06)] border border-border-cream">
                    <div class="bg-dark-brown text-white px-6 py-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                        <div>
                            <h3 class="m-0 text-lg font-bold flex items-center gap-2">
                                <i class="fa-solid fa-map-location-dot text-yellow-400"></i> Peta Pengantaran Live (Same-Day Tracker)
                            </h3>
                            <p class="m-0 text-xs text-white/80">Posisi kurir diperbarui otomatis setiap 5 detik tanpa perlu muat ulang halaman.</p>
                        </div>
                        <div id="map-distance-pill" class="bg-white/15 px-3.5 py-1.5 rounded-lg text-xs font-bold backdrop-blur-sm">
                            <i class="fa-solid fa-route"></i> <span id="distance-text">Menghitung jarak...</span>
                        </div>
                    </div>

                    <!-- Map Canvas -->
                    <div id="live-tracking-map" class="w-full h-[360px] md:h-[420px] z-10"></div>

                    <!-- Courier Info Bar -->
                    <div class="p-5 bg-bg-cream border-t border-border-cream flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                        <div class="flex items-center gap-3.5">
                            <div class="w-12 h-12 rounded-full bg-primary-brown text-white flex items-center justify-center text-xl shadow-sm">
                                <i class="fa-solid fa-helmet-safety"></i>
                            </div>
                            <div>
                                <div class="text-xs text-text-light font-semibold">Kurir Pengantar</div>
                                <div id="courier-name-display" class="font-bold text-dark-brown text-base">{{ $trackingPayload['courier']['name'] }}</div>
                                <div class="text-xs text-text-muted">
                                    Alamat Tujuan: <strong>{{ $transaction->delivery_address }}</strong>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2.5 w-full sm:w-auto">
                            <a id="courier-wa-link" href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $trackingPayload['courier']['phone'])) }}" target="_blank" class="flex-1 sm:flex-none bg-success text-white px-4 py-2.5 rounded-lg font-bold text-sm hover:bg-green-700 transition inline-flex items-center justify-center gap-2">
                                <i class="fa-brands fa-whatsapp text-base"></i> Hubungi Kurir
                            </a>
                        </div>
                    </div>
                </div>
            @elseif($trackingPayload['is_expedition_order'])
                <!-- Kartu Pengiriman Ekspedisi Luar Kota (Khusus Cookies) -->
                <div class="bg-white rounded-2xl overflow-hidden shadow-[0_4px_20px_rgba(0,0,0,0.06)] border border-blue-200">
                    <div class="bg-blue-700 text-white px-6 py-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                        <div>
                            <h3 class="m-0 text-lg font-bold flex items-center gap-2">
                                <i class="fa-solid fa-truck-fast text-yellow-300"></i> Pengiriman Ekspedisi Luar Kota
                            </h3>
                            <p class="m-0 text-xs text-white/85">Pesanan Cookies Anda dikirim melalui mitra ekspedisi terpercaya.</p>
                        </div>
                        <span id="tracking-exp-service" class="bg-white/20 px-3.5 py-1.5 rounded-lg text-xs font-bold">
                            {{ $trackingPayload['expedition_service'] ?? 'Ekspedisi Reguler' }}
                        </span>
                    </div>

                    <div class="p-6">
                        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-blue-50/70 border border-blue-200 rounded-xl p-5">
                            <div>
                                <div class="text-xs font-bold uppercase tracking-wider text-blue-700 mb-1">Nomor Resi Pengiriman</div>
                                <div id="tracking-resi-number" class="text-xl md:text-2xl font-mono font-extrabold text-dark-brown tracking-wide">
                                    {{ $trackingPayload['tracking_number'] ?: 'Menunggu Input Admin' }}
                                </div>
                                <p id="tracking-resi-hint" class="text-xs text-text-muted m-0 mt-1">
                                    {{ $trackingPayload['tracking_number'] ? 'Salin nomor resi di atas untuk melacak paket langsung di situs/aplikasi ekspedisi.' : 'Nomor resi akan tampil otomatis di sini segera setelah paket diserahkan ke ekspedisi.' }}
                                </p>
                            </div>
                            <button type="button" id="btn-copy-resi" onclick="copyResiNumber()" class="{{ $trackingPayload['tracking_number'] ? '' : 'hidden' }} bg-blue-600 hover:bg-blue-700 text-white px-4 py-2.5 rounded-lg font-bold text-sm border-none cursor-pointer transition inline-flex items-center gap-2 whitespace-nowrap">
                                <i class="fa-regular fa-copy"></i> Salin Resi
                            </button>
                        </div>

                        <div class="mt-4 text-xs text-text-muted flex items-start gap-2">
                            <i class="fa-solid fa-location-dot text-blue-600 mt-0.5"></i>
                            <div><strong>Alamat Tujuan:</strong> {{ $transaction->delivery_address }}</div>
                        </div>
                    </div>
                </div>
            @elseif($trackingPayload['is_pickup_order'])
                <!-- Kartu Ambil Langsung di Toko (Pick-Up) -->
                <div class="bg-white rounded-2xl overflow-hidden shadow-[0_4px_20px_rgba(0,0,0,0.06)] border border-green-200">
                    <div class="bg-success text-white px-6 py-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                        <div>
                            <h3 class="m-0 text-lg font-bold flex items-center gap-2">
                                <i class="fa-solid fa-store"></i> Pengambilan di Toko (Pick-Up)
                            </h3>
                            <p class="m-0 text-xs text-white/85">Tunjukkan nomor invoice Anda kepada kasir saat mengambil pesanan.</p>
                        </div>
                        <span class="bg-white/20 px-3 py-1 rounded-lg text-xs font-bold">GRATIS ONGKIR</span>
                    </div>
                    <div class="p-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                        <div>
                            <div class="font-bold text-dark-brown text-base">Al-Fazza Bakery</div>
                            <div class="text-sm text-text-muted mt-0.5">{{ $storeCoords['address'] }}</div>
                        </div>
                        <a href="https://www.google.com/maps/search/?api=1&query={{ $storeCoords['lat'] }},{{ $storeCoords['lng'] }}" target="_blank" class="bg-success hover:bg-green-700 text-white px-4 py-2.5 rounded-lg font-bold text-sm no-underline inline-flex items-center gap-2 transition">
                            <i class="fa-solid fa-diamond-turn-right"></i> Arahkan via Google Maps
                        </a>
                    </div>
                </div>
            @endif

            <!-- Detail Timeline Logs & Order Items -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Riwayat Status (Timeline) -->
                <div class="bg-white rounded-2xl p-6 shadow-[0_4px_20px_rgba(0,0,0,0.06)] border border-border-cream">
                    <h3 class="text-lg font-extrabold text-dark-brown mt-0 mb-5 flex items-center gap-2">
                        <i class="fa-solid fa-clock-rotate-left text-primary-brown"></i> Riwayat Perjalanan Pesanan
                    </h3>
                    <div id="timeline-logs" class="relative pl-6 border-l-2 border-border-cream space-y-5">
                        @foreach(array_reverse($trackingPayload['logs']) as $idx => $log)
                            <div class="relative">
                                <span class="absolute -left-[31px] top-1 w-3.5 h-3.5 rounded-full border-2 border-white shadow {{ $idx === 0 ? 'bg-primary-brown ring-4 ring-primary-brown/20' : 'bg-gray-300' }}"></span>
                                <div class="text-xs text-text-light font-semibold">{{ $log['date'] }} • {{ $log['time'] }} WIB</div>
                                <div class="font-bold text-dark-brown text-sm">{{ $log['title'] }}</div>
                                @if(!empty($log['description']))
                                    <div class="text-xs text-text-muted mt-0.5">{{ $log['description'] }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Rincian Menu Pesanan -->
                <div class="bg-white rounded-2xl p-6 shadow-[0_4px_20px_rgba(0,0,0,0.06)] border border-border-cream flex flex-col">
                    <h3 class="text-lg font-extrabold text-dark-brown mt-0 mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-bag-shopping text-primary-brown"></i> Rincian Pesanan
                    </h3>

                    <div class="flex-1 space-y-3">
                        @if($transaction->order_type === 'custom-order')
                            <div class="text-sm text-text-dark bg-bg-cream p-4 rounded-xl border border-border-cream leading-relaxed">
                                {!! str_replace(' | ', '<br>', e($transaction->custom_details)) !!}
                            </div>
                        @else
                            @foreach($trackingPayload['items'] as $item)
                                <div class="flex justify-between items-center py-2.5 border-b border-dashed border-border-light text-sm">
                                    <div>
                                        <span class="font-bold text-dark-brown">{{ $item['nama'] }}</span>
                                        <span class="text-text-light ml-1">x{{ $item['qty'] }}</span>
                                    </div>
                                    <span class="font-semibold text-text-dark">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                        @endif
                    </div>

                    @if(in_array($transaction->order_type, ['online', 'custom-order']))
                        <div class="mt-4 pt-3 border-t border-dashed border-border-light flex justify-between items-center text-sm text-text-muted">
                            <span>
                                Ongkos Kirim
                                @if($trackingPayload['is_expedition_order'])
                                    ({{ $trackingPayload['expedition_service'] ?? 'Ekspedisi' }})
                                @elseif($trackingPayload['is_pickup_order'])
                                    (Ambil di Toko)
                                @else
                                    (Kurir Al-Fazza{{ $trackingPayload['shipping_distance_km'] ? ' • ~' . number_format($trackingPayload['shipping_distance_km'], 1) . ' km' : '' }})
                                @endif
                            </span>
                            <span class="font-bold {{ ($trackingPayload['shipping_cost'] ?? 0) > 0 ? 'text-dark-brown' : 'text-success' }}">
                                {{ ($trackingPayload['shipping_cost'] ?? 0) > 0 ? 'Rp ' . number_format($trackingPayload['shipping_cost'], 0, ',', '.') : 'Gratis (Rp 0)' }}
                            </span>
                        </div>
                    @endif

                    <div class="mt-4 pt-4 border-t-2 border-border-cream flex justify-between items-center text-lg font-extrabold text-dark-brown">
                        <span>Total Pembayaran</span>
                        <span class="text-primary-brown">Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>
    @else
        <!-- Hybrid Tracking: 1. Kotak Pencarian Manual (selalu tersedia meski cache terhapus / beda perangkat) -->
        <div class="bg-white rounded-2xl p-6 md:p-8 shadow-[0_4px_20px_rgba(166,124,82,0.1)] border border-border-cream mb-8">
            <div class="text-center mb-5">
                <span class="inline-flex items-center gap-2 bg-bg-warning-light text-text-warning-dark px-3.5 py-1 rounded-full text-xs font-bold mb-2.5">
                    <i class="fa-solid fa-location-crosshairs"></i> LIVE ORDER TRACKING &amp; SAME-DAY MAP
                </span>
                <h1 class="text-2xl md:text-3xl font-extrabold text-dark-brown m-0 mb-1.5">Lacak Pesanan Anda</h1>
                <p class="text-text-muted text-xs md:text-sm m-0">
                    Masukkan Nomor Invoice (<strong>ALF-...</strong> / <strong>CST-...</strong> / <strong>QR-...</strong>) atau Kode Pendek QR (misal: <strong>MRK-01</strong>) dari email/struk Anda.
                </p>
            </div>

            <form action="{{ route('tracking.index') }}" method="GET" class="flex flex-col sm:flex-row gap-3 max-w-2xl mx-auto">
                <div class="relative flex-1">
                    <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-text-light"></i>
                    <input
                        type="text"
                        name="invoice"
                        value="{{ $query }}"
                        placeholder="Masukkan No. Invoice atau Kode Pesanan QR..."
                        required
                        class="w-full pl-11 pr-4 py-3.5 border-2 border-border-medium rounded-xl text-sm md:text-base outline-none focus:border-primary-brown transition"
                    >
                </div>
                <button type="submit" class="bg-primary-brown text-white px-7 py-3.5 rounded-xl font-bold text-sm md:text-base border-none cursor-pointer hover:bg-dark-brown transition flex items-center justify-center gap-2 shadow-xs">
                    <i class="fa-solid fa-route"></i> Lacak Sekarang
                </button>
            </form>
        </div>

        <!-- Hybrid Tracking: 2. Daftar Draft Pesanan Aktif di Perangkat Ini (localStorage) -->
        <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-xl md:text-2xl font-extrabold text-dark-brown m-0 flex items-center gap-2.5">
                    <i class="fa-solid fa-receipt text-primary-brown"></i> Draft Pesanan di Perangkat Ini
                </h2>
                <p class="text-xs md:text-sm text-text-muted m-0 mt-1">Akses cepat 1-klik untuk pesanan aktif yang dibuat dari browser ini (jika data browser terhapus, gunakan kotak pencarian di atas).</p>
            </div>
        </div>

        <div id="draft-orders-loading" class="bg-white rounded-2xl p-8 border border-border-cream shadow-sm text-center text-text-muted">
            <i class="fa-solid fa-circle-notch fa-spin text-2xl text-primary-brown mb-2"></i>
            <p class="m-0 text-sm font-medium">Memuat daftar pesanan Anda...</p>
        </div>

        <div id="draft-orders-list" class="hidden space-y-4"></div>

        <div id="draft-orders-empty" class="hidden bg-white rounded-2xl p-8 border border-border-cream shadow-sm text-center">
            <div class="w-12 h-12 rounded-full bg-bg-cream text-primary-brown flex items-center justify-center text-xl mx-auto mb-3">
                <i class="fa-solid fa-bag-shopping"></i>
            </div>
            <h3 class="text-base font-bold text-dark-brown m-0 mb-1">Belum Ada Draft Pesanan di Browser Ini</h3>
            <p class="text-xs md:text-sm text-text-muted m-0 mb-4">Punya pesanan dari perangkat lain atau cache browser baru dibersihkan? Cukup masukkan Nomor Invoice pada kotak pencarian di atas.</p>
            <a href="/" class="inline-flex items-center gap-2 bg-primary-brown hover:bg-dark-brown text-white py-2 px-5 rounded-xl font-bold text-xs md:text-sm no-underline transition">
                <i class="fa-solid fa-house"></i> Kembali ke Beranda
            </a>
        </div>
    @endif
</div>

@if(!$transaction && !$notFound)
<script>
    (function () {
        const DRAFTS_KEY = 'alfazza_online_order_drafts';
        const LEGACY_KEY = 'alfazza_active_online_order';

        function esc(str) {
            const d = document.createElement('div');
            d.textContent = str ?? '';
            return d.innerHTML;
        }

        function formatRp(num) {
            return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
        }

        function getStatusMeta(orderStatus, paymentStatus, isPickup = false) {
            if (paymentStatus === 'pending' && orderStatus === 'baru') {
                return { label: 'Menunggu Pembayaran', badge: 'bg-orange-100 text-orange-800', icon: 'fa-clock' };
            }
            if (orderStatus === 'dikirim' && isPickup) {
                return { label: 'Siap Diambil di Toko', badge: 'bg-teal-100 text-teal-800', icon: 'fa-store' };
            }
            const map = {
                baru: { label: 'Menunggu Konfirmasi', badge: 'bg-amber-100 text-amber-800', icon: 'fa-hourglass-half' },
                dikonfirmasi: { label: 'Pesanan Dikonfirmasi', badge: 'bg-sky-100 text-sky-800', icon: 'fa-thumbs-up' },
                diproses: { label: 'Sedang Diproses', badge: 'bg-amber-100 text-amber-800', icon: 'fa-fire-burner' },
                siap_disajikan: { label: 'Siap Diambil / Dikirim', badge: 'bg-indigo-100 text-indigo-800', icon: 'fa-box-open' },
                dikirim: { label: 'Sedang Dikirim Kurir', badge: 'bg-blue-100 text-blue-800', icon: 'fa-motorcycle' },
                selesai: { label: 'Selesai', badge: 'bg-green-100 text-green-800', icon: 'fa-circle-check' }
            };
            return map[orderStatus] || { label: 'Pesanan Aktif', badge: 'bg-bg-cream text-dark-brown', icon: 'fa-receipt' };
        }

        function loadDrafts() {
            let drafts = [];
            try {
                const raw = localStorage.getItem(DRAFTS_KEY);
                if (raw) {
                    const parsed = JSON.parse(raw);
                    if (Array.isArray(parsed)) drafts = parsed.filter(d => d && d.invoice);
                }
                const legacyRaw = localStorage.getItem(LEGACY_KEY);
                if (legacyRaw) {
                    const legacy = JSON.parse(legacyRaw);
                    if (legacy && legacy.invoice && !drafts.some(d => d.invoice === legacy.invoice)) {
                        drafts.unshift(legacy);
                    }
                    localStorage.removeItem(LEGACY_KEY);
                }
            } catch (_) {}
            return drafts;
        }

        async function renderDraftOrders() {
            const loadingEl = document.getElementById('draft-orders-loading');
            const listEl = document.getElementById('draft-orders-list');
            const emptyEl = document.getElementById('draft-orders-empty');
            if (!listEl || !emptyEl) return;

            const drafts = loadDrafts();
            if (drafts.length === 0) {
                if (loadingEl) loadingEl.classList.add('hidden');
                listEl.classList.add('hidden');
                emptyEl.classList.remove('hidden');
                return;
            }

            const results = await Promise.all(drafts.map(async (item) => {
                if (!item.check_url) return { item, live: null };
                try {
                    const res = await fetch(item.check_url, { headers: { 'Accept': 'application/json' } });
                    if (res.status === 404) return null;
                    if (!res.ok) return { item, live: null };
                    const data = await res.json();
                    const isTerminal = data.order_status === 'ditolak'
                        || data.payment_status === 'failed'
                        || (data.order_status === 'selesai' && data.payment_status === 'success');
                    if (isTerminal) return null;
                    return { item, live: data };
                } catch (_) {
                    return { item, live: null };
                }
            }));

            const activeRows = results.filter(Boolean);
            const activeItems = activeRows.map(r => r.item);

            try {
                if (activeItems.length > 0) {
                    localStorage.setItem(DRAFTS_KEY, JSON.stringify(activeItems));
                } else {
                    localStorage.removeItem(DRAFTS_KEY);
                }
            } catch (_) {}

            if (loadingEl) loadingEl.classList.add('hidden');

            if (activeRows.length === 0) {
                listEl.classList.add('hidden');
                emptyEl.classList.remove('hidden');
                const navBadge = document.getElementById('nav-draft-badge');
                if (navBadge) navBadge.classList.add('hidden');
                return;
            }

            listEl.innerHTML = activeRows.map(({ item, live }) => {
                const statusMeta = getStatusMeta(live?.order_status || 'baru', live?.payment_status || 'pending', !!live?.is_pickup_order);
                const payBadge = live?.payment_status === 'success'
                    ? '<span class="py-0.5 px-2.5 rounded-full text-xs font-bold bg-green-100 text-green-800 inline-flex items-center gap-1"><i class="fa-solid fa-circle-check text-[10px]"></i> Lunas</span>'
                    : '<span class="py-0.5 px-2.5 rounded-full text-xs font-bold bg-orange-100 text-orange-800 inline-flex items-center gap-1"><i class="fa-solid fa-clock text-[10px]"></i> Belum Lunas</span>';

                const itemsText = Array.isArray(live?.items) && live.items.length > 0
                    ? live.items.map(i => `${esc(i.qty)}x ${esc(i.nama)}`).join(', ')
                    : '';
                const totalText = live?.total_amount !== undefined
                    ? formatRp(live.total_amount)
                    : (item.total_formatted || '');
                const createdText = live?.created_at || item.created_at_label || '';
                const customerName = live?.customer_name || item.customer_name || '';

                return `
                    <div class="bg-white rounded-2xl p-5 md:p-6 shadow-[0_4px_16px_rgba(0,0,0,0.05)] border border-border-cream flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                <span class="font-extrabold text-base md:text-lg text-dark-brown">${esc(customerName || item.invoice)}</span>
                                <span class="py-0.5 px-2.5 rounded-full text-xs font-bold inline-flex items-center gap-1 ${statusMeta.badge}">
                                    <i class="fa-solid ${statusMeta.icon} text-[10px]"></i> ${esc(statusMeta.label)}
                                </span>
                                ${payBadge}
                            </div>
                            <div class="text-xs text-text-light font-mono mb-1.5">${esc(item.invoice)}${createdText ? ` &middot; <span class="font-sans">${esc(createdText)}</span>` : ''}</div>
                            <div class="text-xs sm:text-sm text-text-medium space-y-0.5">
                                ${itemsText ? `<div class="truncate text-text-medium"><i class="fa-solid fa-cake-candles mr-1 text-text-light"></i> ${itemsText}</div>` : ''}
                                ${totalText ? `<div class="font-bold text-primary-brown pt-1">${esc(totalText)}</div>` : ''}
                            </div>
                        </div>
                        <div class="flex sm:flex-col gap-2 shrink-0">
                            <a href="${esc(item.track_url)}" class="flex-1 sm:flex-none text-center bg-btn-navy hover:bg-btn-navy-hover text-white py-2.5 px-5 rounded-xl font-bold text-xs sm:text-sm no-underline inline-flex items-center justify-center gap-2 transition shadow-xs whitespace-nowrap">
                                <i class="fa-solid fa-location-crosshairs"></i> Pantau Pesanan
                            </a>
                            ${item.invoice_url ? `
                                <a href="${esc(item.invoice_url)}" class="text-center bg-bg-cream hover:bg-[#ead8c6] text-dark-brown border border-primary-brown/25 py-2 px-4 rounded-xl font-bold text-xs no-underline inline-flex items-center justify-center gap-1.5 transition whitespace-nowrap">
                                    <i class="fa-solid fa-file-invoice"></i> Lihat Invoice
                                </a>
                            ` : ''}
                        </div>
                    </div>
                `;
            }).join('');

            emptyEl.classList.add('hidden');
            listEl.classList.remove('hidden');
        }

        document.addEventListener('DOMContentLoaded', renderDraftOrders);
    })();
</script>
@endif

@if($transaction && $trackingPayload)
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    const INITIAL_DATA = @json($trackingPayload);
    const TRACK_API_URL = "{{ route('api.tracking.status', ['invoice' => $transaction->invoice_number]) }}";
    const STATUS_ORDER = INITIAL_DATA.is_qr_order
        ? ['baru', 'dikonfirmasi', 'diproses', 'siap_disajikan', 'selesai']
        : ['baru', 'diproses', 'dikirim', 'selesai'];

    let map = null;
    let storeMarker = null;
    let destMarker = null;
    let courierMarker = null;
    let fullRoadLine = null;
    let courierRemainLine = null;
    let lastRoutedKey = '';
    let lastRoadBounds = null;

    const COURIER_IS_CAR = (INITIAL_DATA.courier?.vehicle_type === 'mobil');

    async function fetchOsrmRoad(fromLatLng, toLatLng) {
        const coords = `${fromLatLng[1]},${fromLatLng[0]};${toLatLng[1]},${toLatLng[0]}`;
        const endpoints = COURIER_IS_CAR
            ? [`https://router.project-osrm.org/route/v1/driving/${coords}?overview=full&geometries=geojson&alternatives=true`]
            : [
                `https://routing.openstreetmap.de/routed-bike/route/v1/driving/${coords}?overview=full&geometries=geojson&alternatives=true`,
                `https://router.project-osrm.org/route/v1/driving/${coords}?overview=full&geometries=geojson&alternatives=true`
            ];

        for (const url of endpoints) {
            try {
                const res = await fetch(url);
                if (!res.ok) continue;
                const data = await res.json();
                if (data.code === 'Ok' && Array.isArray(data.routes) && data.routes.length > 0) {
                    const r = data.routes.reduce((a, b) => (b.distance < a.distance ? b : a));
                    const kmNum = r.distance / 1000;
                    const durationMin = COURIER_IS_CAR
                        ? Math.max(1, Math.ceil(r.duration / 60))
                        : Math.max(1, Math.ceil((kmNum / 24) * 60));
                    return {
                        points: r.geometry.coordinates.map(c => [c[1], c[0]]),
                        distanceKm: kmNum.toFixed(2),
                        durationMin: durationMin,
                    };
                }
            } catch (err) {
                console.warn('Routing fallback:', err);
            }
        }
        return { points: [fromLatLng, toLatLng], distanceKm: null, durationMin: null };
    }

    async function updateLiveRoadRoute(cPos, destLatLng, orderStatus) {
        if (!map || !courierRemainLine) return;

        if (orderStatus === 'selesai') {
            courierRemainLine.setLatLngs([]);
            return;
        }

        const key = `${cPos[0].toFixed(5)},${cPos[1].toFixed(5)}->${destLatLng[0].toFixed(5)},${destLatLng[1].toFixed(5)}`;
        if (key === lastRoutedKey) return;
        lastRoutedKey = key;

        const road = await fetchOsrmRoad(cPos, destLatLng);
        courierRemainLine.setLatLngs(road.points);

        if (orderStatus === 'dikirim' && road.distanceKm !== null) {
            const etaText = document.getElementById('eta-text');
            const distText = document.getElementById('distance-text');
            if (etaText) etaText.textContent = `Estimasi tiba ~${road.durationMin} menit (${road.distanceKm} km via jalan raya)`;
            if (distText) distText.textContent = `Sisa jarak jalan: ${road.distanceKm} km (~${road.durationMin} mnt)`;
        }
    }

    function updateStepper(orderStatus) {
        const rejBanner = document.getElementById('rejected-banner');
        if (rejBanner) {
            rejBanner.classList.toggle('hidden', orderStatus !== 'ditolak');
        }

        const currentIdx = orderStatus === 'ditolak' ? -1 : Math.max(0, STATUS_ORDER.indexOf(orderStatus));
        const percent = currentIdx < 0 ? 0 : (currentIdx / (STATUS_ORDER.length - 1)) * 100;
        const bar = document.getElementById('stepper-progress-bar');
        if (bar) bar.style.width = percent + '%';

        document.querySelectorAll('.step-item').forEach((el) => {
            const idx = parseInt(el.dataset.stepIndex, 10);
            const circle = el.querySelector('.step-circle');
            const label = el.querySelector('.step-label');

            if (currentIdx >= 0 && idx < currentIdx) {
                circle.className = 'step-circle w-12 h-12 rounded-full flex items-center justify-center text-lg font-bold border-4 border-white shadow-md transition-all duration-300 bg-success text-white';
                label.className = 'step-label mt-2.5 text-xs md:text-sm font-bold text-success transition-colors';
            } else if (currentIdx >= 0 && idx === currentIdx) {
                const shouldWiggle = ['diproses', 'siap_disajikan', 'dikirim'].includes(el.dataset.stepKey);
                circle.className = 'step-circle w-12 h-12 rounded-full flex items-center justify-center text-lg font-bold border-4 border-white shadow-lg transition-all duration-300 bg-primary-brown text-white ring-4 ring-primary-brown/25 ' + (shouldWiggle ? 'alfazza-step-wiggle' : 'scale-110');
                label.className = 'step-label mt-2.5 text-xs md:text-sm font-extrabold text-dark-brown transition-colors';
            } else {
                circle.className = 'step-circle w-12 h-12 rounded-full flex items-center justify-center text-lg font-bold border-4 border-white shadow-md transition-all duration-300 bg-gray-200 text-gray-400';
                label.className = 'step-label mt-2.5 text-xs md:text-sm font-bold text-gray-400 transition-colors';
            }
        });
    }

    function initMap(data) {
        if (!data.is_delivery_order) return;
        const mapEl = document.getElementById('live-tracking-map');
        if (!mapEl) return;

        const storeLatLng = [data.store.lat, data.store.lng];
        const destLatLng = [data.destination.lat, data.destination.lng];

        map = L.map('live-tracking-map').setView(storeLatLng, 14);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        const storeIcon = L.divIcon({
            html: '<div style="background:#4a3b32;color:#fff;width:38px;height:38px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:3px solid #fff;box-shadow:0 3px 10px rgba(0,0,0,0.3);font-size:16px;"><i class="fa-solid fa-store"></i></div>',
            className: '',
            iconSize: [38, 38],
            iconAnchor: [19, 19]
        });

        const destIcon = L.divIcon({
            html: '<div style="background:#d32f2f;color:#fff;width:38px;height:38px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:3px solid #fff;box-shadow:0 3px 10px rgba(0,0,0,0.3);font-size:16px;"><i class="fa-solid fa-house"></i></div>',
            className: '',
            iconSize: [38, 38],
            iconAnchor: [19, 19]
        });

        const courierIcon = L.divIcon({
            html: COURIER_IS_CAR
                ? '<div style="background:#4f46e5;color:#fff;width:44px;height:44px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:3px solid #fff;box-shadow:0 4px 14px rgba(79,70,229,0.5);font-size:18px;"><i class="fa-solid fa-car-side"></i></div>'
                : '<div style="background:#ef6c00;color:#fff;width:44px;height:44px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:3px solid #fff;box-shadow:0 4px 14px rgba(239,108,0,0.5);font-size:18px;"><i class="fa-solid fa-motorcycle"></i></div>',
            className: '',
            iconSize: [44, 44],
            iconAnchor: [22, 22]
        });

        storeMarker = L.marker(storeLatLng, { icon: storeIcon }).addTo(map)
            .bindPopup('<strong>Al-Fazza Bakery</strong><br>Jl. Edelweis III No.16 blok J2');

        destMarker = L.marker(destLatLng, { icon: destIcon }).addTo(map)
            .bindPopup('<strong>Lokasi Tujuan</strong><br>' + (data.delivery_address || 'Alamat Pengiriman'));

        const courierStart = (data.courier.lat && data.courier.lng) ? [data.courier.lat, data.courier.lng] : storeLatLng;
        courierMarker = L.marker(courierStart, { icon: courierIcon }).addTo(map)
            .bindPopup('<strong>' + data.courier.name + '</strong><br>Kurir Al-Fazza Bakery');

        // Garis latar jalur jalan raya dari Toko ke Tujuan
        fullRoadLine = L.polyline([storeLatLng, destLatLng], {
            color: '#9ca3af',
            weight: 4,
            dashArray: '6, 8',
            opacity: 0.7
        }).addTo(map);

        // Garis aktif sisa perjalanan jalan raya dari Kurir ke Tujuan
        courierRemainLine = L.polyline([courierStart, destLatLng], {
            color: '#ef6c00',
            weight: 5,
            opacity: 0.9
        }).addTo(map);

        // Muat jalur jalan raya utama dari Toko -> Tujuan
        fetchOsrmRoad(storeLatLng, destLatLng).then((road) => {
            fullRoadLine.setLatLngs(road.points);
            lastRoadBounds = L.latLngBounds(road.points);
            if (data.order_status === 'dikirim') {
                map.fitBounds(lastRoadBounds, { padding: [50, 50] });
            }
        });
    }

    function applyTrackingUpdate(data) {
        updateStepper(data.order_status);

        const mapCard = document.getElementById('live-delivery-map-card');
        if (mapCard) {
            const shouldShowMap = data.order_status === 'dikirim';
            const wasHidden = mapCard.classList.contains('hidden');
            mapCard.classList.toggle('hidden', !shouldShowMap);
            if (shouldShowMap && wasHidden && map) {
                setTimeout(() => {
                    map.invalidateSize();
                    if (lastRoadBounds) {
                        map.fitBounds(lastRoadBounds, { padding: [50, 50] });
                    }
                }, 80);
            }
        }

        const now = new Date();
        const syncEl = document.getElementById('last-sync-time');
        if (syncEl) syncEl.textContent = now.toLocaleTimeString('id-ID', { hour12: false });

        const payBadge = document.getElementById('payment-badge');
        if (payBadge) {
            const label = data.payment_status === 'success' ? 'LUNAS' : data.payment_status.toUpperCase();
            payBadge.textContent = 'Pembayaran: ' + label;
            payBadge.className = 'px-3 py-1 rounded-full text-xs font-bold ' + (
                data.payment_status === 'success' ? 'bg-green-100 text-green-800' :
                data.payment_status === 'pending' ? 'bg-orange-100 text-orange-800' : 'bg-red-100 text-red-800'
            );
        }

        const etaText = document.getElementById('eta-text');
        const distText = document.getElementById('distance-text');

        if (data.order_status === 'selesai') {
            if (etaText) etaText.textContent = 'Pesanan telah selesai & diterima!';
            if (distText) distText.textContent = 'Sudah tiba di tujuan';
        } else if (data.order_status === 'ditolak') {
            if (etaText) etaText.textContent = 'Pesanan dibatalkan';
        } else if (data.order_status === 'dikirim' && data.distance_km !== null) {
            if (etaText) etaText.textContent = `Estimasi tiba ~${data.dynamic_eta_minutes} menit (${data.distance_km} km)`;
            if (distText) distText.textContent = `Jarak kurir: ${data.distance_km} km (~${data.dynamic_eta_minutes} mnt)`;
        } else if (data.estimated_arrival) {
            if (etaText) etaText.textContent = data.estimated_arrival;
            if (distText) distText.textContent = data.order_status === 'diproses' ? 'Sedang disiapkan di dapur' : 'Menunggu kurir berangkat';
        }

        const courierNameEl = document.getElementById('courier-name-display');
        if (courierNameEl && data.courier?.name) {
            courierNameEl.textContent = data.courier.name;
        }

        if (data.is_expedition_order) {
            const resiEl = document.getElementById('tracking-resi-number');
            const hintEl = document.getElementById('tracking-resi-hint');
            const copyBtn = document.getElementById('btn-copy-resi');
            const expSvcEl = document.getElementById('tracking-exp-service');
            if (expSvcEl && data.expedition_service) expSvcEl.textContent = data.expedition_service;
            if (resiEl) {
                resiEl.textContent = data.tracking_number ? data.tracking_number : 'Menunggu Input Admin';
            }
            if (hintEl) {
                hintEl.textContent = data.tracking_number
                    ? 'Salin nomor resi di atas untuk melacak paket langsung di situs/aplikasi ekspedisi.'
                    : 'Nomor resi akan tampil otomatis di sini segera setelah paket diserahkan ke ekspedisi.';
            }
            if (copyBtn) copyBtn.classList.toggle('hidden', !data.tracking_number);
        }

        if (map && data.is_delivery_order) {
            const storeLatLng = [data.store.lat, data.store.lng];
            const destLatLng = [data.destination.lat, data.destination.lng];
            destMarker.setLatLng(destLatLng);

            if (data.order_status === 'selesai') {
                courierMarker.setLatLng(destLatLng);
                updateLiveRoadRoute(destLatLng, destLatLng, 'selesai');
            } else if (data.courier.lat && data.courier.lng) {
                const cPos = [data.courier.lat, data.courier.lng];
                courierMarker.setLatLng(cPos);
                courierMarker.setPopupContent(`<strong>${data.courier.name}</strong><br>Update: ${data.courier.updated_at || 'Baru saja'}`);
                updateLiveRoadRoute(cPos, destLatLng, data.order_status);
            } else {
                updateLiveRoadRoute(storeLatLng, destLatLng, data.order_status);
            }
        }

        const logsContainer = document.getElementById('timeline-logs');
        if (logsContainer && Array.isArray(data.logs)) {
            const reversed = [...data.logs].reverse();
            logsContainer.innerHTML = reversed.map((log, idx) => `
                <div class="relative">
                    <span class="absolute -left-[31px] top-1 w-3.5 h-3.5 rounded-full border-2 border-white shadow ${idx === 0 ? 'bg-primary-brown ring-4 ring-primary-brown/20' : 'bg-gray-300'}"></span>
                    <div class="text-xs text-text-light font-semibold">${log.date} • ${log.time} WIB</div>
                    <div class="font-bold text-dark-brown text-sm">${escapeHtml(log.title)}</div>
                    ${log.description ? `<div class="text-xs text-text-muted mt-0.5">${escapeHtml(log.description)}</div>` : ''}
                </div>
            `).join('');
        }
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text || '';
        return div.innerHTML;
    }

    function copyResiNumber() {
        const resi = (document.getElementById('tracking-resi-number')?.textContent || '').trim();
        if (!resi || resi === 'Menunggu Input Admin') return;
        navigator.clipboard?.writeText(resi).then(() => {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Nomor resi disalin!', text: resi, showConfirmButton: false, timer: 1800 });
            } else {
                alert('Nomor resi disalin: ' + resi);
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initMap(INITIAL_DATA);
        applyTrackingUpdate(INITIAL_DATA);

        setInterval(async () => {
            try {
                const res = await fetch(TRACK_API_URL, { headers: { 'Accept': 'application/json' } });
                if (res.ok) {
                    const freshData = await res.json();
                    applyTrackingUpdate(freshData);
                }
            } catch (err) {
                console.warn('Tracking poll failed:', err);
            }
        }, 5000);
    });
</script>
@endif
@endsection
