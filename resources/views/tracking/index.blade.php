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
    @keyframes alfazzaBellSwing {
        0%, 60%, 100% { transform: rotate(0deg); }
        10% { transform: rotate(16deg); }
        20% { transform: rotate(-14deg); }
        30% { transform: rotate(12deg); }
        40% { transform: rotate(-8deg); }
        50% { transform: rotate(4deg); }
    }
    .alfazza-bell-swing {
        display: inline-block;
        transform-origin: top center;
        animation: alfazzaBellSwing 1.8s ease-in-out infinite;
    }
</style>

<div class="max-w-5xl my-3 sm:my-6 md:my-10 mx-auto px-3.5 sm:px-5">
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
                    <input type="text" name="invoice" value="{{ $query }}" placeholder="Masukkan No. Invoice..." required class="w-full pl-11 pr-4 py-3 border-2 border-border-medium rounded-xl text-sm md:text-base outline-none focus:border-primary-brown transition">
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
        <div class="mb-3 sm:mb-5 flex items-center justify-between gap-2.5">
            <a href="{{ route('tracking.index') }}" class="h-10 inline-flex items-center gap-2 text-xs sm:text-sm font-bold text-primary-brown hover:text-dark-brown no-underline bg-white px-3.5 sm:px-4 rounded-xl border border-border-cream shadow-xs transition min-w-0">
                <i class="fa-solid fa-arrow-left shrink-0"></i>
                <span class="truncate">Kembali ke Lacak &amp; Draft Pesanan</span>
            </a>
            @if(!in_array($transaction->order_status, ['selesai', 'ditolak'], true) && !empty($vapidPublicKey))
                <button type="button" id="btn-track-push" class="relative w-10 h-10 sm:w-auto sm:px-3.5 rounded-xl text-xs font-bold bg-white hover:bg-bg-cream text-[#4a3728] border border-border-medium cursor-pointer transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap shrink-0 shadow-xs">
                    <i class="fa-solid fa-bell text-base alfazza-bell-swing"></i>
                    <span class="hidden sm:inline">Aktifkan Notifikasi</span>
                    <span class="absolute top-1.5 right-1.5 sm:hidden w-2 h-2 rounded-full bg-amber-500 ring-2 ring-white animate-ping"></span>
                    <span class="absolute top-1.5 right-1.5 sm:hidden w-2 h-2 rounded-full bg-amber-500 ring-2 ring-white"></span>
                </button>
            @endif
        </div>
        <div id="tracking-live-toast" class="fixed top-4 right-4 left-4 sm:left-auto sm:w-[370px] z-[9999] hidden">
            <div class="bg-[#4a3728] text-white rounded-2xl shadow-2xl border border-amber-300/30 p-4 flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-400/20 text-amber-300 flex items-center justify-center shrink-0 text-lg">
                    <i class="fa-solid fa-bell"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-amber-300">Update Pesanan</div>
                    <div id="tracking-live-toast-title" class="font-extrabold text-sm leading-snug mt-0.5"></div>
                    <div id="tracking-live-toast-body" class="text-xs text-amber-100/90 mt-1 leading-relaxed"></div>
                </div>
                <button type="button" onclick="hideTrackingNotification()" aria-label="Tutup notifikasi" class="text-amber-200/80 hover:text-white bg-transparent border-none cursor-pointer p-1 text-base leading-none shrink-0">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        <!-- Live Tracking Dashboard -->
        <div id="tracking-root" class="space-y-4 sm:space-y-6">
            <!-- Top Summary Card -->
            <div class="bg-white rounded-3xl p-4 sm:p-6 md:p-8 shadow-[0_8px_30px_rgba(74,55,40,0.06)] border border-border-cream/80">
                <div class="border-b border-border-light/80 pb-4 mb-4 sm:pb-5 sm:mb-6">
                    <!-- Baris Atas: Label Pemesan & Status Pembayaran -->
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <span class="text-[11px] font-bold uppercase tracking-[0.12em] text-text-light">Pemesan</span>
                        <span id="payment-badge" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold tracking-wide whitespace-nowrap shrink-0 {{ $transaction->payment_status === 'success' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200/80' : ($transaction->payment_status === 'pending' ? 'bg-amber-50 text-amber-700 ring-1 ring-amber-200/80' : 'bg-red-50 text-red-700 ring-1 ring-red-200/80') }}">
                            <i class="fa-solid {{ $transaction->payment_status === 'success' ? 'fa-circle-check text-emerald-600' : ($transaction->payment_status === 'pending' ? 'fa-clock text-amber-600' : 'fa-circle-xmark text-red-600') }}"></i>
                            <span>{{ $transaction->payment_status === 'success' ? 'Lunas' : ($transaction->payment_status === 'pending' ? 'Menunggu Bayar' : ucfirst($transaction->payment_status)) }}</span>
                        </span>
                    </div>

                    <!-- Nama Pemesan -->
                    <h2 class="text-2xl md:text-[28px] font-extrabold text-dark-brown tracking-tight m-0 mb-2 leading-tight">
                        {{ $trackingPayload['customer_name'] }}
                    </h2>

                    <!-- Meta Ringkas: Invoice • Tanggal • Layanan (tanpa kotak bertumpuk) -->
                    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-text-muted">
                        <span class="font-mono font-semibold text-dark-brown/90 whitespace-nowrap">{{ $transaction->invoice_number }}</span>
                        @if($trackingPayload['short_code'])
                            <span class="text-border-medium">•</span>
                            <span class="text-[11px] bg-primary-brown text-white px-2 py-0.5 rounded-md font-semibold whitespace-nowrap">Kode: {{ $trackingPayload['short_code'] }}</span>
                        @endif
                        <span class="text-border-medium">•</span>
                        <span class="whitespace-nowrap">{{ $trackingPayload['created_at'] }}</span>
                        @if($transaction->is_sameday && $trackingPayload['is_delivery_order'])
                            <span class="text-border-medium">•</span>
                            <span class="inline-flex items-center gap-1 font-semibold text-primary-brown whitespace-nowrap">
                                <i class="fa-solid fa-bolt text-[11px]"></i> Same-Day Delivery
                            </span>
                        @endif
                        @if($trackingPayload['is_expedition_order'])
                            <span class="text-border-medium">•</span>
                            <span class="inline-flex items-center gap-1 font-semibold text-primary-brown whitespace-nowrap">
                                <i class="fa-solid fa-box-open text-[11px]"></i> Ekspedisi ({{ $trackingPayload['expedition_service'] ?? 'Luar Kota' }})
                            </span>
                        @elseif($trackingPayload['is_pickup_order'])
                            <span class="text-border-medium">•</span>
                            <span class="inline-flex items-center gap-1 font-semibold text-primary-brown whitespace-nowrap">
                                <i class="fa-solid fa-store text-[11px]"></i> Ambil di Toko
                            </span>
                        @endif
                        @if($transaction->order_type === 'qr')
                            <span class="text-border-medium">•</span>
                            <span class="inline-flex items-center gap-1 font-semibold text-primary-brown whitespace-nowrap">
                                <i class="fa-solid fa-qrcode text-[11px]"></i> QR ({{ $transaction->table_number ?? 'Dine-In' }})
                            </span>
                        @endif
                    </div>

                    <!-- Highlight Strip Estimasi & Sinkronisasi -->
                    <div class="mt-3 sm:mt-4 bg-gradient-to-r from-[#fbf6ef] to-[#f8f1e7] rounded-2xl px-3.5 py-2.5 sm:px-4 sm:py-3 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-white text-primary-brown shadow-xs border border-border-cream/80 flex items-center justify-center shrink-0 text-sm">
                            <i class="fa-regular fa-clock"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div id="eta-badge" class="text-xs sm:text-sm font-bold text-dark-brown leading-snug">
                                <span id="eta-text">{{ $transaction->estimated_arrival ?? ($transaction->delivery_date ? 'Jadwal: ' . \Carbon\Carbon::parse($transaction->delivery_date)->translatedFormat('d M Y') : 'Sedang diproses') }}</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-text-light mt-0.5">
                                <span id="live-indicator" class="inline-flex items-center gap-1 font-semibold text-emerald-700 whitespace-nowrap">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Live
                                </span>
                                <span class="text-border-medium">•</span>
                                <span>Diperbarui <span id="last-sync-time" class="font-mono font-semibold text-text-muted">{{ now()->format('H:i:s') }}</span></span>
                            </div>
                        </div>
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
                    <div class="absolute top-6 sm:top-8 {{ $isQr ? 'left-[10%] right-[10%]' : 'left-[12.5%] right-[12.5%]' }} h-1 sm:h-1.5 bg-gray-200 rounded-full z-0">
                        <div id="stepper-progress-bar" class="h-full bg-primary-brown rounded-full transition-all duration-500" style="width: 0%;"></div>
                    </div>

                    <div class="grid {{ $isQr ? 'grid-cols-5' : 'grid-cols-4' }} gap-1 sm:gap-4 relative z-10">
                        @foreach($steps as $idx => $step)
                            <div class="step-item flex flex-col items-center text-center" data-step-index="{{ $idx }}" data-step-key="{{ $step['key'] }}">
                                <div class="step-circle w-9 h-9 sm:w-12 sm:h-12 rounded-full flex items-center justify-center text-sm sm:text-lg font-bold border-2 sm:border-4 border-white shadow-md transition-all duration-300 bg-gray-200 text-gray-500">
                                    <i class="fa-solid {{ $step['icon'] }}"></i>
                                </div>
                                <span class="step-label mt-2 sm:mt-2.5 text-[10px] sm:text-xs md:text-sm leading-tight font-bold text-gray-400 transition-colors">{{ $step['label'] }}</span>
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
                    <h3 class="text-lg font-extrabold text-dark-brown m-0 mb-5 flex items-center gap-2">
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
                        <div class="mt-4 pt-3 border-t border-dashed border-border-light flex justify-between items-center gap-3 text-sm text-text-muted">
                            <span class="min-w-0">
                                Ongkos Kirim
                                @if($trackingPayload['is_expedition_order'])
                                    ({{ $trackingPayload['expedition_service'] ?? 'Ekspedisi' }})
                                @elseif($trackingPayload['is_pickup_order'])
                                    (Ambil di Toko)
                                @else
                                    (Kurir Al-Fazza{{ $trackingPayload['shipping_distance_km'] ? ' • ~' . number_format($trackingPayload['shipping_distance_km'], 1) . ' km' : '' }})
                                @endif
                            </span>
                            <span class="font-bold whitespace-nowrap shrink-0 {{ ($trackingPayload['shipping_cost'] ?? 0) > 0 ? 'text-dark-brown' : 'text-success' }}">
                                {{ ($trackingPayload['shipping_cost'] ?? 0) > 0 ? 'Rp ' . number_format($trackingPayload['shipping_cost'], 0, ',', '.') : 'Gratis (Rp 0)' }}
                            </span>
                        </div>
                    @endif

                    <div class="mt-4 pt-4 border-t-2 border-border-cream flex justify-between items-center gap-3 text-lg font-extrabold text-dark-brown">
                        <span>Total Pembayaran</span>
                        <span class="text-primary-brown whitespace-nowrap shrink-0">Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            @if(session('success'))
                <div class="bg-green-50 border-l-4 border-l-success text-green-800 py-3.5 px-5 rounded-xl font-semibold flex items-center gap-2.5 shadow-xs">
                    <i class="fa-solid fa-circle-check text-lg"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if(session('error'))
                <div class="bg-bg-danger-light border-l-4 border-l-danger text-text-danger-dark py-3.5 px-5 rounded-xl font-semibold flex items-center gap-2.5 shadow-xs">
                    <i class="fa-solid fa-triangle-exclamation text-lg"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if($transaction->order_status === 'selesai')
                @php
                    $uniqueDetails = $transaction->details->unique('product_id');
                    $hasUnreviewedProduct = $uniqueDetails->contains(fn ($d) => !$existingReviews->has($d->product_id));
                    $canReviewCourier = $trackingPayload['is_delivery_order'] && $transaction->courier_rating === null;
                    $canSubmitAnyReview = $hasUnreviewedProduct || $canReviewCourier;
                @endphp
                <!-- Kartu Rating & Ulasan Produk & Kurir (Muncul saat pesanan Selesai) -->
                <div id="review-section" class="bg-white rounded-2xl p-5 sm:p-6 md:p-8 shadow-[0_4px_20px_rgba(0,0,0,0.06)] border border-border-cream">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border-light pb-4 mb-5">
                        <div>
                            <h3 class="text-lg sm:text-xl font-extrabold text-dark-brown m-0 flex items-center gap-2">
                                <i class="fa-solid fa-star text-yellow-400"></i> Rating &amp; Ulasan Pesanan
                                <span class="text-xs font-semibold text-text-light">(Opsional)</span>
                            </h3>
                            <p class="text-xs sm:text-sm text-text-muted m-0 mt-1">
                                Bagikan pengalaman Anda untuk produk{{ $trackingPayload['is_delivery_order'] ? ' dan layanan kurir pengantar' : '' }} Al-Fazza Bakery, atau langsung klik Selesai.
                            </p>
                        </div>
                        @if(!$canSubmitAnyReview)
                            <span class="py-1 px-3 rounded-full text-xs font-bold bg-green-100 text-green-800 inline-flex items-center gap-1.5">
                                <i class="fa-solid fa-circle-check"></i> Ulasan Lengkap
                            </span>
                        @endif
                    </div>

                    <form action="{{ route('tracking.review.store', ['invoice' => $transaction->invoice_number]) }}" method="POST" class="space-y-5" onsubmit="try { const k='alfazza_online_order_drafts'; const arr=JSON.parse(localStorage.getItem(k)||'[]'); const next=Array.isArray(arr)?arr.filter(d=>d&&d.invoice!==@js($transaction->invoice_number)):[]; if(next.length){localStorage.setItem(k,JSON.stringify(next));}else{localStorage.removeItem(k);} } catch(_) {}">
                        @csrf

                        @if($uniqueDetails->count() > 0)
                            <div class="space-y-4">
                                <div class="text-xs font-bold uppercase tracking-wider text-text-light">Ulasan Produk</div>
                                @foreach($uniqueDetails as $detail)
                                    @php
                                        $savedRev = $existingReviews->get($detail->product_id);
                                        $prodName = $detail->product->nama ?? 'Produk';
                                    @endphp
                                    <div class="p-4 rounded-xl bg-bg-light border border-border-light">
                                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                            <div class="font-bold text-sm sm:text-base text-dark-brown">{{ $prodName }}</div>
                                            @if($savedRev)
                                                <div class="flex items-center gap-1 text-yellow-400 text-sm">
                                                    @for($s = 1; $s <= 5; $s++)
                                                        <i class="fa-{{ $s <= $savedRev->rating ? 'solid' : 'regular' }} fa-star"></i>
                                                    @endfor
                                                    <span class="text-xs font-bold text-success ml-1">Tersimpan</span>
                                                </div>
                                            @endif
                                        </div>

                                        @if($savedRev)
                                            @if($savedRev->comment)
                                                <p class="text-xs sm:text-sm text-text-medium m-0 italic">"{{ $savedRev->comment }}"</p>
                                            @endif
                                        @else
                                            <div class="mb-2.5">
                                                <input type="hidden" name="product_ratings[{{ $detail->product_id }}]" id="rating-prod-{{ $detail->product_id }}" value="">
                                                <div class="flex items-center gap-1.5" data-star-group="rating-prod-{{ $detail->product_id }}">
                                                    @for($s = 1; $s <= 5; $s++)
                                                        <button type="button" onclick="setStarRating('rating-prod-{{ $detail->product_id }}', {{ $s }})" aria-label="Beri {{ $s }} bintang untuk {{ $prodName }}" class="star-btn text-2xl text-gray-300 hover:text-yellow-400 bg-transparent border-none p-0.5 cursor-pointer transition" data-value="{{ $s }}">
                                                            <i class="fa-solid fa-star"></i>
                                                        </button>
                                                    @endfor
                                                    <span class="star-label text-xs font-semibold text-text-light ml-2">Pilih bintang</span>
                                                </div>
                                            </div>
                                            <textarea name="product_comments[{{ $detail->product_id }}]" rows="2" maxlength="1000" placeholder="Tulis ulasan rasa, tekstur, atau kemasan {{ $prodName }} (opsional)..." class="w-full p-2.5 text-xs sm:text-sm border border-border-medium rounded-lg bg-white outline-none focus:border-primary-brown"></textarea>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if($trackingPayload['is_delivery_order'])
                            <div class="space-y-3 pt-2 border-t border-border-light">
                                <div class="text-xs font-bold uppercase tracking-wider text-text-light">Ulasan Kurir Pengantar</div>
                                <div class="p-4 rounded-xl bg-bg-cream/60 border border-border-cream">
                                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                        <div class="flex items-center gap-2.5">
                                            <span class="w-9 h-9 rounded-full bg-primary-brown text-white inline-flex items-center justify-center text-sm">
                                                <i class="fa-solid fa-motorcycle"></i>
                                            </span>
                                            <div>
                                                <div class="font-bold text-sm sm:text-base text-dark-brown">{{ $trackingPayload['courier']['name'] }}</div>
                                                <div class="text-[11px] text-text-muted">Kurir Al-Fazza Bakery</div>
                                            </div>
                                        </div>
                                        @if($transaction->courier_rating !== null)
                                            <div class="flex items-center gap-1 text-yellow-400 text-sm">
                                                @for($s = 1; $s <= 5; $s++)
                                                    <i class="fa-{{ $s <= $transaction->courier_rating ? 'solid' : 'regular' }} fa-star"></i>
                                                @endfor
                                                <span class="text-xs font-bold text-success ml-1">Tersimpan</span>
                                            </div>
                                        @endif
                                    </div>

                                    @if($transaction->courier_rating !== null)
                                        @if($transaction->courier_review)
                                            <p class="text-xs sm:text-sm text-text-medium m-0 italic">"{{ $transaction->courier_review }}"</p>
                                        @endif
                                    @else
                                        <div class="mb-2.5">
                                            <input type="hidden" name="courier_rating" id="rating-courier" value="">
                                            <div class="flex items-center gap-1.5" data-star-group="rating-courier">
                                                @for($s = 1; $s <= 5; $s++)
                                                    <button type="button" onclick="setStarRating('rating-courier', {{ $s }})" aria-label="Beri {{ $s }} bintang untuk kurir" class="star-btn text-2xl text-gray-300 hover:text-yellow-400 bg-transparent border-none p-0.5 cursor-pointer transition" data-value="{{ $s }}">
                                                        <i class="fa-solid fa-star"></i>
                                                    </button>
                                                @endfor
                                                <span class="star-label text-xs font-semibold text-text-light ml-2">Pilih bintang</span>
                                            </div>
                                        </div>
                                        <textarea name="courier_review" rows="2" maxlength="1000" placeholder="Bagaimana kecepatan & keramahan kurir pengantar? (opsional)..." class="w-full p-2.5 text-xs sm:text-sm border border-border-medium rounded-lg bg-white outline-none focus:border-primary-brown"></textarea>
                                    @endif
                                </div>
                            </div>
                        @endif

                        <div class="flex justify-end pt-2">
                            <button type="submit" class="w-full sm:w-auto bg-success hover:bg-green-700 text-white border-none py-3 px-7 rounded-xl font-bold text-sm cursor-pointer transition inline-flex items-center justify-center gap-2 shadow-sm">
                                <i class="fa-solid fa-circle-check"></i> Selesai
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    @else
        <!-- Pencarian Ringkas & Modern via Nomor Invoice -->
        <div class="mb-6">
            <div class="bg-white rounded-2xl p-2 sm:p-2.5 border border-border-cream shadow-[0_2px_14px_rgba(74,55,40,0.06)]">
                <form id="draft-search-form" action="{{ route('tracking.index') }}" method="GET" class="flex items-center gap-2">
                    <div class="relative flex-1 min-w-0">
                        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-text-light text-sm pointer-events-none"></i>
                        <input
                            id="draft-search-input"
                            type="text"
                            name="invoice"
                            value="{{ $query ?? '' }}"
                            placeholder="Masukkan No. Invoice..."
                            required
                            class="w-full pl-10 pr-3 py-2.5 bg-transparent border-none text-xs sm:text-sm text-dark-brown placeholder:text-text-light outline-none font-medium"
                        >
                    </div>
                    <button id="draft-search-btn" type="submit" class="bg-[#4a3728] hover:bg-[#3a2a1e] text-white px-4 sm:px-5 py-2.5 rounded-xl font-bold text-xs sm:text-sm border-none cursor-pointer transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap shrink-0 shadow-xs">
                        <i class="fa-solid fa-route"></i>
                        <span>Lacak</span>
                    </button>
                </form>
            </div>
            <p id="draft-search-error" class="hidden text-xs text-danger font-semibold mt-2 mb-0 px-1"></p>
        </div>

        <!-- Daftar Draft Pesanan Aktif di Perangkat Ini (localStorage) -->
        <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-xl md:text-2xl font-extrabold text-dark-brown m-0 flex items-center gap-2.5">
                    <i class="fa-solid fa-receipt text-primary-brown"></i> Draft Pesanan
                </h2>
                <p class="text-xs md:text-sm text-text-muted m-0 mt-1">Daftar pesanan aktif Anda yang sedang diproses atau menunggu pembayaran.</p>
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

        function saveDraftItem(data) {
            if (!data || !data.invoice_number) return;
            const drafts = loadDrafts().filter(d => d.invoice !== data.invoice_number);
            drafts.unshift({
                invoice: data.invoice_number,
                customer_name: data.customer_name || 'Pelanggan',
                total_amount: data.total_amount || 0,
                track_url: '/lacak?invoice=' + encodeURIComponent(data.invoice_number),
                check_url: '/api/tracking/' + encodeURIComponent(data.invoice_number),
                saved_at: Date.now(),
            });
            try {
                localStorage.setItem(DRAFTS_KEY, JSON.stringify(drafts.slice(0, 10)));
            } catch (_) {}
        }

        const searchForm = document.getElementById('draft-search-form');
        const searchInput = document.getElementById('draft-search-input');
        const searchBtn = document.getElementById('draft-search-btn');
        const searchErr = document.getElementById('draft-search-error');

        if (searchForm && searchInput) {
            searchForm.addEventListener('submit', async function (e) {
                e.preventDefault();
                const code = (searchInput.value || '').trim();
                if (!code) return;

                if (searchErr) {
                    searchErr.classList.add('hidden');
                    searchErr.textContent = '';
                }
                if (searchBtn) {
                    searchBtn.disabled = true;
                    searchBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> <span>Mencari...</span>';
                }

                try {
                    const res = await fetch('/api/tracking/' + encodeURIComponent(code), {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!res.ok) {
                        if (searchErr) {
                            searchErr.textContent = `Pesanan dengan kode "${code}" tidak ditemukan. Periksa kembali nomor invoice Anda.`;
                            searchErr.classList.remove('hidden');
                        }
                        return;
                    }
                    const data = await res.json();
                    saveDraftItem(data);
                    searchInput.value = '';
                    await renderDraftOrders();
                } catch (_) {
                    if (searchErr) {
                        searchErr.textContent = 'Gagal mencari pesanan. Silakan coba lagi.';
                        searchErr.classList.remove('hidden');
                    }
                } finally {
                    if (searchBtn) {
                        searchBtn.disabled = false;
                        searchBtn.innerHTML = '<i class="fa-solid fa-route"></i> <span>Lacak</span>';
                    }
                }
            });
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
                const checkUrl = item.check_url || ('/api/tracking/' + encodeURIComponent(item.invoice));
                try {
                    const res = await fetch(checkUrl, { headers: { 'Accept': 'application/json' } });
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
                    : '';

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
                            <a href="${esc(item.track_url || ('/lacak?invoice=' + encodeURIComponent(item.invoice)))}" class="flex-1 sm:flex-none text-center bg-btn-navy hover:bg-btn-navy-hover text-white py-2.5 px-5 rounded-xl font-bold text-xs sm:text-sm no-underline inline-flex items-center justify-center gap-2 transition shadow-xs whitespace-nowrap">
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
        if (bar) {
            bar.style.width = percent + '%';
            bar.classList.toggle('bg-success', orderStatus === 'selesai');
            bar.classList.toggle('bg-primary-brown', orderStatus !== 'selesai');
        }

        document.querySelectorAll('.step-item').forEach((el) => {
            const idx = parseInt(el.dataset.stepIndex, 10);
            const circle = el.querySelector('.step-circle');
            const label = el.querySelector('.step-label');

            if (currentIdx >= 0 && idx < currentIdx) {
                circle.className = 'step-circle w-9 h-9 sm:w-12 sm:h-12 rounded-full flex items-center justify-center text-sm sm:text-lg font-bold border-2 sm:border-4 border-white shadow-md transition-all duration-300 bg-success text-white';
                label.className = 'step-label mt-2 sm:mt-2.5 text-[10px] sm:text-xs md:text-sm leading-tight font-bold text-success transition-colors';
            } else if (currentIdx >= 0 && idx === currentIdx) {
                const isFinalDone = el.dataset.stepKey === 'selesai';
                const shouldWiggle = ['diproses', 'siap_disajikan', 'dikirim'].includes(el.dataset.stepKey);
                if (isFinalDone) {
                    circle.className = 'step-circle w-9 h-9 sm:w-12 sm:h-12 rounded-full flex items-center justify-center text-sm sm:text-lg font-bold border-2 sm:border-4 border-white shadow-lg transition-all duration-300 bg-success text-white ring-4 ring-success/25 scale-120';
                    label.className = 'step-label mt-2.5 sm:mt-3 text-[11px] sm:text-sm md:text-base leading-tight font-extrabold text-success transition-colors';
                } else {
                    circle.className = 'step-circle w-9 h-9 sm:w-12 sm:h-12 rounded-full flex items-center justify-center text-sm sm:text-lg font-bold border-2 sm:border-4 border-white shadow-lg transition-all duration-300 bg-primary-brown text-white ring-4 ring-primary-brown/25 ' + (shouldWiggle ? 'alfazza-step-wiggle' : 'scale-110');
                    label.className = 'step-label mt-2 sm:mt-2.5 text-[10px] sm:text-xs md:text-sm leading-tight font-extrabold text-dark-brown transition-colors';
                }
            } else {
                circle.className = 'step-circle w-9 h-9 sm:w-12 sm:h-12 rounded-full flex items-center justify-center text-sm sm:text-lg font-bold border-2 sm:border-4 border-white shadow-md transition-all duration-300 bg-gray-200 text-gray-400';
                label.className = 'step-label mt-2 sm:mt-2.5 text-[10px] sm:text-xs md:text-sm leading-tight font-bold text-gray-400 transition-colors';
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
            const isSuccess = data.payment_status === 'success';
            const isPending = data.payment_status === 'pending';
            const label = isSuccess ? 'Lunas' : (isPending ? 'Menunggu Bayar' : data.payment_status.charAt(0).toUpperCase() + data.payment_status.slice(1));
            const icon = isSuccess ? 'fa-circle-check text-green-600' : (isPending ? 'fa-clock text-amber-600' : 'fa-circle-xmark text-red-600');
            payBadge.innerHTML = `<i class="fa-solid ${icon}"></i><span>${label}</span>`;
            payBadge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold tracking-wide whitespace-nowrap shrink-0 ' + (
                isSuccess ? 'bg-green-50/90 text-green-800 border border-green-200/80' :
                isPending ? 'bg-amber-50/90 text-amber-800 border border-amber-200/80' : 'bg-red-50/90 text-red-800 border border-red-200/80'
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

    let trackingAudioCtx = null;
    let trackingBellAudio = null;
    let trackingBellWavUrl = null;
    let lastTrackingSoundAt = 0;
    let trackingToastTimer = null;

    function buildKasirBellWavUrl() {
        if (trackingBellWavUrl) return trackingBellWavUrl;
        try {
            const sampleRate = 22050;
            const durationSec = 1.45;
            const numSamples = Math.floor(sampleRate * durationSec);
            const buffer = new ArrayBuffer(44 + numSamples * 2);
            const view = new DataView(buffer);
            const writeStr = (off, str) => { for (let i = 0; i < str.length; i++) view.setUint8(off + i, str.charCodeAt(i)); };

            writeStr(0, 'RIFF');
            view.setUint32(4, 36 + numSamples * 2, true);
            writeStr(8, 'WAVE');
            writeStr(12, 'fmt ');
            view.setUint32(16, 16, true);
            view.setUint16(20, 1, true);
            view.setUint16(22, 1, true);
            view.setUint32(24, sampleRate, true);
            view.setUint32(28, sampleRate * 2, true);
            view.setUint16(32, 2, true);
            view.setUint16(34, 16, true);
            writeStr(36, 'data');
            view.setUint32(40, numSamples * 2, true);

            const notes = [];
            [0, 0.65].forEach((offset) => {
                [587.33, 880.0, 1174.66].forEach((freq, i) => {
                    notes.push({ freq, start: offset + i * 0.11, dur: 0.42 });
                });
            });

            for (let i = 0; i < numSamples; i++) {
                const t = i / sampleRate;
                let sample = 0;
                for (let n = 0; n < notes.length; n++) {
                    const note = notes[n];
                    const dt = t - note.start;
                    if (dt >= 0 && dt <= note.dur) {
                        const env = dt < 0.015 ? (dt / 0.015) : Math.pow(0.001, (dt - 0.015) / (note.dur - 0.015));
                        const phase = (dt * note.freq) % 1;
                        const tri = 4 * Math.abs(phase - 0.5) - 1;
                        sample += tri * env * 0.48;
                    }
                }
                const clamped = Math.max(-1, Math.min(1, sample));
                view.setInt16(44 + i * 2, Math.floor(clamped * 32767), true);
            }

            trackingBellWavUrl = URL.createObjectURL(new Blob([buffer], { type: 'audio/wav' }));
            return trackingBellWavUrl;
        } catch (_) {
            return null;
        }
    }

    function unlockTrackingAudio() {
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (AudioCtx) {
                if (!trackingAudioCtx) trackingAudioCtx = new AudioCtx();
                if (trackingAudioCtx.state === 'suspended') trackingAudioCtx.resume().catch(() => {});
            }
            if (!trackingBellAudio) {
                const url = buildKasirBellWavUrl();
                if (url) {
                    trackingBellAudio = new Audio(url);
                    trackingBellAudio.preload = 'auto';
                    trackingBellAudio.volume = 1.0;
                    trackingBellAudio.muted = true;
                    trackingBellAudio.play().then(() => {
                        trackingBellAudio.pause();
                        trackingBellAudio.currentTime = 0;
                        trackingBellAudio.muted = false;
                    }).catch(() => {
                        trackingBellAudio.muted = false;
                    });
                }
            }
        } catch (_) {}
    }

    ['pointerdown', 'touchstart', 'click', 'keydown'].forEach((evt) => {
        window.addEventListener(evt, unlockTrackingAudio, { passive: true });
    });

    function scheduleKasirBellNodes(ctx) {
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
                gain.gain.linearRampToValueAtTime(0.9, t + 0.015);
                gain.gain.exponentialRampToValueAtTime(0.001, t + 0.42);
                osc.connect(gain);
                gain.connect(comp);
                osc.start(t);
                osc.stop(t + 0.44);
            });
        });
    }

    function playFallbackBellAudio() {
        try {
            if (!trackingBellAudio) {
                const url = buildKasirBellWavUrl();
                if (url) {
                    trackingBellAudio = new Audio(url);
                    trackingBellAudio.volume = 1.0;
                }
            }
            if (trackingBellAudio) {
                trackingBellAudio.muted = false;
                trackingBellAudio.currentTime = 0;
                trackingBellAudio.play().catch(() => {});
            }
        } catch (_) {}
    }

    function playTrackingOrderBell() {
        const nowMs = Date.now();
        if (nowMs - lastTrackingSoundAt < 900) return;
        lastTrackingSoundAt = nowMs;

        if (trackingAudioCtx && trackingAudioCtx.state === 'running') {
            scheduleKasirBellNodes(trackingAudioCtx);
            return;
        }
        // Langsung putar fallback WAV tanpa menunggu Promise resume agar tidak ada delay
        playFallbackBellAudio();
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (AudioCtx) {
                if (!trackingAudioCtx) trackingAudioCtx = new AudioCtx();
                if (trackingAudioCtx.state === 'suspended') trackingAudioCtx.resume().catch(() => {});
            }
        } catch (_) {}
    }

    const TRACK_TOAST_STORAGE_KEY = 'alfazza_track_toast_' + (INITIAL_DATA?.invoice_number || '');

    function renderTrackingToast(title, body) {
        const toast = document.getElementById('tracking-live-toast');
        const titleEl = document.getElementById('tracking-live-toast-title');
        const bodyEl = document.getElementById('tracking-live-toast-body');
        if (toast && titleEl && bodyEl) {
            titleEl.textContent = title || 'Pembaruan Pesanan';
            bodyEl.textContent = body || '';
            toast.classList.remove('hidden');
        }
    }

    function showTrackingNotification(title, body) {
        renderTrackingToast(title, body);
        try {
            if (TRACK_TOAST_STORAGE_KEY) {
                localStorage.setItem(TRACK_TOAST_STORAGE_KEY, JSON.stringify({
                    title: title || 'Pembaruan Pesanan',
                    body: body || '',
                }));
            }
        } catch (_) {}
        playTrackingOrderBell();
        try { navigator.vibrate?.([200, 100, 200]); } catch (_) {}

        if (document.hidden && 'Notification' in window && Notification.permission === 'granted' && 'serviceWorker' in navigator) {
            navigator.serviceWorker.getRegistration('/sw-order-push.js').then((reg) => {
                if (reg) {
                    reg.showNotification(title || 'AL-FAZZA BAKERY', {
                        body: body || 'Ada pembaruan pesanan Anda.',
                        icon: '/assets/img/logo.png',
                        badge: '/assets/img/logo.png',
                        tag: 'alfazza-track-live-' + Date.now(),
                        renotify: true,
                        silent: false,
                        vibrate: [200, 100, 200],
                        data: { url: window.location.href },
                    }).catch(() => {});
                }
            }).catch(() => {});
        }
    }

    function hideTrackingNotification() {
        const toast = document.getElementById('tracking-live-toast');
        if (toast) toast.classList.add('hidden');
        clearTimeout(trackingToastTimer);
        try {
            if (TRACK_TOAST_STORAGE_KEY) localStorage.removeItem(TRACK_TOAST_STORAGE_KEY);
        } catch (_) {}
    }

    const STATUS_LABELS_NOTIF = {
        baru: 'Pesanan Diterima',
        dikonfirmasi: 'Pesanan Dikonfirmasi',
        diproses: 'Pesanan Sedang Diproses',
        siap_disajikan: 'Pesanan Siap Disajikan',
        dikirim: 'Pesanan Sedang Diantar',
        selesai: 'Pesanan Tiba & Selesai',
        ditolak: 'Pesanan Dibatalkan',
    };

    document.addEventListener('DOMContentLoaded', () => {
        // Sinkronkan pesanan ke Draft Pesanan perangkat ini (hapus jika sudah selesai/ditolak)
        try {
            const DRAFTS_KEY = 'alfazza_online_order_drafts';
            const raw = localStorage.getItem(DRAFTS_KEY);
            let drafts = raw ? JSON.parse(raw) : [];
            if (!Array.isArray(drafts)) drafts = [];
            if (INITIAL_DATA && INITIAL_DATA.invoice_number) {
                drafts = drafts.filter(d => d && d.invoice && d.invoice !== INITIAL_DATA.invoice_number);
                if (INITIAL_DATA.order_status !== 'selesai' && INITIAL_DATA.order_status !== 'ditolak') {
                    drafts.unshift({
                        invoice: INITIAL_DATA.invoice_number,
                        customer_name: INITIAL_DATA.customer_name || 'Pelanggan',
                        total_amount: INITIAL_DATA.total_amount || 0,
                        track_url: '/lacak?invoice=' + encodeURIComponent(INITIAL_DATA.invoice_number),
                        check_url: '/api/tracking/' + encodeURIComponent(INITIAL_DATA.invoice_number),
                        saved_at: Date.now(),
                    });
                }
                if (drafts.length > 0) {
                    localStorage.setItem(DRAFTS_KEY, JSON.stringify(drafts.slice(0, 10)));
                } else {
                    localStorage.removeItem(DRAFTS_KEY);
                }
            }
        } catch (_) {}

        // Pulihkan notifikasi yang belum ditutup pelanggan setelah refresh
        try {
            const savedToastRaw = TRACK_TOAST_STORAGE_KEY ? localStorage.getItem(TRACK_TOAST_STORAGE_KEY) : null;
            if (savedToastRaw) {
                const savedToast = JSON.parse(savedToastRaw);
                if (savedToast && (savedToast.title || savedToast.body)) {
                    renderTrackingToast(savedToast.title, savedToast.body);
                }
            }
        } catch (_) {}

        initMap(INITIAL_DATA);
        applyTrackingUpdate(INITIAL_DATA);

        const getLogKey = (log) => log ? `${log.date || ''}|${log.time || ''}|${log.title || ''}|${log.description || ''}` : '';
        let lastOrderStatus = INITIAL_DATA.order_status;
        let lastPaymentStatus = INITIAL_DATA.payment_status;
        let lastLogsCount = Array.isArray(INITIAL_DATA.logs) ? INITIAL_DATA.logs.length : 0;
        let lastLogKey = lastLogsCount > 0 ? getLogKey(INITIAL_DATA.logs[lastLogsCount - 1]) : '';
        let isPollingTracking = false;

        async function pollTrackingOnce() {
            if (isPollingTracking) return;
            isPollingTracking = true;
            try {
                const res = await fetch(TRACK_API_URL, { headers: { 'Accept': 'application/json' } });
                if (res.ok) {
                    const freshData = await res.json();
                    const freshLogs = Array.isArray(freshData.logs) ? freshData.logs : [];
                    const latestLog = freshLogs.length > 0 ? freshLogs[freshLogs.length - 1] : null;
                    const freshLogKey = getLogKey(latestLog);
                    const statusChanged = freshData.order_status !== lastOrderStatus;
                    const becamePaid = lastPaymentStatus !== 'success' && freshData.payment_status === 'success';
                    const hasNewLog = freshLogs.length > lastLogsCount || (freshLogKey !== '' && freshLogKey !== lastLogKey);

                    applyTrackingUpdate(freshData);

                    if (becamePaid) {
                        showTrackingNotification('Pembayaran Berhasil (Lunas)', 'Terima kasih! Pembayaran pesanan Anda telah berhasil dikonfirmasi.');
                    } else if (statusChanged || hasNewLog) {
                        const notifTitle = latestLog?.title || STATUS_LABELS_NOTIF[freshData.order_status] || 'Status Pesanan Diperbarui';
                        const notifBody = latestLog?.description || `Status pesanan kini: ${STATUS_LABELS_NOTIF[freshData.order_status] || freshData.order_status}`;
                        showTrackingNotification(notifTitle, notifBody);
                    }

                    const becameFinished = lastOrderStatus !== 'selesai' && freshData.order_status === 'selesai';
                    lastOrderStatus = freshData.order_status;
                    lastPaymentStatus = freshData.payment_status;
                    lastLogsCount = freshLogs.length;
                    lastLogKey = freshLogKey;

                    if (becameFinished) {
                        setTimeout(() => window.location.reload(), 2200);
                    }
                }
            } catch (err) {
                console.warn('Tracking poll failed:', err);
            } finally {
                isPollingTracking = false;
            }
        }

        unlockTrackingAudio();
        setInterval(pollTrackingOnce, 2000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                unlockTrackingAudio();
                pollTrackingOnce();
            }
        });
        window.addEventListener('focus', () => {
            unlockTrackingAudio();
            pollTrackingOnce();
        });
    });

    function setStarRating(inputId, rating) {
        const input = document.getElementById(inputId);
        if (input) input.value = rating;
        const labels = ['', 'Sangat Kurang', 'Kurang', 'Cukup', 'Bagus', 'Sangat Memuaskan!'];
        const group = document.querySelector(`[data-star-group="${inputId}"]`);
        if (!group) return;
        group.querySelectorAll('.star-btn').forEach((btn) => {
            const val = parseInt(btn.dataset.value, 10);
            btn.classList.toggle('text-yellow-400', val <= rating);
            btn.classList.toggle('text-gray-300', val > rating);
        });
        const lbl = group.querySelector('.star-label');
        if (lbl) {
            lbl.textContent = labels[rating] || '';
            lbl.className = 'star-label text-xs font-bold text-primary-brown ml-2';
        }
    }
</script>
@if(!in_array($transaction->order_status, ['selesai', 'ditolak'], true) && !empty($vapidPublicKey))
<script>
    (function () {
        const vapidKey = @json($vapidPublicKey);
        const subscribeUrl = @json(route('tracking.push.subscribe', ['invoice' => $transaction->invoice_number]));
        const pushStorageKey = 'alfazza_track_push_' + @json($transaction->invoice_number);
        const csrfToken = @json(csrf_token());

        function urlBase64ToUint8Array(base64String) {
            const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
            const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
            const raw = window.atob(base64);
            const out = new Uint8Array(raw.length);
            for (let i = 0; i < raw.length; i++) out[i] = raw.charCodeAt(i);
            return out;
        }

        const btn = document.getElementById('btn-track-push');
        if (!btn) return;

        const supported = Boolean(vapidKey && window.isSecureContext && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window);
        if (!supported || Notification.permission === 'denied') {
            btn.classList.add('hidden');
            return;
        }

        let isPushActive = localStorage.getItem(pushStorageKey) === '1' && Notification.permission === 'granted';

        function renderActivePushBtn() {
            btn.className = 'w-10 h-10 sm:w-auto sm:px-3.5 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 cursor-pointer inline-flex items-center justify-center gap-1.5 whitespace-nowrap shrink-0 shadow-xs transition hover:bg-emerald-100';
            btn.innerHTML = '<i class="fa-solid fa-bell-concierge text-sm"></i> <span class="hidden sm:inline">Notifikasi Aktif</span>';
            btn.disabled = false;
        }

        if (isPushActive) {
            renderActivePushBtn();
        }

        btn.addEventListener('click', async function () {
            if (isPushActive) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Notifikasi Sudah Aktif',
                        text: 'Anda akan menerima pemberitahuan otomatis setiap ada perubahan proses pesanan atau catatan dari kurir.',
                        icon: 'success',
                        confirmButtonText: 'Oke',
                        confirmButtonColor: '#4a3728',
                    });
                } else {
                    alert('Notifikasi pesanan sudah aktif.');
                }
                return;
            }

            let confirmed = false;
            if (typeof Swal !== 'undefined') {
                const result = await Swal.fire({
                    title: 'Aktifkan Notifikasi Pesanan?',
                    text: 'Anda akan menerima pemberitahuan otomatis setiap ada perubahan proses pesanan atau catatan dari kurir, bahkan saat layar HP mati.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Aktifkan',
                    cancelButtonText: 'Nanti Saja',
                    confirmButtonColor: '#4a3728',
                    cancelButtonColor: '#9ca3af',
                    reverseButtons: true,
                });
                confirmed = Boolean(result.isConfirmed);
            } else {
                confirmed = window.confirm('Aktifkan notifikasi otomatis untuk perubahan proses pesanan dan catatan kurir?');
            }

            if (!confirmed) return;

            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> <span class="hidden sm:inline">Mengaktifkan...</span>';
            try {
                const perm = await Notification.requestPermission();
                if (perm !== 'granted') {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fa-solid fa-bell"></i> <span class="hidden sm:inline">Aktifkan Notifikasi</span>';
                    if (perm === 'denied') btn.classList.add('hidden');
                    return;
                }
                const reg = await navigator.serviceWorker.register('/sw-order-push.js');
                await navigator.serviceWorker.ready;
                let sub = await reg.pushManager.getSubscription();
                if (!sub) {
                    sub = await reg.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: urlBase64ToUint8Array(vapidKey),
                    });
                }
                const subJson = sub.toJSON();
                const res = await fetch(subscribeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        endpoint: subJson.endpoint,
                        keys: subJson.keys,
                        contentEncoding: (PushManager.supportedContentEncodings && PushManager.supportedContentEncodings[0]) || 'aes128gcm',
                    }),
                });
                if (!res.ok) throw new Error('Gagal mendaftarkan notifikasi');
                localStorage.setItem(pushStorageKey, '1');
                isPushActive = true;
                renderActivePushBtn();
            } catch (err) {
                console.warn('Web Push tracking error:', err);
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-bell"></i> <span class="hidden sm:inline">Aktifkan Notifikasi</span>';
            }
        });
    })();
</script>
@endif
@endif
@endsection
