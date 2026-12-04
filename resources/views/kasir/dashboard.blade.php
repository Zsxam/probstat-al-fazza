@extends('layouts.kasir')

@section('title', 'Dashboard')

@section('content')
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
        <div>
            <h1 class="text-xl lg:text-3xl font-bold m-0 mb-2">Dashboard Kasir</h1>
            <p class="m-0 text-text-muted">{{ now()->translatedFormat('l, d F Y') }}</p>
        </div>
        <p class="m-0">Selamat datang, <strong>{{ Auth::user()->name }}</strong></p>
    </div>

    @if(($pesananQrBaru ?? 0) > 0)
        <div class="bg-amber-50 border-l-4 border-l-warning text-amber-900 py-4 px-5 rounded-lg mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sm">
            <div class="font-semibold">
                <i class="fa-solid fa-qrcode text-lg mr-1.5"></i>
                Terdapat <strong>{{ $pesananQrBaru }}</strong> pesanan QR pelanggan baru yang menunggu konfirmasi!
            </div>
            <a href="{{ route('kasir.qr.index') }}" class="bg-dark-brown text-white py-2 px-4 rounded-lg font-bold text-sm no-underline hover:bg-primary-brown transition whitespace-nowrap text-center">
                Kelola Pesanan QR &rarr;
            </a>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3 lg:gap-5 mb-8">
        <div class="bg-white p-5 rounded-lg shadow-sm border-l-[5px] border-l-primary-brown">
            <h3 class="text-base lg:text-lg font-bold m-0 mb-2"><i class="fa-solid fa-receipt text-primary-brown"></i> Jumlah Pesanan</h3>
            <div class="text-2xl lg:text-3xl font-bold text-dark-brown">{{ $jumlahPesanan }}</div>
            <p class="text-xs text-text-light m-0 mt-1">Pesanan masuk hari ini</p>
        </div>
        <div class="bg-white p-5 rounded-lg shadow-sm border-l-[5px] border-l-warning">
            <h3 class="text-base lg:text-lg font-bold m-0 mb-2"><i class="fa-solid fa-spinner text-warning"></i> Sedang Diproses</h3>
            <div class="text-2xl lg:text-3xl font-bold text-warning">{{ $pesananDiproses }}</div>
            <p class="text-xs text-text-light m-0 mt-1">Pesanan lunas yang belum selesai</p>
        </div>
        <div class="bg-white p-5 rounded-lg shadow-sm border-l-[5px] border-l-success">
            <h3 class="text-base lg:text-lg font-bold m-0 mb-2"><i class="fa-solid fa-circle-check text-success"></i> Pesanan Selesai</h3>
            <div class="text-2xl lg:text-3xl font-bold text-success">{{ $pesananSelesai }}</div>
            <p class="text-xs text-text-light m-0 mt-1">Selesai hari ini</p>
        </div>
        <div class="bg-white p-5 rounded-lg shadow-sm border-l-[5px] border-l-dark-brown">
            <h3 class="text-base lg:text-lg font-bold m-0 mb-2"><i class="fa-solid fa-sack-dollar text-dark-brown"></i> Total Transaksi Hari Ini</h3>
            <div class="text-2xl lg:text-3xl font-bold text-dark-brown">Rp {{ number_format($totalTransaksiHariIni, 0, ',', '.') }}</div>
            <p class="text-xs text-text-light m-0 mt-1">Dari {{ $jumlahTransaksiLunas }} transaksi lunas</p>
        </div>
    </div>

    <div class="bg-white p-5 rounded-lg shadow-sm">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-base lg:text-xl font-bold m-0"><i class="fa-solid fa-clock-rotate-left text-primary-brown"></i> Pesanan Terbaru</h3>
            <a href="{{ route('kasir.qr.index') }}" class="text-primary-brown font-bold no-underline hover:underline text-sm">Lihat semua &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm lg:text-base whitespace-nowrap">
                <thead>
                    <tr>
                        <th class="bg-primary-brown text-white py-3 px-4">Waktu</th>
                        <th class="bg-primary-brown text-white py-3 px-4">No. Invoice</th>
                        <th class="bg-primary-brown text-white py-3 px-4">Tipe</th>
                        <th class="bg-primary-brown text-white py-3 px-4">Total</th>
                        <th class="bg-primary-brown text-white py-3 px-4">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pesananTerbaru as $t)
                    <tr class="hover:bg-gray-50">
                        <td class="py-3 px-4 border-b border-border-light">{{ $t->formatted_date }}</td>
                        <td class="py-3 px-4 border-b border-border-light">
                            <strong>{{ $t->short_code }}</strong>
                            <div class="text-xs text-text-muted font-mono">{{ $t->invoice_number }}</div>
                        </td>
                        <td class="py-3 px-4 border-b border-border-light">@include('kasir.partials.order-type', ['t' => $t])</td>
                        <td class="py-3 px-4 border-b border-border-light"><strong>Rp {{ number_format($t->total_amount, 0, ',', '.') }}</strong></td>
                        <td class="py-3 px-4 border-b border-border-light">@include('kasir.partials.status-badge', ['t' => $t])</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center text-text-light p-8">Belum ada pesanan.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
