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
    </style>
    @if($transaksi->snap_token && $transaksi->payment_status === 'pending' && $transaksi->order_status !== 'ditolak')
        <script type="text/javascript"
                src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
                data-client-key="{{ config('midtrans.client_key') }}"></script>
    @endif
</head>
<body class="bg-bg-cream min-h-screen font-sans text-text-dark flex flex-col">

    <header class="bg-dark-brown text-white py-3.5 sm:py-4 px-4 sm:px-5 flex justify-between items-center gap-3 shadow-sm">
        <div class="flex items-center gap-3 min-w-0">
            <img src="{{ asset('assets/img/logo.png') }}" alt="AL-FAZZA BAKERY" class="w-9 h-9 rounded-full object-cover bg-white p-0.5 shrink-0">
            <div class="min-w-0">
                <h2 class="m-0 text-lg md:text-2xl font-bold leading-tight truncate">
                    <i class="fa-solid fa-qrcode text-primary-brown"></i> {{ $transaksi->table_number ?? 'Meja-01' }}
                </h2>
                <p class="m-0 text-[10px] sm:text-xs text-white/80 font-semibold tracking-wider truncate">AL-FAZZA BAKERY • QR SELF-ORDERING</p>
            </div>
        </div>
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
            </div>

            @if(!in_array($transaksi->order_status, ['selesai', 'ditolak'], true) && !empty($vapidPublicKey))
                <!-- Web Push Opt-In (izin hanya diminta saat tombol diklik) -->
                <div id="qr-push-box" class="p-3.5 rounded-xl border border-border-cream bg-bg-cream/60 mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="text-xs text-text-medium leading-relaxed" id="qr-push-info">
                        <strong class="text-[#4a3728] block mb-0.5"><i class="fa-regular fa-bell mr-1"></i> Notifikasi Status Pesanan</strong>
                        <span>Terima kabar langsung di layar HP saat pesanan diproses atau siap disajikan.</span>
                    </div>
                    <button type="button" id="btn-enable-push"
                            class="shrink-0 py-2 px-4 rounded-lg font-bold text-xs bg-[#4a3728] text-white border-none cursor-pointer hover:bg-[#3a2a1e] transition whitespace-nowrap">
                        <i class="fa-solid fa-bell mr-1"></i> Aktifkan Notifikasi
                    </button>
                </div>
            @endif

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

                        <div class="relative pt-1 pb-1">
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
                                        <span class="w-6 h-6 rounded-full inline-flex items-center justify-center text-[10px] transition-all {{ $activeColorBg }}">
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
                    </div>
                @endif
            @else
                <!-- Metode Pembayaran Digital: Pemisahan Status Pesanan & Status Pembayaran -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
                    <div class="p-4 rounded-lg border border-border-light bg-bg-light">
                        <div class="text-xs text-text-light font-semibold mb-1.5">Status Pesanan</div>
                        <span class="py-1.5 px-3 rounded-full text-sm font-bold inline-flex items-center gap-1.5 {{ $orderInfo['badge'] }}">
                            <i class="fa-solid {{ $orderInfo['icon'] }}"></i> {{ $orderInfo['label'] }}
                        </span>
                    </div>

                    <div class="p-4 rounded-lg border border-border-light bg-bg-light">
                        <div class="text-xs text-text-light font-semibold mb-1.5">Status Pembayaran ({{ $transaksi->payment_method }})</div>
                        <span class="py-1.5 px-3 rounded-full text-sm font-bold inline-flex items-center gap-1.5 {{ $paymentInfo['badge'] }}">
                            <i class="fa-solid {{ $paymentInfo['icon'] }}"></i> {{ $paymentInfo['label'] }}
                        </span>
                    </div>
                </div>

                <!-- Garis Tahapan Progres Pesanan Digital -->
                @if($transaksi->order_status !== 'ditolak')
                    @php
                        $digitalProgressPct = $currentStepIndex === false ? 0 : (($currentStepIndex / (count($stepKeys) - 1)) * 100);
                    @endphp
                    <div class="p-4 rounded-xl border border-border-light bg-bg-light mb-6 select-none">
                        <div class="relative pt-1 pb-1">
                            <div class="absolute top-3.5 left-[10%] right-[10%] h-0.5 bg-border-medium">
                                <div class="h-full transition-all duration-500 {{ $transaksi->order_status === 'selesai' ? 'bg-success' : 'bg-[#4a3728]' }}" style="width: {{ $digitalProgressPct }}%;"></div>
                            </div>
                            <div class="relative grid grid-cols-5 gap-1 text-center">
                                @foreach($steps as $key => $stepLabel)
                                    @php
                                        $idx = array_search($key, $stepKeys, true);
                                        $dCompleted = $currentStepIndex !== false && $idx < $currentStepIndex;
                                        $dCurrent = $currentStepIndex !== false && $idx === $currentStepIndex;
                                        $dCircle = $key === 'selesai' && $dCurrent ? 'bg-success ring-4 ring-success/20 text-white' : ($dCurrent ? 'bg-[#4a3728] ring-4 ring-[#4a3728]/20 text-white' : ($dCompleted ? 'bg-[#4a3728] text-white' : 'bg-white border-2 border-border-medium text-text-light'));
                                        $dText = $key === 'selesai' && $dCurrent ? 'text-success font-extrabold' : ($dCurrent ? 'text-[#4a3728] font-extrabold' : ($dCompleted ? 'text-[#4a3728] font-semibold' : 'text-text-light font-medium'));
                                    @endphp
                                    <div class="flex flex-col items-center">
                                        <span class="w-6 h-6 rounded-full inline-flex items-center justify-center text-[10px] transition-all {{ $dCircle }}">
                                            @if($dCompleted || ($dCurrent && $key === 'selesai'))
                                                <i class="fa-solid fa-check"></i>
                                            @elseif($dCurrent)
                                                <span class="w-2 h-2 rounded-full bg-white"></span>
                                            @else
                                                <span class="w-1.5 h-1.5 rounded-full bg-border-medium"></span>
                                            @endif
                                        </span>
                                        <span class="mt-2 text-[10px] sm:text-xs leading-tight {{ $dText }}">{{ $stepLabel }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

                @if($transaksi->payment_status === 'pending' && $transaksi->order_status !== 'ditolak' && $transaksi->snap_token)
                    <div class="bg-amber-50 border border-amber-200 text-amber-900 p-4 rounded-lg text-sm mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <strong>Menunggu Verifikasi Pembayaran Digital</strong><br>
                            <span>Jika Anda belum menyelesaikan pembayaran Midtrans, klik tombol di samping.</span>
                        </div>
                        <button type="button" onclick="openSnapPopup()" class="bg-[#4a3728] text-white border-none py-2.5 px-4 rounded-lg font-bold cursor-pointer hover:bg-[#3a2a1e] transition whitespace-nowrap">
                            <i class="fa-solid fa-qrcode"></i> Bayar Sekarang
                        </button>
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

            <div class="flex justify-between items-center text-lg font-bold pt-2 border-t-2 border-border-light">
                <span>Total Tagihan</span>
                <span class="{{ $transaksi->order_status === 'ditolak' ? 'text-text-light' : 'text-danger' }}">Rp {{ number_format($transaksi->total_amount, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-3 justify-center">
            @if($transaksi->order_status !== 'ditolak')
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

                function unlockAlertAudio() {
                    try {
                        const AudioCtx = window.AudioContext || window.webkitAudioContext;
                        if (!AudioCtx) return;
                        if (!sharedAudioCtx) sharedAudioCtx = new AudioCtx();
                        if (sharedAudioCtx.state === 'suspended') {
                            sharedAudioCtx.resume().catch(() => {});
                        }
                    } catch (e) {}
                }

                document.addEventListener('pointerdown', unlockAlertAudio, { once: true });
                document.addEventListener('keydown', unlockAlertAudio, { once: true });

                function playGentleChime() {
                    try {
                        const AudioCtx = window.AudioContext || window.webkitAudioContext;
                        if (!AudioCtx) return;
                        if (!sharedAudioCtx) sharedAudioCtx = new AudioCtx();
                        if (sharedAudioCtx.state === 'suspended') {
                            sharedAudioCtx.resume().catch(() => {});
                        }
                        const ctx = sharedAudioCtx;
                        const now = ctx.currentTime;
                        const compressor = ctx.createDynamicsCompressor();
                        compressor.connect(ctx.destination);

                        [523.25, 659.25, 783.99, 1046.5].forEach((freq, i) => {
                            const startAt = now + i * 0.13;
                            const osc = ctx.createOscillator();
                            const gain = ctx.createGain();
                            osc.type = 'triangle';
                            osc.frequency.setValueAtTime(freq, startAt);
                            gain.gain.setValueAtTime(0.001, startAt);
                            gain.gain.linearRampToValueAtTime(0.95, startAt + 0.015);
                            gain.gain.exponentialRampToValueAtTime(0.001, startAt + 0.55);
                            osc.connect(gain);
                            gain.connect(compressor);
                            osc.start(startAt);
                            osc.stop(startAt + 0.56);
                        });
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

                    if (navigator.vibrate) navigator.vibrate([90, 50, 90]);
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

                function renderPushState(state, customMsg) {
                    const box = document.getElementById('qr-push-box');
                    const info = document.getElementById('qr-push-info');
                    const btn = document.getElementById('btn-enable-push');
                    if (!box || !info || !btn) return;

                    if (state === 'unsupported') {
                        btn.classList.add('hidden');
                        info.innerHTML = `<span class="text-text-light"><i class="fa-solid fa-circle-info mr-1"></i> ${customMsg || 'Browser ini belum mendukung Web Push — halaman tetap memperbarui status otomatis tiap 10 detik.'}</span>`;
                    } else if (state === 'denied') {
                        btn.disabled = true;
                        btn.className = 'shrink-0 py-2 px-3.5 rounded-lg font-semibold text-xs bg-gray-200 text-text-muted border-none cursor-not-allowed whitespace-nowrap';
                        btn.innerHTML = '<i class="fa-solid fa-bell-slash mr-1"></i> Izin Ditolak';
                        info.innerHTML = `<strong class="text-text-dark block mb-0.5">Notifikasi Dinonaktifkan</strong><span>Izin notifikasi ditolak di browser. Pembaruan otomatis di halaman ini tetap berjalan normal.</span>`;
                    } else if (state === 'subscribed') {
                        btn.classList.add('hidden');
                        info.innerHTML = `<strong class="text-green-800 block mb-0.5"><i class="fa-solid fa-circle-check mr-1"></i> Notifikasi Pesanan Aktif</strong><span>Kami akan mengirim notifikasi saat pesanan diproses, siap disajikan, selesai, atau dibatalkan.</span>`;
                    } else if (state === 'loading') {
                        btn.disabled = true;
                        btn.classList.add('opacity-75', 'cursor-wait');
                        btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin mr-1"></i> Mengaktifkan...';
                    } else {
                        btn.disabled = false;
                        btn.className = 'shrink-0 py-2 px-4 rounded-lg font-bold text-xs bg-[#4a3728] text-white border-none cursor-pointer hover:bg-[#3a2a1e] transition whitespace-nowrap';
                        btn.innerHTML = '<i class="fa-solid fa-bell mr-1"></i> Aktifkan Notifikasi';
                        if (customMsg) {
                            info.innerHTML = `<strong class="text-[#4a3728] block mb-0.5">Notifikasi Status Pesanan</strong><span>${customMsg}</span>`;
                        }
                    }
                }

                async function syncPushUi() {
                    const box = document.getElementById('qr-push-box');
                    if (!box) return;

                    if (!isPushSupported()) {
                        renderPushState('unsupported');
                        return;
                    }

                    if (Notification.permission === 'denied') {
                        renderPushState('denied');
                        return;
                    }

                    if (Notification.permission === 'granted' && localStorage.getItem(orderPushKey) === '1') {
                        try {
                            const reg = await navigator.serviceWorker.getRegistration('/sw-order-push.js');
                            const sub = reg ? await reg.pushManager.getSubscription() : null;
                            if (sub) {
                                renderPushState('subscribed');
                                return;
                            }
                        } catch (_) {
                            // Abaikan jika gagal mengecek registrasi
                        }
                    }

                    renderPushState('idle');
                }

                window.syncAlFazzaPushUi = syncPushUi;

                document.addEventListener('click', async function (e) {
                    const btn = e.target.closest('#btn-enable-push');
                    if (!btn || btn.disabled) return;

                    if (!isPushSupported()) {
                        renderPushState('unsupported');
                        return;
                    }

                    renderPushState('loading');

                    try {
                        // Izin hanya diminta saat tombol "Aktifkan Notifikasi" diklik
                        const permission = await Notification.requestPermission();
                        if (permission !== 'granted') {
                            renderPushState(permission === 'denied' ? 'denied' : 'idle');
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
                        renderPushState('subscribed');
                    } catch (err) {
                        console.warn('Aktivasi Web Push gagal:', err);
                        renderPushState('idle', 'Belum berhasil mengaktifkan notifikasi. Anda tetap dapat memantau status di halaman ini.');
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
</body>
</html>
