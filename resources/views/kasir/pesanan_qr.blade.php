@extends('layouts.kasir')

@section('title', 'Pesanan QR')

@section('content')
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div>
            <h1 class="text-xl lg:text-3xl font-bold m-0 mb-1.5">Pesanan QR Self-Ordering</h1>
            <p class="m-0 text-text-muted">Kelola konfirmasi, tahapan penyajian, dan verifikasi pembayaran pesanan meja pelanggan.</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('order.meja01') }}" target="_blank" class="bg-btn-navy text-white py-2.5 px-4 rounded-lg font-bold no-underline hover:bg-btn-navy-hover transition text-sm">
                <i class="fa-solid fa-arrow-up-right-from-square"></i> Buka Halaman Pelanggan (Meja-01)
            </a>
            <a href="{{ route('kasir.qr.index', ['tab' => $tab]) }}" class="bg-primary-brown text-white py-2.5 px-4 rounded-lg font-bold no-underline hover:bg-dark-brown transition text-sm">
                <i class="fa-solid fa-rotate"></i> Muat Ulang
            </a>
        </div>
    </div>

    <!-- Info Link Halaman Pemesanan QR (untuk pembuatan QR Code eksternal) -->
    <div class="bg-white border border-border-medium rounded-lg p-4 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sm">
        <div class="text-sm">
            <span class="font-bold text-dark-brown"><i class="fa-solid fa-link text-primary-brown"></i> Link Halaman QR Pelanggan (Meja-01):</span>
            <code id="qr-order-url" class="ml-1 bg-bg-cream px-2.5 py-1 rounded border border-border-light text-dark-brown font-semibold select-all">{{ url('/order/meja-01') }}</code>
        </div>
        <button type="button" onclick="navigator.clipboard?.writeText(document.getElementById('qr-order-url').textContent); this.innerHTML='<i class=\'fa-solid fa-check\'></i> Tersalin!';" class="bg-bg-light border border-border-dark text-text-dark py-1.5 px-3.5 rounded-md font-bold text-xs cursor-pointer hover:bg-gray-200 transition whitespace-nowrap">
            <i class="fa-regular fa-copy"></i> Salin Link
        </button>
    </div>

    @if(session('success'))
        <div class="bg-green-50 border-l-4 border-l-success text-green-800 py-3.5 px-5 rounded-lg mb-5 font-semibold flex items-center gap-2.5">
            <i class="fa-solid fa-circle-check text-lg"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="bg-bg-danger-light border-l-4 border-l-danger text-text-danger-dark py-3.5 px-5 rounded-lg mb-5 font-semibold flex items-center gap-2.5">
            <i class="fa-solid fa-triangle-exclamation text-lg"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Ringkasan Pesanan QR -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 lg:gap-5 mb-6">
        <div class="bg-white p-4 rounded-lg shadow-sm border-l-[5px] border-l-danger">
            <div class="text-sm font-bold text-text-medium mb-1"><i class="fa-solid fa-bell text-danger"></i> Menunggu Konfirmasi</div>
            <div class="text-2xl font-bold text-danger">{{ $qrBaruCount }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow-sm border-l-[5px] border-l-warning">
            <div class="text-sm font-bold text-text-medium mb-1"><i class="fa-solid fa-fire-burner text-warning"></i> Diproses / Siap Saji</div>
            <div class="text-2xl font-bold text-warning">{{ $qrDiprosesCount }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow-sm border-l-[5px] border-l-primary-brown">
            <div class="text-sm font-bold text-text-medium mb-1"><i class="fa-solid fa-wallet text-primary-brown"></i> Belum Verifikasi Bayar</div>
            <div class="text-2xl font-bold text-dark-brown">{{ $qrBelumBayarCount }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow-sm border-l-[5px] border-l-success">
            <div class="text-sm font-bold text-text-medium mb-1"><i class="fa-solid fa-circle-check text-success"></i> Selesai Hari Ini</div>
            <div class="text-2xl font-bold text-success">{{ $qrSelesaiHariIni }}</div>
        </div>
    </div>

    <!-- Tab Navigasi: Pesanan Masuk/Aktif vs Riwayat Pesanan QR -->
    <div class="flex gap-2 border-b border-border-medium mb-5">
        <a href="{{ route('kasir.qr.index', ['tab' => 'aktif']) }}"
           class="py-2.5 px-5 font-bold rounded-t-lg no-underline text-sm md:text-base transition {{ $tab === 'aktif' ? 'bg-dark-brown text-white' : 'bg-white text-text-medium hover:bg-gray-100' }}">
            <i class="fa-solid fa-inbox"></i> Pesanan Masuk &amp; Aktif
            @if($qrBaruCount > 0)
                <span class="ml-1.5 bg-danger text-white text-xs py-0.5 px-2 rounded-full">{{ $qrBaruCount }}</span>
            @endif
        </a>
        <a href="{{ route('kasir.qr.index', ['tab' => 'riwayat']) }}"
           class="py-2.5 px-5 font-bold rounded-t-lg no-underline text-sm md:text-base transition {{ $tab === 'riwayat' ? 'bg-dark-brown text-white' : 'bg-white text-text-medium hover:bg-gray-100' }}">
            <i class="fa-solid fa-clock-rotate-left"></i> Riwayat Pesanan QR
        </a>
    </div>

    <!-- Filter -->
    <div class="bg-white p-5 rounded-lg mb-5 shadow-sm">
        <form action="{{ route('kasir.qr.index') }}" method="GET" class="flex gap-3.5 items-end flex-wrap text-sm">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="flex-1 min-w-44">
                <label for="qr-filter-search" class="block mb-1 font-semibold">Cari Pesanan / Meja:</label>
                <input type="search" id="qr-filter-search" name="search" value="{{ request('search') }}" placeholder="No. Pesanan, Meja, Nama..." class="w-full p-2 border border-border-dark rounded">
            </div>
            <div class="flex-1 min-w-36">
                <label for="qr-filter-order-status" class="block mb-1 font-semibold">Status Pesanan:</label>
                <select id="qr-filter-order-status" name="order_status" class="w-full p-2 border border-border-dark rounded">
                    <option value="">Semua</option>
                    <option value="baru" @selected(request('order_status') === 'baru')>Menunggu Konfirmasi</option>
                    <option value="dikonfirmasi" @selected(request('order_status') === 'dikonfirmasi')>Dikonfirmasi</option>
                    <option value="diproses" @selected(request('order_status') === 'diproses')>Diproses</option>
                    <option value="siap_disajikan" @selected(request('order_status') === 'siap_disajikan')>Siap Disajikan</option>
                    <option value="selesai" @selected(request('order_status') === 'selesai')>Selesai</option>
                    <option value="ditolak" @selected(request('order_status') === 'ditolak')>Ditolak</option>
                </select>
            </div>
            <div class="flex-1 min-w-36">
                <label for="qr-filter-payment-status" class="block mb-1 font-semibold">Status Pembayaran:</label>
                <select id="qr-filter-payment-status" name="payment_status" class="w-full p-2 border border-border-dark rounded">
                    <option value="">Semua</option>
                    <option value="pending" @selected(request('payment_status') === 'pending')>Belum Diverifikasi</option>
                    <option value="success" @selected(request('payment_status') === 'success')>Terverifikasi (Lunas)</option>
                    <option value="failed" @selected(request('payment_status') === 'failed')>Dibatalkan / Gagal</option>
                </select>
            </div>
            <div class="flex-1 min-w-36">
                <label for="qr-filter-date" class="block mb-1 font-semibold">Tanggal:</label>
                <input type="date" id="qr-filter-date" name="tanggal" value="{{ request('tanggal') }}" class="w-full p-2 border border-border-dark rounded">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="bg-success text-white py-2 px-4 rounded-md font-bold hover:bg-green-700 transition cursor-pointer border-none"><i class="fa-solid fa-filter"></i> Filter</button>
                <a href="{{ route('kasir.qr.index', ['tab' => $tab]) }}" class="bg-slate-200 text-text-dark py-2 px-4 rounded-md font-bold hover:bg-slate-300 transition no-underline">Reset</a>
            </div>
        </form>
    </div>

    @php
        $orderBadgeMap = [
            'baru' => ['label' => 'Menunggu Konfirmasi', 'class' => 'bg-amber-100 text-amber-800', 'icon' => 'fa-hourglass-half'],
            'dikonfirmasi' => ['label' => 'Dikonfirmasi', 'class' => 'bg-sky-100 text-sky-800', 'icon' => 'fa-thumbs-up'],
            'diproses' => ['label' => 'Diproses', 'class' => 'bg-blue-100 text-blue-800', 'icon' => 'fa-fire-burner'],
            'siap_disajikan' => ['label' => 'Siap Disajikan', 'class' => 'bg-indigo-100 text-indigo-800', 'icon' => 'fa-bell-concierge'],
            'selesai' => ['label' => 'Selesai', 'class' => 'bg-green-100 text-green-800', 'icon' => 'fa-circle-check'],
            'ditolak' => ['label' => 'Ditolak', 'class' => 'bg-red-100 text-red-800', 'icon' => 'fa-circle-xmark'],
        ];

        $paymentBadgeMap = [
            'pending' => ['label' => 'Belum Diverifikasi', 'class' => 'bg-orange-100 text-orange-800', 'icon' => 'fa-clock'],
            'success' => ['label' => 'Terverifikasi (Lunas)', 'class' => 'bg-green-100 text-green-800', 'icon' => 'fa-check'],
            'failed' => ['label' => 'Dibatalkan / Gagal', 'class' => 'bg-red-100 text-red-800', 'icon' => 'fa-xmark'],
        ];
    @endphp

    <!-- Tabel Pesanan QR -->
    <div class="bg-white p-5 rounded-lg shadow-sm overflow-x-auto">
        <table class="w-full border-collapse text-left text-sm">
            <thead>
                <tr>
                    <th class="bg-primary-brown text-white py-3 px-4">No. Pesanan &amp; Meja</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Detail Produk &amp; Tagihan</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Status Pesanan</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Status Pembayaran</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Aksi Pengelolaan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pesananQr as $p)
                    @php
                        $oBadge = $orderBadgeMap[$p->order_status] ?? ['label' => ucfirst($p->order_status), 'class' => 'bg-gray-100 text-gray-800', 'icon' => 'fa-info-circle'];
                        $pBadge = $paymentBadgeMap[$p->payment_status] ?? ['label' => ucfirst($p->payment_status), 'class' => 'bg-gray-100 text-gray-800', 'icon' => 'fa-info-circle'];
                    @endphp
                    <tr class="hover:bg-gray-50 align-top">
                        <!-- Nomor Pesanan & Meja -->
                        <td class="py-3.5 px-4 border-b border-border-light min-w-[190px]">
                            <div class="font-bold text-dark-brown">{{ $p->invoice_number }}</div>
                            <div class="inline-block mt-1 bg-bg-cream border border-primary-brown text-dark-brown text-xs font-bold py-0.5 px-2.5 rounded-full">
                                <i class="fa-solid fa-chair"></i> {{ $p->table_number ?? 'Meja 01' }}
                            </div>
                            <div class="text-xs text-text-medium mt-1.5">
                                <i class="fa-regular fa-user"></i> {{ $p->customer_name }}<br>
                                <i class="fa-regular fa-clock"></i> {{ $p->created_at->format('d M Y, H:i') }}
                            </div>
                            @if($p->notes && $p->notes !== '-')
                                <div class="mt-1.5 text-xs bg-amber-50 text-amber-900 p-1.5 rounded border border-amber-200">
                                    <strong>Catatan:</strong> {{ $p->notes }}
                                </div>
                            @endif
                        </td>

                        <!-- Detail Produk & Total -->
                        <td class="py-3.5 px-4 border-b border-border-light min-w-[230px]">
                            <ul class="list-none p-0 m-0 space-y-1 mb-2">
                                @foreach($p->details as $detail)
                                    <li class="flex justify-between gap-3 text-xs md:text-sm">
                                        <span>
                                            <strong>{{ $detail->qty }}x</strong> {{ $detail->product->nama ?? 'Produk Dihapus' }}
                                        </span>
                                        <span class="text-text-medium whitespace-nowrap">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</span>
                                    </li>
                                @endforeach
                            </ul>
                            <div class="pt-1.5 border-t border-dashed border-border-medium flex justify-between font-bold text-dark-brown">
                                <span>Total Tagihan:</span>
                                <span class="text-danger">Rp {{ number_format($p->total_amount, 0, ',', '.') }}</span>
                            </div>
                        </td>

                        <!-- Status Pesanan (Terpisah) -->
                        <td class="py-3.5 px-4 border-b border-border-light whitespace-nowrap">
                            <span class="py-1 px-2.5 rounded-full text-xs font-bold inline-flex items-center gap-1.5 {{ $oBadge['class'] }}">
                                <i class="fa-solid {{ $oBadge['icon'] }}"></i> {{ $oBadge['label'] }}
                            </span>
                        </td>

                        <!-- Status Pembayaran (Terpisah) -->
                        <td class="py-3.5 px-4 border-b border-border-light">
                            <span class="py-1 px-2.5 rounded-full text-xs font-bold inline-flex items-center gap-1.5 whitespace-nowrap {{ $pBadge['class'] }}">
                                <i class="fa-solid {{ $pBadge['icon'] }}"></i> {{ $pBadge['label'] }}
                            </span>
                            <div class="text-xs text-text-light mt-1">
                                Metode: <strong>{{ $p->payment_method }}</strong>
                            </div>
                        </td>

                        <!-- Aksi Kasir -->
                        <td class="py-3.5 px-4 border-b border-border-light min-w-[230px]">
                            <div class="flex flex-col gap-2">
                                {{-- 1. Konfirmasi / Tolak untuk pesanan baru --}}
                                @if($p->order_status === 'baru')
                                    <div class="flex gap-2">
                                        <form action="{{ route('kasir.qr.confirm', $p->id) }}" method="POST" class="flex-1">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="w-full bg-success text-white border-none py-1.5 px-3 rounded font-bold text-xs cursor-pointer hover:bg-green-700 transition">
                                                <i class="fa-solid fa-check"></i> Konfirmasi
                                            </button>
                                        </form>
                                        <form action="{{ route('kasir.qr.reject', $p->id) }}" method="POST" class="flex-1" onsubmit="return confirm('Tolak pesanan {{ $p->invoice_number }} dan kembalikan stok produk?')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="w-full bg-danger text-white border-none py-1.5 px-3 rounded font-bold text-xs cursor-pointer hover:bg-red-700 transition">
                                                <i class="fa-solid fa-xmark"></i> Tolak
                                            </button>
                                        </form>
                                    </div>
                                @endif

                                {{-- 2. Pembaruan status pesanan: Diproses, Siap Disajikan, Selesai --}}
                                @if(in_array($p->order_status, ['dikonfirmasi', 'diproses', 'siap_disajikan'], true))
                                    <form action="{{ route('kasir.qr.updateStatus', $p->id) }}" method="POST" class="flex gap-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <select name="order_status" aria-label="Ubah status pesanan" class="flex-1 p-1.5 border border-border-dark rounded text-xs bg-white">
                                            <option value="dikonfirmasi" @selected($p->order_status === 'dikonfirmasi')>Dikonfirmasi</option>
                                            <option value="diproses" @selected($p->order_status === 'diproses')>Diproses</option>
                                            <option value="siap_disajikan" @selected($p->order_status === 'siap_disajikan')>Siap Disajikan</option>
                                            <option value="selesai" @selected($p->order_status === 'selesai')>Selesai</option>
                                        </select>
                                        <button type="submit" class="bg-primary-brown text-white border-none py-1.5 px-3 rounded font-bold text-xs cursor-pointer hover:bg-dark-brown transition whitespace-nowrap">
                                            Simpan
                                        </button>
                                    </form>
                                @endif

                                {{-- 3. Verifikasi Pembayaran --}}
                                @if($p->order_status !== 'ditolak' && $p->payment_status !== 'success')
                                    <form action="{{ route('kasir.qr.verifyPayment', $p->id) }}" method="POST" onsubmit="return confirm('Verifikasi bahwa pembayaran pesanan {{ $p->invoice_number }} sebesar Rp {{ number_format($p->total_amount, 0, ',', '.') }} sudah diterima?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="w-full bg-btn-navy text-white border-none py-1.5 px-3 rounded font-bold text-xs cursor-pointer hover:bg-btn-navy-hover transition">
                                            <i class="fa-solid fa-money-check-dollar"></i> Verifikasi Pembayaran
                                        </button>
                                    </form>
                                @endif

                                {{-- 4. Cetak Struk untuk pesanan yang sudah lunas --}}
                                @if($p->payment_status === 'success')
                                    <a href="{{ route('kasir.cetak', $p->id) }}" target="_blank" class="text-center bg-bg-light border border-border-dark text-btn-navy py-1.5 px-3 rounded font-bold text-xs no-underline hover:bg-gray-200 transition">
                                        <i class="fa-solid fa-print"></i> Cetak Struk
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-text-light p-8">
                            {{ $tab === 'riwayat' ? 'Belum ada riwayat pesanan QR.' : 'Belum ada pesanan QR yang masuk.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $pesananQr->links('vendor.pagination.admin') }}
    </div>
@endsection
