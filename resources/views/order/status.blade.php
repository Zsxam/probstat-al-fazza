<!DOCTYPE html>
<html lang="id">
<head>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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

    <header class="bg-dark-brown text-white py-4 px-5 flex justify-between items-center shadow-sm">
        <div class="flex items-center gap-3">
            <img src="{{ asset('assets/img/logo.png') }}" alt="AL-FAZZA BAKERY" class="w-9 h-9 rounded-full object-cover bg-white p-0.5">
            <div>
                <h2 class="m-0 text-lg md:text-2xl font-bold leading-tight">
                    <i class="fa-solid fa-qrcode text-primary-brown"></i> {{ $transaksi->table_number ?? 'Meja-01' }}
                </h2>
                <p class="m-0 text-[11px] md:text-xs text-white/80 font-semibold tracking-wider">AL-FAZZA BAKERY • QR SELF-ORDERING</p>
            </div>
        </div>
        <div class="bg-primary-brown text-white py-1.5 px-4 rounded-full font-bold text-xs md:text-sm flex items-center gap-2">
            <i class="fa-solid fa-receipt"></i>
            <span>Status Pesanan</span>
        </div>
    </header>

    @php
        $isBayarDiKasir = $transaksi->payment_method === 'Bayar di Kasir';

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

    <main class="flex-1 max-w-2xl w-full mx-auto py-8 px-4">
        <div class="bg-white rounded-xl shadow-sm border border-border-light p-6 md:p-8 mb-6">
            @if($transaksi->order_status === 'ditolak')
                <div class="text-center mb-6">
                    <i class="fa-solid fa-circle-xmark text-5xl text-danger mb-3"></i>
                    <h1 class="text-2xl font-bold m-0 mb-1">Pesanan Ditolak</h1>
                    <p class="text-text-muted text-sm m-0">Mohon maaf, pesanan Anda tidak dapat diproses oleh kasir. Silakan hubungi petugas kami.</p>
                </div>
            @else
                <div class="text-center mb-6">
                    <i class="fa-solid fa-circle-check text-5xl text-success mb-3"></i>
                    <h1 class="text-2xl font-bold m-0 mb-1">Pesanan Berhasil Dikirim!</h1>
                    <p class="text-text-muted text-sm m-0">Pesanan Anda telah tercatat dan diteruskan ke kasir.</p>
                </div>
            @endif

            <!-- Info Nomor Pesanan & Meja -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-bg-cream p-4 rounded-lg border border-border-cream mb-6">
                <div>
                    <div class="text-xs text-text-light uppercase tracking-wider">Nomor Pesanan</div>
                    <div class="text-base font-bold text-dark-brown">{{ $transaksi->invoice_number }}</div>
                </div>
                <div class="sm:text-right">
                    <div class="text-xs text-text-light uppercase tracking-wider">Nomor Meja</div>
                    <div class="text-base font-bold text-dark-brown">{{ $transaksi->table_number ?? 'Meja 01' }}</div>
                </div>
                <div>
                    <div class="text-xs text-text-light uppercase tracking-wider">Pemesan</div>
                    <div class="text-sm font-semibold">{{ $transaksi->customer_name }}</div>
                </div>
                <div class="sm:text-right">
                    <div class="text-xs text-text-light uppercase tracking-wider">Waktu Pesan</div>
                    <div class="text-sm font-semibold">{{ $transaksi->created_at->format('d M Y, H:i') }}</div>
                </div>
            </div>

            @if($isBayarDiKasir)
                <!-- Khusus Bayar di Kasir: langsung tampilkan rincian total pembayaran & status Menunggu Pembayaran -->
                <div class="p-5 rounded-xl border border-border-cream bg-bg-cream mb-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
                        <div>
                            <div class="text-xs text-text-light font-semibold uppercase tracking-wider">Total Pembayaran ({{ $transaksi->payment_method }})</div>
                            <div class="text-2xl font-bold text-danger mt-0.5">Rp {{ number_format($transaksi->total_amount, 0, ',', '.') }}</div>
                        </div>
                        <div class="sm:text-right">
                            <div class="text-xs text-text-light font-semibold mb-1">Status Pembayaran</div>
                            <span class="py-1.5 px-3.5 rounded-full text-sm font-bold inline-flex items-center gap-1.5 {{ $paymentInfo['badge'] }}">
                                <i class="fa-solid {{ $paymentInfo['icon'] }}"></i> {{ $paymentInfo['label'] }}
                            </span>
                        </div>
                    </div>

                    @if($transaksi->payment_status === 'pending' && $transaksi->order_status !== 'ditolak')
                        <div class="bg-amber-50 border border-amber-200 text-amber-900 p-3.5 rounded-lg text-sm">
                            <i class="fa-solid fa-cash-register mr-1"></i> Silakan lakukan pembayaran sebesar <strong>Rp {{ number_format($transaksi->total_amount, 0, ',', '.') }}</strong> di meja kasir dengan menyebutkan nomor pesanan <strong>{{ $transaksi->invoice_number }}</strong> ({{ $transaksi->table_number }}).
                        </div>
                    @endif
                </div>

                <!-- Status Proses Pesanan (Dikonfirmasi → Diproses → Siap Disajikan → Selesai) -->
                @php
                    $kasirSteps = [
                        'dikonfirmasi' => ['label' => 'Dikonfirmasi', 'icon' => 'fa-thumbs-up'],
                        'diproses' => ['label' => 'Diproses', 'icon' => 'fa-fire-burner'],
                        'siap_disajikan' => ['label' => 'Siap Disajikan', 'icon' => 'fa-bell-concierge'],
                        'selesai' => ['label' => 'Selesai', 'icon' => 'fa-circle-check'],
                    ];
                    $kasirStepKeys = array_keys($kasirSteps);
                    $kasirStepIdx = array_search($transaksi->order_status, $kasirStepKeys, true);
                @endphp
                <div class="p-4 rounded-xl border border-border-light bg-bg-light mb-6">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <span class="text-xs font-bold uppercase tracking-wider text-text-medium">
                            <i class="fa-solid fa-list-check text-primary-brown mr-1"></i> Status Proses Pesanan
                        </span>
                        @if($transaksi->order_status === 'ditolak')
                            <span class="py-1 px-2.5 rounded-full text-xs font-bold bg-red-100 text-red-800">
                                <i class="fa-solid fa-circle-xmark"></i> Ditolak
                            </span>
                        @elseif($kasirStepIdx !== false)
                            <span class="py-1 px-2.5 rounded-full text-xs font-bold {{ $orderInfo['badge'] }}">
                                <i class="fa-solid {{ $orderInfo['icon'] }}"></i> {{ $kasirSteps[$transaksi->order_status]['label'] }}
                            </span>
                        @else
                            <span class="py-1 px-2.5 rounded-full text-xs font-bold bg-orange-100 text-orange-800">
                                <i class="fa-solid fa-clock"></i> Menunggu Pembayaran
                            </span>
                        @endif
                    </div>

                    @if($transaksi->order_status !== 'ditolak')
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center text-xs">
                            @foreach($kasirSteps as $sKey => $sData)
                                @php
                                    $sIdx = array_search($sKey, $kasirStepKeys, true);
                                    $isDone = $kasirStepIdx !== false && $sIdx <= $kasirStepIdx;
                                    $isCurrent = $kasirStepIdx !== false && $sIdx === $kasirStepIdx;
                                @endphp
                                <div class="p-2.5 rounded-lg font-semibold transition {{ $isCurrent && $sKey === 'selesai' ? 'bg-success text-white shadow-xs' : ($isDone ? 'bg-primary-brown text-white shadow-xs' : 'bg-white border border-border-medium text-text-light') }}">
                                    <i class="fa-solid {{ $sData['icon'] }} block text-sm mb-1"></i>
                                    <span>{{ $sData['label'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @else
                <!-- Metode Pembayaran Digital: Pemisahan Status Pesanan & Status Pembayaran -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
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

                <!-- Tahapan Progres Pesanan -->
                @if($transaksi->order_status !== 'ditolak')
                    <div class="mb-6">
                        <div class="grid grid-cols-5 gap-1.5 text-center text-xs">
                            @foreach($steps as $key => $stepLabel)
                                @php
                                    $idx = array_search($key, $stepKeys, true);
                                    $active = $currentStepIndex !== false && $idx <= $currentStepIndex;
                                @endphp
                                <div class="p-2 rounded-md font-semibold {{ $active ? 'bg-primary-brown text-white' : 'bg-gray-100 text-text-light' }}">
                                    {{ $stepLabel }}
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($transaksi->payment_status === 'pending' && $transaksi->order_status !== 'ditolak' && $transaksi->snap_token)
                    <div class="bg-amber-50 border border-amber-200 text-amber-900 p-4 rounded-lg text-sm mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <strong>Menunggu Verifikasi Pembayaran Digital</strong><br>
                            <span>Jika Anda belum menyelesaikan pembayaran Midtrans, klik tombol di samping.</span>
                        </div>
                        <button type="button" onclick="openSnapPopup()" class="bg-primary-brown text-white border-none py-2.5 px-4 rounded-lg font-bold cursor-pointer hover:bg-dark-brown transition whitespace-nowrap">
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
                <span class="text-danger">Rp {{ number_format($transaksi->total_amount, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-3 justify-center">
            <a href="{{ route('order.status', ['invoice' => $transaksi->invoice_number, 'token' => $transaksi->token]) }}" class="text-center py-3 px-6 rounded-lg font-bold bg-btn-navy text-white no-underline hover:bg-btn-navy-hover transition">
                <i class="fa-solid fa-rotate"></i> Perbarui Status
            </a>
            <a href="{{ route('order.table', ['meja' => $tableSlug ?? 'meja-01']) }}" class="text-center py-3 px-6 rounded-lg font-bold bg-primary-brown text-white no-underline hover:bg-dark-brown transition">
                <i class="fa-solid fa-plus"></i> Pesan Lagi
            </a>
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

                function playGentleChime() {
                    try {
                        const AudioCtx = window.AudioContext || window.webkitAudioContext;
                        if (!AudioCtx) return;
                        const ctx = new AudioCtx();
                        const now = ctx.currentTime;
                        [523.25, 659.25].forEach((freq, i) => {
                            const osc = ctx.createOscillator();
                            const gain = ctx.createGain();
                            osc.type = 'sine';
                            osc.frequency.setValueAtTime(freq, now + i * 0.12);
                            gain.gain.setValueAtTime(0.08, now + i * 0.12);
                            gain.gain.exponentialRampToValueAtTime(0.001, now + i * 0.12 + 0.35);
                            osc.connect(gain);
                            gain.connect(ctx.destination);
                            osc.start(now + i * 0.12);
                            osc.stop(now + i * 0.12 + 0.36);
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

                    wrapper.addEventListener('click', () => window.location.reload());
                    document.body.appendChild(wrapper);

                    if (navigator.vibrate) navigator.vibrate([90, 50, 90]);
                    playGentleChime();

                    setTimeout(() => window.location.reload(), 7500);
                }

                const pollTimer = setInterval(async function () {
                    try {
                        const res = await fetch(checkUrl, { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) return;
                        const data = await res.json();

                        const orderChanged = data.order_status && data.order_status !== lastOrderStatus;
                        const paymentChanged = data.payment_status && data.payment_status !== lastPaymentStatus;

                        if (orderChanged || paymentChanged) {
                            clearInterval(pollTimer);
                            lastOrderStatus = data.order_status;
                            lastPaymentStatus = data.payment_status;

                            const themeKey = orderChanged
                                ? data.order_status
                                : (data.payment_status === 'success' ? 'payment_success' : 'ditolak');

                            showLiveNotification(themeKey, data.message);
                        }
                    } catch (e) {
                        // Abaikan sementara jika koneksi terputus
                    }
                }, 4000);
            })();
        </script>
    @endif
</body>
</html>
