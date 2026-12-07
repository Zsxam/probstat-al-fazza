<!DOCTYPE html>
<html lang="id">
<head>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Status Pesanan {{ $transaksi->invoice_number }} - AL-FAZZA BAKERY</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/logo.png') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
    <style>
        @keyframes alfazzaNotifIn {
            0% { opacity: 0; transform: translate(-50%, -28px) scale(0.94); }
            65% { opacity: 1; transform: translate(-50%, 4px) scale(1.01); }
            100% { opacity: 1; transform: translate(-50%, 0) scale(1); }
        }
        @keyframes alfazzaBellSwing {
            0%, 100% { transform: rotate(0deg); }
            20% { transform: rotate(16deg); }
            40% { transform: rotate(-14deg); }
            60% { transform: rotate(10deg); }
            80% { transform: rotate(-6deg); }
        }
        @keyframes alfazzaPulseRing {
            0% { transform: scale(0.92); opacity: 0.7; }
            70% { transform: scale(1.32); opacity: 0; }
            100% { transform: scale(1.32); opacity: 0; }
        }
        @keyframes alfazzaProgress {
            from { width: 100%; }
            to { width: 0%; }
        }
        .alfazza-live-notif {
            animation: alfazzaNotifIn 0.45s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }
        .alfazza-bell-anim {
            animation: alfazzaBellSwing 1.1s ease-in-out infinite;
        }
        .alfazza-pulse-ring {
            animation: alfazzaPulseRing 1.5s cubic-bezier(0.215, 0.61, 0.355, 1) infinite;
        }
        .alfazza-progress-bar {
            animation: alfazzaProgress 7.5s linear forwards;
        }
        @keyframes alfazzaHeaderBellWiggle {
            0%, 48%, 100% { transform: rotate(0deg) scale(1); }
            8% { transform: rotate(26deg) scale(1.14); }
            16% { transform: rotate(-24deg) scale(1.14); }
            24% { transform: rotate(20deg) scale(1.1); }
            32% { transform: rotate(-16deg) scale(1.06); }
            40% { transform: rotate(10deg) scale(1.02); }
        }
        .alfazza-header-bell-wiggle {
            display: inline-block;
            transform-origin: top center;
            animation: alfazzaHeaderBellWiggle 1.5s ease-in-out infinite;
        }
        @keyframes alfazzaStepWiggle {
            0%, 55%, 100% { transform: scale(1.06) rotate(0deg); }
            10% { transform: scale(1.16) rotate(-11deg); }
            20% { transform: scale(1.16) rotate(11deg); }
            30% { transform: scale(1.13) rotate(-8deg); }
            40% { transform: scale(1.10) rotate(6deg); }
            48% { transform: scale(1.08) rotate(-3deg); }
        }
        .alfazza-step-wiggle {
            animation: alfazzaStepWiggle 1.5s ease-in-out infinite;
        }
    </style>
    @if($transaksi->snap_token && $transaksi->payment_status === 'pending' && $transaksi->order_status !== 'ditolak')
        <script type="text/javascript"
                src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
                data-client-key="{{ config('midtrans.client_key') }}"></script>
    @endif
</head>
<body class="bg-bg-cream min-h-screen font-sans text-text-dark flex flex-col">

    <header class="sticky top-0 z-40 bg-dark-brown text-white py-3.5 sm:py-4 px-4 sm:px-5 flex justify-between items-center gap-3 shadow-sm">
        <div class="flex items-center gap-3 min-w-0">
            <img src="{{ asset('assets/img/logo.png') }}" alt="AL-FAZZA BAKERY" class="w-9 h-9 rounded-full object-cover bg-white p-0.5 shrink-0">
            <div class="min-w-0">
                <h2 class="m-0 text-lg md:text-2xl font-bold leading-tight truncate">
                    <i class="fa-solid fa-qrcode text-primary-brown"></i> {{ $transaksi->table_number ?? 'Meja-01' }}
                </h2>
                <p class="m-0 text-[10px] sm:text-xs text-white/80 font-semibold tracking-wider truncate">AL-FAZZA BAKERY • QR SELF-ORDERING</p>
            </div>
        </div>
        @if(!in_array($transaksi->order_status, ['selesai', 'ditolak'], true) && !empty($vapidPublicKey))
            <button type="button" id="btn-header-push-bell" aria-label="Aktifkan notifikasi pesanan" title="Aktifkan Notifikasi Pesanan"
                    class="hidden relative shrink-0 w-9 h-9 rounded-full bg-white/15 hover:bg-white/25 text-[#f3dcc4] border border-primary-brown/40 items-center justify-center cursor-pointer transition active:scale-95">
                <i class="fa-solid fa-bell text-sm alfazza-header-bell-wiggle"></i>
                <span id="header-push-bell-dot" class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-amber-400"></span>
            </button>
        @endif
    </header>

    @php
        $isBayarDiKasir = $transaksi->payment_method === 'Bayar di Kasir';
        $shortCode = $transaksi->short_code;

        $orderStatusMap = [
            'baru' => ['label' => 'Menunggu Konfirmasi Kasir', 'badge' => 'bg-amber-100 text-amber-800', 'icon' => 'fa-hourglass-half'],
            'dikonfirmasi' => ['label' => 'Pesanan Dikonfirmasi', 'badge' => 'bg-sky-100 text-sky-800', 'icon' => 'fa-thumbs-up'],
            'diproses' => ['label' => 'Sedang Diproses', 'badge' => 'bg-blue-100 text-blue-800', 'icon' => 'fa-fire-burner'],
            'siap_disajikan' => ['label' => 'Siap Disajikan', 'badge' => 'bg-indigo-100 text-indigo-800', 'icon' => 'fa-bell-concierge'],
            'selesai' => ['label' => 'Selesai', 'badge' => 'bg-green-100 text-green-800', 'icon' => 'fa-circle-check'],
            'ditolak' => ['label' => 'Pesanan Ditolak', 'badge' => 'bg-red-100 text-red-800', 'icon' => 'fa-circle-xmark'],
        ];
        $orderInfo = $orderStatusMap[$transaksi->order_status] ?? ['label' => ucfirst($transaksi->order_status), 'badge' => 'bg-gray-100 text-gray-800', 'icon' => 'fa-info-circle'];

        $paymentStatusMap = [
            'pending' => ['label' => $isBayarDiKasir ? 'Menunggu Pembayaran' : 'Menunggu Verifikasi', 'badge' => 'bg-orange-100 text-orange-800', 'icon' => 'fa-clock'],
            'success' => ['label' => $isBayarDiKasir ? 'Lunas' : 'Terverifikasi (Lunas)', 'badge' => 'bg-green-100 text-green-800', 'icon' => 'fa-circle-check'],
            'failed' => ['label' => 'Dibatalkan / Gagal', 'badge' => 'bg-red-100 text-red-800', 'icon' => 'fa-circle-xmark'],
        ];
        $paymentInfo = $paymentStatusMap[$transaksi->payment_status] ?? ['label' => ucfirst($transaksi->payment_status), 'badge' => 'bg-gray-100 text-gray-800', 'icon' => 'fa-info-circle'];

        $steps = [
            'baru' => 'Menunggu',
            'dikonfirmasi' => 'Dikonfirmasi',
            'diproses' => 'Diproses',
            'siap_disajikan' => 'Siap Disajikan',
            'selesai' => 'Selesai',
        ];
        $stepKeys = array_keys($steps);
        $currentStepIndex = array_search($transaksi->order_status, $stepKeys, true);
    @endphp

    <main id="qr-status-main" class="flex-1 max-w-2xl w-full mx-auto py-6 sm:py-8 px-4">
        <div class="bg-white rounded-xl shadow-sm border border-border-light p-5 sm:p-6 md:p-8 mb-6">
            @if($transaksi->order_status === 'ditolak')
                <div class="text-center mb-6">
                    <i class="fa-solid fa-circle-xmark text-5xl text-danger mb-3"></i>
                    <h1 class="text-xl sm:text-2xl font-bold m-0 mb-1">Pesanan Ditolak</h1>
                    <p class="text-text-muted text-sm m-0">Mohon maaf, pesanan Anda tidak dapat diproses oleh kasir. Silakan hubungi petugas kami.</p>
                </div>
            @else
                <div class="text-center mb-6">
                    <i class="fa-solid fa-circle-check text-5xl text-success mb-3"></i>
                    <h1 class="text-xl sm:text-2xl font-bold m-0 mb-1">Pesanan Berhasil Dikirim!</h1>
                    <p class="text-text-muted text-sm m-0">Pesanan Anda telah tercatat dan diteruskan ke kasir.</p>
                </div>
            @endif

            <!-- Info Kode Pesanan & Meja -->
            <div class="grid grid-cols-2 gap-3.5 bg-bg-cream p-4 rounded-xl border border-border-cream mb-5">
                <div class="col-span-2 sm:col-span-1">
                    <div class="text-[11px] text-text-light uppercase tracking-wider font-semibold">Kode Pesanan</div>
                    <div class="text-xl sm:text-2xl font-extrabold text-[#4a3728] tracking-wide leading-tight mt-0.5">Kode: {{ $shortCode }}</div>
                    <div class="text-[11px] text-text-light font-mono mt-0.5 break-all">{{ $transaksi->invoice_number }}</div>
                    @if(!$isBayarDiKasir)
                        @php
                            $shortPayBadgeLabel = [
                                'pending' => 'Belum Lunas',
                                'success' => 'Lunas',
                                'failed' => 'Dibatalkan',
                            ][$transaksi->payment_status] ?? $paymentInfo['label'];
                        @endphp
                        <div class="mt-2">
                            <span class="py-0.5 px-2.5 rounded-full text-xs font-bold inline-flex items-center gap-1 whitespace-nowrap {{ $paymentInfo['badge'] }}">
                                <i class="fa-solid {{ $paymentInfo['icon'] }}"></i>
                                <span>{{ $shortPayBadgeLabel }}</span>
                            </span>
                        </div>
                    @endif
                </div>
                <div class="col-span-2 sm:col-span-1 sm:text-right flex sm:block justify-between items-center border-t sm:border-t-0 border-border-cream pt-2.5 sm:pt-0">
                    <div class="text-[11px] text-text-light uppercase tracking-wider font-semibold">Nomor Meja</div>
                    <div class="text-base sm:text-lg font-bold text-[#4a3728]">{{ $transaksi->table_number ?? 'Meja-01' }}</div>
                </div>
                <div>
                    <div class="text-[11px] text-text-light uppercase tracking-wider font-semibold">Pemesan</div>
                    <div class="text-sm font-semibold text-text-dark">{{ $transaksi->customer_name }}</div>
                </div>
                <div class="text-right">
                    <div class="text-[11px] text-text-light uppercase tracking-wider font-semibold">Waktu Pesan</div>
                    <div class="text-sm font-semibold text-text-dark">{{ $transaksi->formatted_date }}</div>
                </div>
                @if(!$isBayarDiKasir && $transaksi->payment_status === 'pending' && $transaksi->order_status !== 'ditolak' && $transaksi->snap_token)
                    <div class="col-span-2 pt-3 border-t border-border-cream">
                        <div class="bg-amber-50 border border-amber-200 text-amber-900 p-3 rounded-lg text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                            <strong class="text-xs sm:text-sm">Menunggu Verifikasi Pembayaran Digital</strong>
                            <button type="button" onclick="openSnapPopup()" class="bg-[#4a3728] text-white border-none py-2 px-4 rounded-lg font-bold text-xs sm:text-sm cursor-pointer hover:bg-[#3a2a1e] transition whitespace-nowrap">
                                <i class="fa-solid fa-qrcode mr-1"></i> Bayar Sekarang
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            @if($isBayarDiKasir)
                <!-- Khusus Bayar di Kasir: ringkas tanpa pengulangan nominal & nomor pesanan -->
                <div class="p-4 rounded-xl border border-border-cream bg-bg-cream/60 mb-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="text-[11px] text-text-light font-semibold uppercase tracking-wider">Metode Pembayaran</div>
                            <div class="text-sm font-bold text-[#4a3728] mt-0.5">
                                <i class="fa-solid fa-cash-register text-primary-brown mr-1"></i> {{ $transaksi->payment_method }}
                            </div>
                        </div>
                        <span class="py-1 px-3 rounded-full text-xs sm:text-sm font-bold inline-flex items-center gap-1.5 {{ $paymentInfo['badge'] }}">
                            <i class="fa-solid {{ $paymentInfo['icon'] }}"></i> {{ $paymentInfo['label'] }}
                        </span>
                    </div>

                    @if($transaksi->payment_status === 'pending' && $transaksi->order_status !== 'ditolak')
                        <div class="mt-3 bg-amber-50 border border-amber-200 text-amber-900 py-2.5 px-3.5 rounded-lg text-sm">
                            <i class="fa-solid fa-circle-info text-amber-600 mr-1"></i> Bayar <strong>Rp {{ number_format($transaksi->total_amount, 0, ',', '.') }}</strong> di kasir dengan menyebutkan kode <strong class="tracking-wide">{{ $shortCode }}</strong>.
                        </div>
                    @endif
                </div>

                <!-- Garis Tahapan Proses Pesanan (Dikonfirmasi → Diproses → Siap Disajikan → Selesai) -->
                @php
                    $kasirSteps = [
                        'dikonfirmasi' => 'Dikonfirmasi',
                        'diproses' => 'Diproses',
                        'siap_disajikan' => 'Siap Disajikan',
                        'selesai' => 'Selesai',
                    ];
                    $kasirStepKeys = array_keys($kasirSteps);
                    $kasirStepIdx = array_search($transaksi->order_status, $kasirStepKeys, true);
                    $kasirProgressPct = $kasirStepIdx === false ? 0 : (($kasirStepIdx / (count($kasirStepKeys) - 1)) * 100);
                @endphp
                @if($transaksi->order_status !== 'ditolak')
                    <div class="mb-6 select-none">
                        <div class="flex items-center justify-between gap-2 mb-4">
                            <span class="text-xs font-bold uppercase tracking-wider text-text-medium">
                                Status Proses Pesanan
                            </span>
                            @if($kasirStepIdx === false)
                                <span class="text-xs font-semibold text-text-light">Menunggu</span>
                            @endif
                        </div>

                        @php
                            $isUnpaidLock = $transaksi->payment_status === 'pending';
                        @endphp
                        <div class="relative pt-1 pb-1">
                            <div class="relative transition-all duration-300 {{ $isUnpaidLock ? 'blur-[3px] opacity-45 pointer-events-none' : '' }}">
                                <!-- Garis penghubung tahapan -->
                                <div class="absolute top-3.5 left-[12.5%] right-[12.5%] h-0.5 bg-border-medium">
                                    <div class="h-full transition-all duration-500 {{ $transaksi->order_status === 'selesai' ? 'bg-success' : 'bg-[#4a3728]' }}" style="width: {{ $kasirProgressPct }}%;"></div>
                                </div>

                                <div class="relative grid grid-cols-4 gap-1 text-center">
                                    @foreach($kasirSteps as $sKey => $sLabel)
                                        @php
                                            $sIdx = array_search($sKey, $kasirStepKeys, true);
                                            $isCompleted = ($kasirStepIdx !== false && $sIdx < $kasirStepIdx)
                                                || ($sKey === 'dikonfirmasi' && $transaksi->payment_status === 'success');
                                            $isCurrent = $kasirStepIdx !== false && $sIdx === $kasirStepIdx && !($sKey === 'dikonfirmasi' && $transaksi->payment_status === 'success' && $kasirStepIdx > 0);
                                            $showCheck = $isCompleted || ($isCurrent && $sKey === 'selesai');
                                            $activeColorBg = $sKey === 'selesai' && $isCurrent
                                                ? 'bg-success ring-4 ring-success/20 text-white'
                                                : ($isCurrent
                                                    ? 'bg-[#4a3728] ring-4 ring-[#4a3728]/20 text-white'
                                                    : ($isCompleted
                                                        ? 'bg-[#4a3728] text-white'
                                                        : 'bg-white border-2 border-border-medium text-text-light'));
                                            $labelColor = $sKey === 'selesai' && $isCurrent
                                                ? 'text-success font-extrabold'
                                                : ($isCurrent
                                                    ? 'text-[#4a3728] font-extrabold'
                                                    : ($isCompleted
                                                        ? 'text-[#4a3728] font-semibold'
                                                        : 'text-text-light font-medium'));
                                        @endphp
                                        <div class="flex flex-col items-center">
                                            <span class="w-6 h-6 rounded-full inline-flex items-center justify-center text-[10px] transition-all {{ $activeColorBg }} {{ ($isCurrent && in_array($sKey, ['diproses', 'siap_disajikan'], true)) ? 'alfazza-step-wiggle' : '' }}">
                                                @if($showCheck)
                                                    <i class="fa-solid fa-check"></i>
                                                @elseif($isCurrent)
                                                    <span class="w-2 h-2 rounded-full bg-white"></span>
                                                @else
                                                    <span class="w-1.5 h-1.5 rounded-full bg-border-medium"></span>
                                                @endif
                                            </span>
                                            <span class="mt-2 text-[11px] sm:text-xs leading-tight {{ $labelColor }}">{{ $sLabel }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            @if($isUnpaidLock)
                                <div class="absolute inset-0 flex items-center justify-center z-10">
                                    <span class="bg-white/95 border border-amber-300 text-amber-900 shadow-sm py-1.5 px-4 rounded-full text-xs font-bold inline-flex items-center gap-1.5 whitespace-nowrap">
                                        <i class="fa-solid fa-clock text-amber-600 text-[11px]"></i> Menunggu Pembayaran
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            @else
                <!-- Garis Tahapan Progres Pesanan Digital (4 tahap agar rapi di mobile tanpa tumpang tindih) -->
                @if($transaksi->order_status !== 'ditolak')
                    @php
                        $digitalSteps = [
                            'dikonfirmasi' => 'Dikonfirmasi',
                            'diproses' => 'Diproses',
                            'siap_disajikan' => 'Siap Disajikan',
                            'selesai' => 'Selesai',
                        ];
                        $digitalStepKeys = array_keys($digitalSteps);
                        $digitalStepIdx = array_search($transaksi->order_status, $digitalStepKeys, true);
                        $digitalProgressPct = $digitalStepIdx === false ? 0 : (($digitalStepIdx / (count($digitalStepKeys) - 1)) * 100);
                    @endphp
                    @php
                        $isDigitalUnpaidLock = $transaksi->payment_status === 'pending';
                        $isDigitalWaitingConfirm = $transaksi->payment_status === 'success' && $transaksi->order_status === 'baru';
                        $isDigitalOverlay = $isDigitalUnpaidLock || $isDigitalWaitingConfirm;
                    @endphp
                    <div class="p-4 rounded-xl border border-border-light bg-bg-light mb-6 select-none">
                        <div class="text-xs font-bold uppercase tracking-wider text-text-medium mb-3 flex items-center justify-between">
                            <span>Status Pesanan</span>
                            @if($isDigitalUnpaidLock)
                                <i aria-hidden="true" class="fa-solid fa-lock text-[11px] text-text-light"></i>
                            @endif
                        </div>
                        <div class="relative pt-1 pb-1">
                            <div class="relative transition-all duration-300 {{ $isDigitalOverlay ? 'blur-[3px] opacity-45 pointer-events-none' : '' }}">
                                <div class="absolute top-3.5 left-[12.5%] right-[12.5%] h-0.5 bg-border-medium">
                                    <div class="h-full transition-all duration-500 {{ $transaksi->order_status === 'selesai' ? 'bg-success' : 'bg-[#4a3728]' }}" style="width: {{ $digitalProgressPct }}%;"></div>
                                </div>
                                <div class="relative grid grid-cols-4 gap-1 text-center">
                                    @foreach($digitalSteps as $key => $stepLabel)
                                        @php
                                            $idx = array_search($key, $digitalStepKeys, true);
                                            $dCompleted = $digitalStepIdx !== false && $idx < $digitalStepIdx;
                                            $dCurrent = $digitalStepIdx !== false && $idx === $digitalStepIdx;
                                            $dCircle = $key === 'selesai' && $dCurrent ? 'bg-success ring-4 ring-success/20 text-white' : ($dCurrent ? 'bg-[#4a3728] ring-4 ring-[#4a3728]/20 text-white' : ($dCompleted ? 'bg-[#4a3728] text-white' : 'bg-white border-2 border-border-medium text-text-light'));
                                            $dText = $key === 'selesai' && $dCurrent ? 'text-success font-extrabold' : ($dCurrent ? 'text-[#4a3728] font-extrabold' : ($dCompleted ? 'text-[#4a3728] font-semibold' : 'text-text-light font-medium'));
                                        @endphp
                                        <div class="flex flex-col items-center">
                                            <span class="w-6 h-6 rounded-full inline-flex items-center justify-center text-[10px] transition-all {{ $dCircle }} {{ ($dCurrent && in_array($key, ['diproses', 'siap_disajikan'], true)) ? 'alfazza-step-wiggle' : '' }}">
                                                @if($dCompleted || ($dCurrent && $key === 'selesai'))
                                                    <i class="fa-solid fa-check"></i>
                                                @elseif($dCurrent)
                                                    <span class="w-2 h-2 rounded-full bg-white"></span>
                                                @else
                                                    <span class="w-1.5 h-1.5 rounded-full bg-border-medium"></span>
                                                @endif
                                            </span>
                                            <span class="mt-2 text-[11px] sm:text-xs leading-tight {{ $dText }}">{{ $stepLabel }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            @if($isDigitalUnpaidLock)
                                <div class="absolute inset-0 flex items-center justify-center z-10">
                                    <span class="bg-white/95 border border-amber-300 text-amber-900 shadow-sm py-1.5 px-4 rounded-full text-xs font-bold inline-flex items-center gap-1.5 whitespace-nowrap">
                                        <i class="fa-solid fa-clock text-amber-600 text-[11px]"></i> Menunggu Pembayaran
                                    </span>
                                </div>
                            @elseif($isDigitalWaitingConfirm)
                                <div class="absolute inset-0 flex items-center justify-center z-10">
                                    <span class="bg-[#4a3728] border border-[#4a3728] text-white shadow-md py-1.5 px-4 rounded-full text-xs font-bold inline-flex items-center gap-2 whitespace-nowrap">
                                        <i class="fa-solid fa-circle-notch fa-spin text-[#f3dcc4] text-[11px]"></i> Menunggu Konfirmasi
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            @endif

            <!-- Rincian Produk -->
            <h3 class="text-base font-bold border-b border-border-light pb-2 mb-3">Rincian Pesanan</h3>
            <div class="space-y-3 mb-4">
                @foreach($transaksi->details as $detail)
                    <div class="flex justify-between items-center text-sm border-b border-dashed border-border-light pb-2.5">
                        <div>
                            <div class="font-semibold text-text-dark">{{ $detail->product->nama ?? 'Produk' }}</div>
                            <div class="text-text-light text-xs">{{ $detail->qty }} x Rp {{ number_format($detail->price, 0, ',', '.') }}</div>
                        </div>
                        <div class="font-bold">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</div>
                    </div>
                @endforeach
            </div>

            @if($transaksi->notes && $transaksi->notes !== '-')
                <div class="text-xs text-text-medium bg-gray-50 p-3 rounded-lg mb-4">
                    <strong>Catatan:</strong> {{ $transaksi->notes }}
                </div>
            @endif

            @if($transaksi->payment_status === 'success')
                <div class="flex justify-between items-center gap-2 pt-3 border-t-2 border-border-light">
                    <span class="text-base sm:text-lg font-bold text-text-dark">Total Bayar</span>
                    <span class="text-lg font-extrabold text-success whitespace-nowrap">Rp {{ number_format($transaksi->total_amount, 0, ',', '.') }}</span>
                </div>
            @else
                <div class="flex justify-between items-center text-lg font-bold pt-2 border-t-2 border-border-light">
                    <span>Total Tagihan</span>
                    <span class="{{ $transaksi->order_status === 'ditolak' ? 'text-text-light' : 'text-danger' }}">Rp {{ number_format($transaksi->total_amount, 0, ',', '.') }}</span>
                </div>
            @endif
        </div>

        @if(!in_array($transaksi->order_status, ['selesai', 'ditolak'], true) && !empty($vapidPublicKey))
            <!-- Popup Opt-In Web Push: turun halus dari atas, ukuran ringkas, hilang setelah pelanggan memilih -->
            <div id="qr-push-modal" class="hidden alfazza-live-notif fixed top-4 left-1/2 z-[2500] w-[92%] max-w-sm">
                <div class="bg-white rounded-2xl shadow-2xl border-2 border-[#4a3728]/25 overflow-hidden">
                    <div class="p-3.5 flex items-start gap-3">
                        <div id="qr-push-modal-bell" class="w-9 h-9 rounded-full bg-[#4a3728] text-[#f3dcc4] shrink-0 flex items-center justify-center shadow-xs mt-0.5">
                            <i class="fa-solid fa-bell text-sm alfazza-header-bell-wiggle"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="font-extrabold text-sm text-[#4a3728] leading-snug">Notifikasi Status Pesanan</div>
                            <p id="qr-push-info" class="text-xs text-text-medium m-0 mt-0.5 leading-relaxed">
                                Dapatkan kabar langsung saat pesanan diproses atau siap disajikan.
                            </p>
                            <div class="mt-3 flex items-center gap-2">
                                <button type="button" id="btn-enable-push"
                                        class="flex-1 py-1.5 px-3 rounded-lg font-bold text-xs bg-[#4a3728] text-white border-none cursor-pointer hover:bg-[#3a2a1e] transition whitespace-nowrap">
                                    <i class="fa-solid fa-bell mr-1"></i> Aktifkan Notifikasi
                                </button>
                                <button type="button" id="btn-dismiss-push"
                                        class="py-1.5 px-3 rounded-lg font-semibold text-xs bg-transparent text-text-medium border border-border-medium cursor-pointer hover:bg-bg-light transition whitespace-nowrap">
                                    Nanti Saja
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="flex flex-col sm:flex-row gap-3 justify-center">
            @if(!in_array($transaksi->order_status, ['selesai', 'ditolak'], true))
                <a href="{{ route('order.status', ['invoice' => $transaksi->invoice_number, 'token' => $transaksi->token]) }}" class="text-center py-3 px-6 rounded-lg font-bold bg-[#4a3728] border-2 border-[#4a3728] text-white no-underline hover:bg-[#3a2a1e] hover:border-[#3a2a1e] transition">
                    <i class="fa-solid fa-rotate mr-1"></i> Perbarui Status
                </a>
                <a href="{{ route('order.table', ['meja' => $tableSlug ?? 'meja-01']) }}" class="text-center py-3 px-6 rounded-lg font-bold bg-transparent border-2 border-[#4a3728] text-[#4a3728] no-underline hover:bg-[#4a3728]/10 transition">
                    <i class="fa-solid fa-plus mr-1"></i> Pesan Lagi
                </a>
            @else
                <a href="{{ route('order.table', ['meja' => $tableSlug ?? 'meja-01']) }}" class="text-center py-3 px-6 rounded-lg font-bold bg-[#4a3728] border-2 border-[#4a3728] text-white no-underline hover:bg-[#3a2a1e] hover:border-[#3a2a1e] transition">
                    <i class="fa-solid fa-plus mr-1"></i> Pesan Lagi
                </a>
            @endif
        </div>
    </main>

    @if($transaksi->snap_token && $transaksi->payment_status === 'pending' && $transaksi->order_status !== 'ditolak')
        <script>
            function openSnapPopup() {
                if (typeof window.snap === 'undefined') {
                    alert('Layanan pembayaran Midtrans belum termuat. Silakan muat ulang halaman.');
                    return;
                }
                window.snap.pay(@json($transaksi->snap_token), {
                    onSuccess: function () { window.location.reload(); },
                    onPending: function () { window.location.reload(); },
                    onError: function () { window.location.reload(); }
                });
            }
        </script>
    @endif

    @if(!in_array($transaksi->order_status, ['selesai', 'ditolak'], true) || $transaksi->payment_status === 'pending')
        <script>
            (function () {
                let lastOrderStatus = @json($transaksi->order_status);
                let lastPaymentStatus = @json($transaksi->payment_status);
                const checkUrl = @json(route('order.status.check', ['invoice' => $transaksi->invoice_number, 'token' => $transaksi->token]));
                const tableLabel = @json($transaksi->table_number ?? 'Meja-01');

                const notifThemes = {
                    dikonfirmasi: {
                        title: 'Pesanan Dikonfirmasi!',
                        subtitle: `Pesanan ${tableLabel} telah diterima kasir dan masuk antrean dapur.`,
                        icon: 'fa-thumbs-up',
                        iconAnim: '',
                        accentBg: 'bg-primary-brown',
                        ringBg: 'bg-primary-brown/40',
                        barBg: 'bg-primary-brown',
                        borderCol: 'border-primary-brown',
                        badgeText: 'DIKONFIRMASI'
                    },
                    diproses: {
                        title: 'Pesanan Sedang Diproses!',
                        subtitle: 'Tim Al-Fazza sedang menyiapkan pesanan Anda dengan hangat.',
                        icon: 'fa-fire-burner',
                        iconAnim: 'animate-pulse',
                        accentBg: 'bg-warning',
                        ringBg: 'bg-warning/40',
                        barBg: 'bg-warning',
                        borderCol: 'border-warning',
                        badgeText: 'SEDANG DIPROSES'
                    },
                    siap_disajikan: {
                        title: 'Pesanan Siap Disajikan!',
                        subtitle: `Pesanan Anda sudah siap dan segera diantar ke ${tableLabel}.`,
                        icon: 'fa-bell-concierge',
                        iconAnim: 'alfazza-bell-anim',
                        accentBg: 'bg-dark-brown',
                        ringBg: 'bg-primary-brown/50',
                        barBg: 'bg-dark-brown',
                        borderCol: 'border-dark-brown',
                        badgeText: 'SIAP DISAJIKAN'
                    },
                    selesai: {
                        title: 'Pesanan Selesai!',
                        subtitle: 'Selamat menikmati hidangan hangat dari Al-Fazza Bakery.',
                        icon: 'fa-circle-check',
                        iconAnim: 'animate-bounce',
                        accentBg: 'bg-success',
                        ringBg: 'bg-success/40',
                        barBg: 'bg-success',
                        borderCol: 'border-success',
                        badgeText: 'SELESAI'
                    },
                    ditolak: {
                        title: 'Pesanan Ditolak',
                        subtitle: 'Mohon maaf, pesanan Anda tidak dapat diproses oleh kasir.',
                        icon: 'fa-circle-xmark',
                        iconAnim: '',
                        accentBg: 'bg-danger',
                        ringBg: 'bg-danger/40',
                        barBg: 'bg-danger',
                        borderCol: 'border-danger',
                        badgeText: 'DITOLAK'
                    },
                    payment_success: {
                        title: 'Pembayaran Berhasil!',
                        subtitle: 'Terima kasih, pembayaran Anda telah tercatat Lunas.',
                        icon: 'fa-money-check-dollar',
                        iconAnim: 'animate-bounce',
                        accentBg: 'bg-success',
                        ringBg: 'bg-success/40',
                        barBg: 'bg-success',
                        borderCol: 'border-success',
                        badgeText: 'LUNAS'
                    }
                };

                let sharedAudioCtx = null;
                let audioUnlocked = false;
                let pendingChimeReplay = false;
                let cachedChimeWavUrl = null;

                // Bangun audio WAV sekali saja di memori sebagai cadangan langsung jika AudioContext masih suspended
                function getChimeWavUrl() {
                    if (cachedChimeWavUrl) return cachedChimeWavUrl;
                    try {
                        const sampleRate = 22050;
                        const duration = 1.15;
                        const numSamples = Math.floor(sampleRate * duration);
                        const buffer = new ArrayBuffer(44 + numSamples * 2);
                        const view = new DataView(buffer);
                        const writeStr = (off, s) => { for (let i = 0; i < s.length; i++) view.setUint8(off + i, s.charCodeAt(i)); };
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

                        const notes = [
                            { freq: 1046.50, start: 0.00, dur: 0.24 },
                            { freq: 1318.51, start: 0.12, dur: 0.24 },
                            { freq: 1567.98, start: 0.24, dur: 0.30 },
                            { freq: 2093.00, start: 0.36, dur: 0.42 },
                            { freq: 1567.98, start: 0.62, dur: 0.24 },
                            { freq: 2093.00, start: 0.74, dur: 0.40 }
                        ];

                        for (let i = 0; i < numSamples; i++) {
                            const t = i / sampleRate;
                            let sample = 0;
                            for (const n of notes) {
                                if (t >= n.start && t <= n.start + n.dur) {
                                    const dt = t - n.start;
                                    const env = Math.min(1, dt / 0.01) * Math.exp(-dt * 4.5);
                                    sample += Math.sin(2 * Math.PI * n.freq * dt) * env * 0.55;
                                }
                            }
                            const clamped = Math.max(-1, Math.min(1, sample));
                            view.setInt16(44 + i * 2, clamped * 32767, true);
                        }
                        cachedChimeWavUrl = URL.createObjectURL(new Blob([buffer], { type: 'audio/wav' }));
                    } catch (_) {}
                    return cachedChimeWavUrl;
                }

                function unlockAlertAudio() {
                    try {
                        const AudioCtx = window.AudioContext || window.webkitAudioContext;
                        if (!AudioCtx) return;
                        if (!sharedAudioCtx) sharedAudioCtx = new AudioCtx();
                        const ctx = sharedAudioCtx;
                        const finishUnlock = () => {
                            try {
                                const buf = ctx.createBuffer(1, 1, 22050);
                                const src = ctx.createBufferSource();
                                src.buffer = buf;
                                src.connect(ctx.destination);
                                src.start(0);
                            } catch (_) {}
                            if (ctx.state === 'running') {
                                audioUnlocked = true;
                                ['pointerdown', 'touchend', 'click', 'keydown'].forEach((ev) => {
                                    document.removeEventListener(ev, unlockAlertAudio);
                                });
                                if (pendingChimeReplay) {
                                    pendingChimeReplay = false;
                                    playGentleChime();
                                }
                            }
                        };
                        if (ctx.state === 'suspended') {
                            ctx.resume().then(finishUnlock).catch(() => {});
                        } else {
                            finishUnlock();
                        }
                    } catch (e) {}
                }

                // Coba langsung aktifkan audio saat halaman dibuka (sering berhasil pada navigasi same-origin)
                unlockAlertAudio();
                ['pointerdown', 'touchend', 'click', 'keydown'].forEach((ev) => {
                    document.addEventListener(ev, unlockAlertAudio, { passive: true });
                });

                async function playGentleChime() {
                    try {
                        const AudioCtx = window.AudioContext || window.webkitAudioContext;
                        if (AudioCtx) {
                            if (!sharedAudioCtx) sharedAudioCtx = new AudioCtx();
                            const ctx = sharedAudioCtx;
                            if (ctx.state === 'suspended') {
                                try { await ctx.resume(); } catch (_) {}
                            }
                            if (ctx.state === 'running') {
                                const now = ctx.currentTime + 0.02;

                                // Limiter / maximizer agar suara terdengar lantang & jernih di speaker HP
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

                                // 2 rangkaian nada cerah di rentang frekuensi optimal speaker HP (1kHz–2.6kHz)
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
                                return;
                            }
                        }

                        // Fallback langsung via HTML5 Audio WAV agar tetap berbunyi otomatis tanpa menunggu klik jika diizinkan browser
                        const wavUrl = getChimeWavUrl();
                        if (wavUrl) {
                            const audioEl = new Audio(wavUrl);
                            audioEl.volume = 1.0;
                            try {
                                await audioEl.play();
                                return;
                            } catch (_) {}
                        }

                        pendingChimeReplay = true;
                    } catch (e) {}
                }

                function showLiveNotification(themeKey, fallbackMsg) {
                    const theme = notifThemes[themeKey] || {
                        title: 'Pembaruan Pesanan',
                        subtitle: fallbackMsg || 'Status pesanan Anda telah diperbarui.',
                        icon: 'fa-bell',
                        iconAnim: 'alfazza-bell-anim',
                        accentBg: 'bg-primary-brown',
                        ringBg: 'bg-primary-brown/40',
                        barBg: 'bg-primary-brown',
                        borderCol: 'border-primary-brown',
                        badgeText: 'UPDATE'
                    };

                    const old = document.getElementById('alfazza-live-toast');
                    if (old) old.remove();

                    const wrapper = document.createElement('div');
                    wrapper.id = 'alfazza-live-toast';
                    wrapper.className = `alfazza-live-notif fixed top-4 left-1/2 z-[9999] w-[calc(100%-2rem)] max-w-md bg-white rounded-2xl shadow-[0_18px_40px_rgba(74,59,50,0.25)] border-2 ${theme.borderCol} overflow-hidden cursor-pointer`;
                    wrapper.innerHTML = `
                        <div class="p-4 flex items-center gap-4 bg-gradient-to-r from-bg-cream via-white to-white">
                            <div class="relative shrink-0 w-13 h-13 flex items-center justify-center">
                                <span class="alfazza-pulse-ring absolute inset-0 rounded-full ${theme.ringBg}"></span>
                                <div class="relative w-12 h-12 rounded-full ${theme.accentBg} text-white flex items-center justify-center shadow-md">
                                    <i class="fa-solid ${theme.icon} text-xl ${theme.iconAnim}"></i>
                                </div>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 mb-0.5">
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold tracking-wider uppercase px-2 py-0.5 rounded-full ${theme.accentBg} text-white">
                                        <span class="w-1.5 h-1.5 rounded-full bg-white animate-ping"></span>
                                        ${theme.badgeText}
                                    </span>
                                    <span class="text-[11px] text-text-light font-semibold">AL-FAZZA LIVE</span>
                                </div>
                                <div class="font-bold text-base text-dark-brown leading-snug">${theme.title}</div>
                                <div class="text-xs text-text-medium mt-0.5 leading-relaxed">${theme.subtitle}</div>
                            </div>
                        </div>
                        <div class="h-1.5 w-full bg-bg-cream">
                            <div class="alfazza-progress-bar h-full ${theme.barBg}"></div>
                        </div>
                    `;

                    wrapper.addEventListener('click', () => wrapper.remove());
                    document.body.appendChild(wrapper);

                    if (navigator.vibrate) navigator.vibrate([180, 70, 180, 70, 220]);
                    playGentleChime();

                    setTimeout(() => {
                        if (wrapper.parentNode) wrapper.remove();
                    }, 7500);
                }

                async function refreshStatusDomInPlace() {
                    try {
                        const pageRes = await fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                        if (!pageRes.ok) {
                            window.location.reload();
                            return;
                        }
                        const html = await pageRes.text();
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const nextMain = doc.getElementById('qr-status-main');
                        const currMain = document.getElementById('qr-status-main');
                        if (nextMain && currMain) {
                            currMain.innerHTML = nextMain.innerHTML;
                            if (typeof window.syncAlFazzaPushUi === 'function') {
                                window.syncAlFazzaPushUi();
                            }
                        } else {
                            window.location.reload();
                        }
                    } catch (_) {
                        window.location.reload();
                    }
                }

                async function checkOrderStatusNow() {
                    try {
                        const res = await fetch(checkUrl, { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) return;
                        const data = await res.json();

                        const orderChanged = data.order_status && data.order_status !== lastOrderStatus;
                        const paymentChanged = data.payment_status && data.payment_status !== lastPaymentStatus;

                        if (orderChanged || paymentChanged) {
                            lastOrderStatus = data.order_status;
                            lastPaymentStatus = data.payment_status;

                            const themeKey = orderChanged
                                ? data.order_status
                                : (data.payment_status === 'success' ? 'payment_success' : 'ditolak');

                            await refreshStatusDomInPlace();
                            showLiveNotification(themeKey, data.message);

                            if (lastOrderStatus === 'selesai' || lastOrderStatus === 'ditolak') {
                                const headerBell = document.getElementById('btn-header-push-bell');
                                if (headerBell) headerBell.remove();
                                const pushModal = document.getElementById('qr-push-modal');
                                if (pushModal) pushModal.remove();
                            }

                            const isTerminal = (lastOrderStatus === 'selesai' || lastOrderStatus === 'ditolak') && lastPaymentStatus !== 'pending';
                            if (isTerminal) {
                                clearInterval(pollTimer);
                            }
                        }
                    } catch (e) {
                        // Abaikan sementara jika koneksi terputus
                    }
                }

                const pollTimer = setInterval(checkOrderStatusNow, 2000);
                document.addEventListener('visibilitychange', function () {
                    if (document.visibilityState === 'visible') {
                        checkOrderStatusNow();
                    }
                });
            })();
        </script>
    @endif

    @if(!empty($vapidPublicKey))
        <script>
            (function () {
                const vapidPublicKey = @json($vapidPublicKey);
                const subscribeUrl = @json(route('order.status.push.subscribe', ['invoice' => $transaksi->invoice_number, 'token' => $transaksi->token]));
                const orderPushKey = 'alfazza_push_sub_' + @json($transaksi->invoice_number);
                const orderDismissKey = 'alfazza_push_dismissed_' + @json($transaksi->invoice_number);
                const orderBellOpenedKey = 'alfazza_push_bell_opened_' + @json($transaksi->invoice_number);
                const orderDotHiddenKey = 'alfazza_push_dot_hidden_' + @json($transaksi->invoice_number);

                function urlBase64ToUint8Array(base64String) {
                    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
                    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
                    const rawData = window.atob(base64);
                    const outputArray = new Uint8Array(rawData.length);
                    for (let i = 0; i < rawData.length; ++i) {
                        outputArray[i] = rawData.charCodeAt(i);
                    }
                    return outputArray;
                }

                function isPushSupported() {
                    return Boolean(
                        vapidPublicKey &&
                        window.isSecureContext &&
                        'serviceWorker' in navigator &&
                        'PushManager' in window &&
                        'Notification' in window
                    );
                }

                function showHeaderBell() {
                    const headerBell = document.getElementById('btn-header-push-bell');
                    if (!headerBell) return;
                    headerBell.classList.remove('hidden');
                    headerBell.classList.add('inline-flex');
                    const dot = document.getElementById('header-push-bell-dot');
                    if (dot) {
                        dot.classList.toggle('hidden', localStorage.getItem(orderDotHiddenKey) === '1');
                    }
                }

                function hideHeaderBell() {
                    const headerBell = document.getElementById('btn-header-push-bell');
                    if (!headerBell) return;
                    headerBell.classList.add('hidden');
                    headerBell.classList.remove('inline-flex');
                }

                function openPushModal() {
                    const modal = document.getElementById('qr-push-modal');
                    if (!modal) return;
                    hideHeaderBell();
                    modal.classList.remove('hidden');
                }

                function closePushModal() {
                    const modal = document.getElementById('qr-push-modal');
                    if (!modal) return;
                    modal.classList.add('hidden');
                }

                function animateBellToHeader() {
                    const modalBell = document.getElementById('qr-push-modal-bell');
                    const headerBell = document.getElementById('btn-header-push-bell');

                    if (!modalBell || !headerBell || typeof modalBell.animate !== 'function') {
                        closePushModal();
                        showHeaderBell();
                        return;
                    }

                    const startRect = modalBell.getBoundingClientRect();
                    showHeaderBell();
                    headerBell.style.opacity = '0';
                    const endRect = headerBell.getBoundingClientRect();

                    const flyer = document.createElement('div');
                    flyer.className = 'fixed z-[2600] w-9 h-9 rounded-full bg-[#4a3728] text-[#f3dcc4] flex items-center justify-center shadow-lg border border-primary-brown/50 pointer-events-none';
                    flyer.innerHTML = '<i class="fa-solid fa-bell text-sm"></i>';
                    flyer.style.left = startRect.left + 'px';
                    flyer.style.top = startRect.top + 'px';
                    document.body.appendChild(flyer);

                    closePushModal();

                    const dx = endRect.left - startRect.left;
                    const dy = endRect.top - startRect.top;

                    const anim = flyer.animate([
                        { transform: 'translate3d(0, 0, 0) scale(1)', opacity: 1 },
                        { transform: `translate3d(${dx * 0.5}px, ${dy * 0.5 - 16}px, 0) scale(1.12)`, opacity: 1, offset: 0.5 },
                        { transform: `translate3d(${dx}px, ${dy}px, 0) scale(1)`, opacity: 1 }
                    ], {
                        duration: 460,
                        easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                        fill: 'forwards'
                    });

                    anim.onfinish = () => {
                        flyer.remove();
                        headerBell.style.opacity = '';
                        headerBell.animate([
                            { transform: 'scale(1)' },
                            { transform: 'scale(1.22)' },
                            { transform: 'scale(1)' }
                        ], { duration: 260, easing: 'ease-out' });
                    };
                }

                async function syncPushUi() {
                    const modal = document.getElementById('qr-push-modal');
                    if (!modal) {
                        hideHeaderBell();
                        return;
                    }

                    if (!isPushSupported() || Notification.permission === 'denied') {
                        closePushModal();
                        hideHeaderBell();
                        return;
                    }

                    if (localStorage.getItem(orderPushKey) === '1') {
                        closePushModal();
                        hideHeaderBell();
                        return;
                    }

                    if (localStorage.getItem(orderDismissKey) === '1') {
                        closePushModal();
                        showHeaderBell();
                        return;
                    }

                    openPushModal();
                }

                window.syncAlFazzaPushUi = syncPushUi;

                document.addEventListener('click', async function (e) {
                    if (e.target.closest('#btn-header-push-bell')) {
                        localStorage.setItem(orderBellOpenedKey, '1');
                        localStorage.removeItem(orderDismissKey);
                        openPushModal();
                        return;
                    }

                    if (e.target.closest('#btn-dismiss-push')) {
                        if (localStorage.getItem(orderBellOpenedKey) === '1') {
                            localStorage.setItem(orderDotHiddenKey, '1');
                        }
                        localStorage.setItem(orderDismissKey, '1');
                        animateBellToHeader();
                        return;
                    }

                    const btn = e.target.closest('#btn-enable-push');
                    if (!btn || btn.disabled) return;

                    if (!isPushSupported()) {
                        closePushModal();
                        return;
                    }

                    btn.disabled = true;
                    btn.classList.add('opacity-75', 'cursor-wait');
                    btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin mr-1.5"></i> Mengaktifkan...';

                    try {
                        // Izin hanya diminta saat tombol "Aktifkan Notifikasi" diklik
                        const permission = await Notification.requestPermission();
                        if (permission !== 'granted') {
                            localStorage.setItem(orderDismissKey, '1');
                            closePushModal();
                            return;
                        }

                        const registration = await navigator.serviceWorker.register('/sw-order-push.js', { scope: '/' });
                        await navigator.serviceWorker.ready;

                        let subscription = await registration.pushManager.getSubscription();
                        if (!subscription) {
                            subscription = await registration.pushManager.subscribe({
                                userVisibleOnly: true,
                                applicationServerKey: urlBase64ToUint8Array(vapidPublicKey)
                            });
                        }

                        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                        const res = await fetch(subscribeUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfMeta ? csrfMeta.getAttribute('content') : ''
                            },
                            body: JSON.stringify(subscription.toJSON())
                        });

                        if (!res.ok) {
                            throw new Error('Gagal menyimpan langganan notifikasi.');
                        }

                        localStorage.setItem(orderPushKey, '1');
                        closePushModal();
                    } catch (err) {
                        console.warn('Aktivasi Web Push gagal:', err);
                        localStorage.setItem(orderDismissKey, '1');
                        closePushModal();
                    }
                });

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', syncPushUi);
                } else {
                    syncPushUi();
                }
            })();
        </script>
    @endif
    <script>
        (function () {
            const storageKey = 'alfazza_active_order_' + @json($tableSlug ?? 'meja-01');
            const isTerminal = @json(($transaksi->order_status === 'ditolak') || ($transaksi->order_status === 'selesai' && $transaksi->payment_status === 'success'));
            try {
                if (isTerminal) {
                    localStorage.removeItem(storageKey);
                } else {
                    localStorage.setItem(storageKey, JSON.stringify({
                        invoice: @json($transaksi->invoice_number),
                        short_code: @json($transaksi->short_code),
                        customer_name: @json($transaksi->customer_name),
                        status_url: @json(route('order.status', ['invoice' => $transaksi->invoice_number, 'token' => $transaksi->token])),
                        check_url: @json(route('order.status.check', ['invoice' => $transaksi->invoice_number, 'token' => $transaksi->token]))
                    }));
                }
            } catch (_) {}
        })();
    </script>
</body>
</html>
