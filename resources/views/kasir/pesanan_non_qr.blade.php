@extends('layouts.kasir')

@section('title', 'Pesanan non QR')

@section('content')
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div>
            <h1 class="text-xl lg:text-3xl font-bold m-0 mb-1.5">Pesanan non QR (Kasir)</h1>
            <p class="m-0 text-text-muted">Kelola tahapan penyajian, status meja, dan cetak struk pesanan langsung di kasir.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('kasir.pos') }}" class="bg-success text-white py-2.5 px-4 rounded-lg font-bold no-underline hover:bg-green-700 transition text-sm inline-flex items-center gap-1.5 shadow-xs">
                <i class="fa-solid fa-plus"></i> Input Pesanan Baru
            </a>
            <a href="{{ route('kasir.nonqr.index') }}" class="bg-primary-brown text-white py-2.5 px-4 rounded-lg font-bold no-underline hover:bg-dark-brown transition text-sm inline-flex items-center gap-1.5">
                <i class="fa-solid fa-rotate"></i> Muat Ulang
            </a>
        </div>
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

    <!-- Ringkasan Pesanan non QR (gaya sama seperti Pesanan QR) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 lg:gap-5 mb-6">
        <div class="bg-white p-4 rounded-lg shadow-sm border-l-[5px] border-l-primary-brown">
            <div class="text-sm font-bold text-text-medium mb-1"><i class="fa-solid fa-receipt text-primary-brown"></i> Pesanan Aktif</div>
            <div class="text-2xl font-bold text-dark-brown">{{ $nonQrAktifCount }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow-sm border-l-[5px] border-l-warning">
            <div class="text-sm font-bold text-text-medium mb-1"><i class="fa-solid fa-fire-burner text-warning"></i> Sedang Diproses</div>
            <div class="text-2xl font-bold text-warning">{{ $nonQrDiprosesCount }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow-sm border-l-[5px] border-l-dark-brown">
            <div class="text-sm font-bold text-text-medium mb-1"><i class="fa-solid fa-bell-concierge text-dark-brown"></i> Siap Disajikan</div>
            <div class="text-2xl font-bold text-dark-brown">{{ $nonQrSiapCount }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow-sm border-l-[5px] border-l-success">
            <div class="text-sm font-bold text-text-medium mb-1"><i class="fa-solid fa-circle-check text-success"></i> Selesai Hari Ini</div>
            <div class="text-2xl font-bold text-success">{{ $nonQrSelesaiHariIni }}</div>
        </div>
    </div>

    <!-- Filter -->
    <div class="bg-white p-5 rounded-lg mb-5 shadow-sm">
        <form action="{{ route('kasir.nonqr.index') }}" method="GET" class="flex gap-3.5 items-end flex-wrap text-sm">
            <div class="flex-1 min-w-44">
                <label for="nonqr-filter-search" class="block mb-1 font-semibold">Cari Invoice / Pelanggan / Meja:</label>
                <input type="search" id="nonqr-filter-search" name="search" value="{{ request('search') }}" placeholder="No. Invoice (POS-...), Meja, Nama..." class="w-full p-2 border border-border-dark rounded">
            </div>
            <div class="flex-1 min-w-36">
                <label for="nonqr-filter-status" class="block mb-1 font-semibold">Status Pesanan:</label>
                <select id="nonqr-filter-status" name="order_status" class="w-full p-2 border border-border-dark rounded bg-white">
                    <option value="">Aktif &amp; Selesai Hari Ini</option>
                    <option value="diproses" @selected(request('order_status') === 'diproses')>Diproses</option>
                    <option value="siap_disajikan" @selected(request('order_status') === 'siap_disajikan')>Siap Disajikan</option>
                    <option value="selesai" @selected(request('order_status') === 'selesai')>Selesai</option>
                </select>
            </div>
            <div class="flex-1 min-w-36">
                <label for="nonqr-filter-date" class="block mb-1 font-semibold">Tanggal:</label>
                <input type="date" id="nonqr-filter-date" name="tanggal" value="{{ request('tanggal') }}" class="w-full p-2 border border-border-dark rounded">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="bg-success text-white py-2 px-4 rounded-md font-bold hover:bg-green-700 transition cursor-pointer border-none"><i class="fa-solid fa-filter"></i> Filter</button>
                <a href="{{ route('kasir.nonqr.index') }}" class="bg-slate-200 text-text-dark py-2 px-4 rounded-md font-bold hover:bg-slate-300 transition no-underline">Reset</a>
            </div>
        </form>
    </div>

    @php
        $orderBadgeMap = [
            'baru' => ['label' => 'Baru', 'class' => 'bg-amber-100 text-amber-800', 'icon' => 'fa-clock'],
            'dikonfirmasi' => ['label' => 'Dikonfirmasi', 'class' => 'bg-sky-100 text-sky-800', 'icon' => 'fa-thumbs-up'],
            'diproses' => ['label' => 'Diproses', 'class' => 'bg-blue-100 text-blue-800', 'icon' => 'fa-fire-burner'],
            'siap_disajikan' => ['label' => 'Siap Disajikan', 'class' => 'bg-indigo-100 text-indigo-800', 'icon' => 'fa-bell-concierge'],
            'selesai' => ['label' => 'Selesai', 'class' => 'bg-green-100 text-green-800', 'icon' => 'fa-circle-check'],
            'ditolak' => ['label' => 'Dibatalkan', 'class' => 'bg-red-100 text-red-800', 'icon' => 'fa-circle-xmark'],
        ];
    @endphp

    <!-- Tabel Pengelolaan Pesanan non QR -->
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
                @forelse($pesananNonQr as $p)
                    @php
                        $rawCustomerName = trim((string) $p->customer_name);
                        $hasCustomName = $rawCustomerName !== '' && $rawCustomerName !== 'Pelanggan Toko';
                        $oBadge = $orderBadgeMap[$p->order_status] ?? ['label' => ucfirst($p->order_status), 'class' => 'bg-gray-100 text-gray-800', 'icon' => 'fa-info-circle'];
                    @endphp
                    <tr class="hover:bg-gray-50 align-top">
                        <!-- Nomor Pesanan & Meja -->
                        <td class="py-3.5 px-4 border-b border-border-light min-w-[190px]">
                            <div class="text-base font-extrabold text-[#4a3728] tracking-wide">
                                {{ $hasCustomName ? $rawCustomerName : $p->invoice_number }}
                            </div>
                            @if($hasCustomName)
                                <div class="text-[11px] text-text-muted font-mono">{{ $p->invoice_number }}</div>
                            @endif
                            <div class="inline-block mt-1 bg-bg-cream border border-primary-brown text-dark-brown text-xs font-bold py-0.5 px-2.5 rounded-full">
                                @if(!empty($p->table_number))
                                    <i class="fa-solid fa-chair"></i> {{ $p->table_number }}
                                @else
                                    <i class="fa-solid fa-bag-shopping"></i> Bawa Pulang
                                @endif
                            </div>
                            <div class="text-xs text-text-medium mt-1.5">
                                <i class="fa-regular fa-user"></i> {{ $p->customer_name ?: 'Pelanggan Toko' }}<br>
                                <i class="fa-regular fa-clock"></i> {{ $p->formatted_date }}
                            </div>
                        </td>

                        <!-- Detail Produk & Tagihan -->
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
                            <div class="pt-1.5 border-t border-dashed border-border-medium flex justify-between items-center font-bold text-dark-brown">
                                <span>Total</span>
                                <span class="text-danger">Rp {{ number_format($p->total_amount, 0, ',', '.') }}</span>
                            </div>
                            <div class="text-[11px] text-text-muted mt-0.5">
                                Tunai: Rp {{ number_format($p->amount_paid, 0, ',', '.') }} &bull; Kembali: Rp {{ number_format($p->change_amount, 0, ',', '.') }}
                            </div>
                        </td>

                        <!-- Status Pesanan -->
                        <td class="py-3.5 px-4 border-b border-border-light whitespace-nowrap">
                            <span class="py-1 px-2.5 rounded-full text-xs font-bold inline-flex items-center gap-1.5 {{ $oBadge['class'] }}">
                                <i class="fa-solid {{ $oBadge['icon'] }}"></i> {{ $oBadge['label'] }}
                            </span>
                        </td>

                        <!-- Status Pembayaran -->
                        <td class="py-3.5 px-4 border-b border-border-light whitespace-nowrap">
                            <div class="flex flex-col items-start gap-1">
                                <span class="py-1 px-2.5 rounded-full text-xs font-bold inline-flex items-center gap-1.5 bg-green-100 text-green-800">
                                    <i class="fa-solid fa-check"></i> Lunas (Tunai)
                                </span>
                            </div>
                        </td>

                        <!-- Aksi Pengelolaan -->
                        <td class="py-3.5 px-4 border-b border-border-light min-w-[210px]">
                            <div class="flex flex-col gap-1.5">
                                @if(in_array($p->order_status, ['baru', 'dikonfirmasi', 'diproses', 'siap_disajikan'], true))
                                    <form action="{{ route('kasir.nonqr.updateStatus', $p->id) }}" method="POST" class="flex gap-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <select name="order_status" aria-label="Ubah status pesanan" class="flex-1 p-1.5 border border-border-dark rounded text-xs bg-white">
                                            <option value="diproses" @selected(in_array($p->order_status, ['baru', 'dikonfirmasi', 'diproses'], true))>Diproses</option>
                                            <option value="siap_disajikan" @selected($p->order_status === 'siap_disajikan')>Siap Disajikan</option>
                                            <option value="selesai" @selected($p->order_status === 'selesai')>Selesai</option>
                                        </select>
                                        <button type="submit" class="bg-primary-brown text-white border-none py-1.5 px-3 rounded font-bold text-xs cursor-pointer hover:bg-dark-brown transition whitespace-nowrap">
                                            Simpan
                                        </button>
                                    </form>
                                @endif

                                <a href="{{ route('kasir.cetak', $p->id) }}" target="_blank" class="text-center bg-bg-light border border-border-dark text-btn-navy py-1.5 px-3 rounded font-bold text-xs no-underline hover:bg-gray-200 transition">
                                    <i class="fa-solid fa-print"></i> Cetak Struk
                                </a>

                                @if($p->order_status !== 'selesai' && $p->order_status !== 'ditolak')
                                    <form action="{{ route('kasir.nonqr.reject', $p->id) }}" method="POST" onsubmit="return confirm('Batalkan pesanan {{ $p->invoice_number }} dan kembalikan stok produk?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="w-full bg-danger text-white border-none py-1.5 px-3 rounded font-bold text-xs cursor-pointer hover:bg-red-700 transition">
                                            <i class="fa-solid fa-xmark"></i> Batalkan
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-text-light p-8">
                            Belum ada pesanan non QR aktif hari ini. Klik <strong>+ Input Pesanan Baru</strong> di kanan atas untuk membuat pesanan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $pesananNonQr->links('vendor.pagination.admin') }}
    </div>
@endsection
