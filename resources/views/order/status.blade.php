<!DOCTYPE html>
<html lang="id">
<head>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Pesanan {{ $transaksi->invoice_number }} - AL-FAZZA BAKERY</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/logo.png') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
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
            'pending' => ['label' => 'Menunggu Verifikasi', 'badge' => 'bg-orange-100 text-orange-800', 'icon' => 'fa-clock'],
            'success' => ['label' => 'Terverifikasi (Lunas)', 'badge' => 'bg-green-100 text-green-800', 'icon' => 'fa-circle-check'],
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

            <!-- Pemisahan Status Pesanan & Status Pembayaran -->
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

            @if($transaksi->payment_status === 'pending' && $transaksi->order_status !== 'ditolak')
                @if($transaksi->payment_method === 'Bayar di Kasir')
                    <div class="bg-amber-50 border border-amber-200 text-amber-900 p-4 rounded-lg text-sm mb-6">
                        <i class="fa-solid fa-info-circle"></i> Silakan sebutkan nomor pesanan <strong>{{ $transaksi->invoice_number }}</strong> ({{ $transaksi->table_number }}) saat melakukan pembayaran di kasir.
                    </div>
                @elseif($transaksi->snap_token)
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
</body>
</html>
