@extends('layouts.kurir')

@section('title', 'Dashboard Kurir')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-dark-brown m-0 mb-1">Halo, {{ Auth::user()->name }}!</h1>
        <p class="text-sm text-text-muted m-0">Berikut daftar pengantaran pesanan yang ditugaskan kepada Anda hari ini.</p>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-3 gap-3 md:gap-5 mb-7">
        <div class="bg-white p-4 rounded-xl shadow-xs border-l-4 border-l-warning">
            <div class="text-xs text-text-light font-semibold">Siap Diantar</div>
            <div class="text-2xl md:text-3xl font-black text-warning mt-1">{{ $stats['siap_antar'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-xs border-l-4 border-l-blue-500">
            <div class="text-xs text-text-light font-semibold">Dalam Perjalanan</div>
            <div class="text-2xl md:text-3xl font-black text-blue-600 mt-1">{{ $stats['sedang_antar'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-xs border-l-4 border-l-success">
            <div class="text-xs text-text-light font-semibold">Selesai Hari Ini</div>
            <div class="text-2xl md:text-3xl font-black text-success mt-1">{{ $stats['selesai_hari_ini'] }}</div>
        </div>
    </div>

    <!-- Active Deliveries -->
    <div class="mb-8">
        <h2 class="text-lg font-extrabold text-dark-brown mb-3 flex items-center gap-2">
            <i class="fa-solid fa-route text-primary-brown"></i> Tugas Pengantaran Aktif ({{ $activeDeliveries->count() }})
        </h2>

        @forelse($activeDeliveries as $order)
            <div class="bg-white rounded-2xl p-5 shadow-xs border border-border-cream mb-4">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 border-b border-border-light pb-3 mb-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <strong class="text-base text-dark-brown">{{ $order->invoice_number }}</strong>
                            @if($order->is_sameday)
                                <span class="bg-orange-100 text-orange-700 text-[11px] font-bold px-2 py-0.5 rounded-full"><i class="fa-solid fa-bolt"></i> SAME-DAY</span>
                            @endif
                            <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full {{ $order->order_status === 'dikirim' ? 'bg-blue-100 text-blue-800' : 'bg-yellow-100 text-yellow-800' }}">
                                {{ $order->order_status === 'dikirim' ? 'SEDANG DIANTAR' : 'SIAP DIAMBIL DI TOKO' }}
                            </span>
                        </div>
                        <div class="text-xs text-text-light mt-0.5">
                            Jadwal Kirim: <strong>{{ $order->delivery_date ? \Carbon\Carbon::parse($order->delivery_date)->translatedFormat('d M Y') : '-' }}</strong>
                            @if($order->shipping_distance_km)
                                • Jarak: <strong>{{ $order->shipping_distance_km }} km</strong>
                            @endif
                        </div>
                    </div>

                    @php
                        $destLat = $order->destination_lat ?? -6.9398000;
                        $destLng = $order->destination_lng ?? 107.7252000;
                        $hasArrivedAtDest = false;
                        if ($order->courier_lat !== null && $order->courier_lng !== null) {
                            $distKm = app(\App\Services\CheckoutService::class)->calculateHaversineKm(
                                (float) $order->courier_lat,
                                (float) $order->courier_lng,
                                (float) $destLat,
                                (float) $destLng
                            );
                            $hasArrivedAtDest = ($distKm * 1000) <= 10;
                        }
                    @endphp
                    <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
                        <a href="{{ route('kurir.delivery.show', $order->id) }}" class="w-full sm:w-auto text-center bg-btn-navy hover:bg-btn-navy-hover text-white px-4 py-2.5 rounded-xl font-bold text-sm transition inline-flex items-center justify-center gap-2 no-underline">
                            <i class="fa-solid fa-map-location-dot"></i> {{ $order->order_status === 'dikirim' ? 'Lanjutkan GPS Live' : 'Mulai Antar' }}
                        </a>
                        @if($order->order_status === 'dikirim' && $hasArrivedAtDest)
                            <form action="{{ route('kurir.delivery.complete', $order->id) }}" method="POST" onsubmit="return confirm('Konfirmasi bahwa pesanan {{ $order->invoice_number }} telah diterima pelanggan?')" class="w-full sm:w-auto">
                                @csrf
                                <button type="submit" class="w-full bg-success hover:bg-green-700 text-white border-none px-4 py-2.5 rounded-xl font-bold text-sm cursor-pointer transition inline-flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-circle-check"></i> Pesanan Selesai
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div>
                        <div class="text-xs font-bold text-text-light uppercase">Penerima & Alamat</div>
                        <div class="font-bold text-dark-brown">{{ $order->customer_name }}</div>
                        <div class="text-xs text-text-muted mt-0.5">{{ $order->delivery_address }}</div>
                        @if($order->customer_phone)
                            <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $order->customer_phone)) }}" target="_blank" class="inline-flex items-center gap-1 text-xs font-bold text-success mt-1.5 hover:underline">
                                <i class="fa-brands fa-whatsapp"></i> Hubungi {{ $order->customer_phone }}
                            </a>
                        @endif
                    </div>

                    <div>
                        <div class="text-xs font-bold text-text-light uppercase">Daftar Barang</div>
                        @if($order->order_type === 'custom-order')
                            <div class="text-xs text-text-dark mt-0.5">{{ $order->custom_details }}</div>
                        @else
                            <ul class="m-0 pl-4 text-xs text-text-dark mt-1 space-y-0.5">
                                @foreach($order->details as $d)
                                    <li>{{ $d->product->nama ?? 'Produk' }} <strong>(x{{ $d->qty }})</strong></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl p-8 text-center border border-dashed border-border-medium text-text-light">
                <i class="fa-solid fa-box-open text-4xl mb-2"></i>
                <p class="m-0 font-semibold">Belum ada tugas pengantaran aktif saat ini.</p>
                <p class="m-0 text-xs mt-1">Pesanan akan muncul di sini setelah Admin menugaskan Anda di menu Kelola Pesanan.</p>
            </div>
        @endforelse
    </div>

    <!-- Completed History -->
    <div>
        <h2 class="text-base font-extrabold text-dark-brown mb-3 flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-success"></i> Riwayat Pengantaran Selesai
        </h2>
        <div class="bg-white rounded-xl shadow-xs border border-border-cream overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs md:text-sm">
                <thead>
                    <tr class="bg-bg-light border-b border-border-light">
                        <th class="py-3 px-4">Invoice</th>
                        <th class="py-3 px-4">Pelanggan</th>
                        <th class="py-3 px-4">Alamat</th>
                        <th class="py-3 px-4">Waktu Selesai</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($completedDeliveries as $done)
                        <tr class="border-b border-border-light">
                            <td class="py-3 px-4 font-bold text-dark-brown">{{ $done->invoice_number }}</td>
                            <td class="py-3 px-4">{{ $done->customer_name }}</td>
                            <td class="py-3 px-4 max-w-xs truncate">{{ $done->delivery_address }}</td>
                            <td class="py-3 px-4 text-success font-semibold">{{ $done->updated_at->format('d M Y, H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-6 text-center text-text-light">Belum ada riwayat pengantaran selesai.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

