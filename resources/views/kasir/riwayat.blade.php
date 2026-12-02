@extends('layouts.kasir')

@section('title', 'Riwayat Pesanan')

@section('content')
    <div class="mb-8">
        <h1 class="text-xl lg:text-3xl font-bold m-0 mb-2">Riwayat Pesanan</h1>
        <p class="m-0 text-text-muted">Daftar seluruh riwayat Pesanan QR pelanggan di kasir.</p>
    </div>

    <div class="bg-white p-5 rounded-lg mb-5 shadow-sm">
        <form action="{{ route('kasir.riwayat') }}" method="GET" class="flex gap-4 items-end flex-wrap text-sm lg:text-base">
            <div class="flex-1 min-w-48">
                <label for="search" class="block mb-1">Cari Invoice:</label>
                <input type="search" id="search" name="search" class="w-full p-2 border border-border-dark rounded" placeholder="No Invoice..." value="{{ request('search') }}">
            </div>
            <div class="flex-1 min-w-40">
                <label for="status" class="block mb-1">Status:</label>
                <select id="status" name="status" class="w-full p-2 border border-border-dark rounded">
                    <option value="">Semua Status</option>
                    <option value="diproses" @selected(request('status') == 'diproses')>Sedang Diproses</option>
                    <option value="selesai" @selected(request('status') == 'selesai')>Selesai</option>
                    <option value="pending" @selected(request('status') == 'pending')>Menunggu Bayar</option>
                    <option value="ditolak" @selected(request('status') == 'ditolak')>Ditolak</option>
                    <option value="gagal" @selected(request('status') == 'gagal')>Gagal</option>
                </select>
            </div>
            <div class="flex-1 min-w-40">
                <label for="tanggal" class="block mb-1">Tanggal:</label>
                <input type="date" id="tanggal" name="tanggal" class="w-full p-2 border border-border-dark rounded" value="{{ request('tanggal') }}">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="bg-success text-white py-2.5 px-5 rounded-md font-bold hover:bg-green-600 transition cursor-pointer border-none"><i class="fa-solid fa-filter"></i> Filter</button>
                <a href="{{ route('kasir.riwayat') }}" class="bg-slate-200 text-text-dark py-2.5 px-5 rounded-md font-bold hover:bg-slate-300 transition no-underline">Reset</a>
            </div>
        </form>
    </div>

    <div class="bg-white p-5 rounded-lg shadow-sm overflow-x-auto">
        <table class="w-full border-collapse text-left text-sm lg:text-base whitespace-nowrap">
            <thead>
                <tr>
                    <th class="bg-primary-brown text-white py-3 px-4">Waktu</th>
                    <th class="bg-primary-brown text-white py-3 px-4">No. Invoice</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Pelanggan</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Tipe</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Metode Bayar</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Total</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Status</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transaksi as $t)
                <tr class="hover:bg-gray-50">
                    <td class="py-3 px-4 border-b border-border-light">{{ $t->created_at->format('d M Y, H:i') }}</td>
                    <td class="py-3 px-4 border-b border-border-light"><strong>{{ $t->invoice_number }}</strong></td>
                    <td class="py-3 px-4 border-b border-border-light">{{ $t->customer_name }}</td>
                    <td class="py-3 px-4 border-b border-border-light">@include('kasir.partials.order-type', ['t' => $t])</td>
                    <td class="py-3 px-4 border-b border-border-light">{{ $t->payment_method ?? '-' }}</td>
                    <td class="py-3 px-4 border-b border-border-light"><strong>Rp {{ number_format($t->total_amount, 0, ',', '.') }}</strong></td>
                    <td class="py-3 px-4 border-b border-border-light">@include('kasir.partials.status-badge', ['t' => $t])</td>
                    <td class="py-3 px-4 border-b border-border-light">
                        @if(in_array($t->order_type, ['kasir', 'qr'], true) && $t->order_status !== 'ditolak')
                            <a href="{{ route('kasir.cetak', $t->id) }}" target="_blank" class="text-btn-navy font-bold no-underline hover:underline"><i class="fa-solid fa-print"></i> Struk</a>
                        @else
                            <span class="text-text-lighter">-</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center text-text-light p-8">Tidak ada pesanan yang sesuai.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $transaksi->links('vendor.pagination.admin') }}
    </div>
@endsection
