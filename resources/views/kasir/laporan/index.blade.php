@extends('layouts.kasir')

@section('title', 'Laporan Penjualan')

@section('content')
    <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center mb-6 gap-4">
        <div>
            <h1 class="text-xl lg:text-3xl font-bold m-0 mb-1.5"><i class="fa-solid fa-chart-line text-primary-brown mr-1.5"></i> Laporan Penjualan</h1>
            <p class="m-0 text-text-muted">Ringkasan pendapatan, tren penjualan, dan produk terlaris &mdash; <strong>{{ $periodeLabel }}</strong></p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('kasir.laporan.csv', request()->query()) }}" class="bg-success text-white py-2 px-4 rounded-lg font-bold text-sm no-underline hover:bg-green-700 transition">
                <i class="fa-solid fa-file-csv"></i> Ekspor CSV
            </a>
            <a href="{{ route('kasir.laporan.pdf', request()->query()) }}" target="_blank" class="bg-btn-navy text-white py-2 px-4 rounded-lg font-bold text-sm no-underline hover:bg-btn-navy-hover transition">
                <i class="fa-solid fa-file-pdf"></i> Cetak PDF
            </a>
        </div>
    </div>

    <!-- Pilihan Cepat Periode: Harian, Mingguan, Bulanan -->
    <div class="flex gap-2 flex-wrap mb-4">
        @php
            $periodTabs = [
                'harian' => ['label' => 'Laporan Harian', 'icon' => 'fa-calendar-day'],
                'mingguan' => ['label' => 'Laporan Mingguan', 'icon' => 'fa-calendar-week'],
                'bulanan' => ['label' => 'Laporan Bulanan', 'icon' => 'fa-calendar-days'],
            ];
        @endphp
        @foreach($periodTabs as $pKey => $pInfo)
            <a href="{{ route('kasir.laporan.index', array_filter(['periode' => $pKey, 'tipe' => request('tipe')])) }}"
               class="py-2 px-4 rounded-full text-xs md:text-sm font-bold no-underline transition {{ $periode === $pKey ? 'bg-dark-brown text-white' : 'bg-white text-text-medium border border-border-medium hover:bg-gray-100' }}">
                <i class="fa-solid {{ $pInfo['icon'] }} mr-1"></i> {{ $pInfo['label'] }}
            </a>
        @endforeach
    </div>

    <!-- Filter Periode Kustom & Sumber -->
    <div class="bg-white p-5 rounded-lg mb-6 shadow-sm">
        <form action="{{ route('kasir.laporan.index') }}" method="GET" class="flex gap-3.5 items-end flex-wrap text-sm">
            <input type="hidden" name="periode" value="{{ $periode === 'kustom' ? 'mingguan' : $periode }}">
            <div class="flex-1 min-w-40">
                <label for="lap-start" class="block mb-1 font-semibold">Mulai Tanggal:</label>
                <input type="date" id="lap-start" name="start_date" value="{{ request('start_date') }}" class="w-full p-2 border border-border-dark rounded">
            </div>
            <div class="flex-1 min-w-40">
                <label for="lap-end" class="block mb-1 font-semibold">Sampai Tanggal:</label>
                <input type="date" id="lap-end" name="end_date" value="{{ request('end_date') }}" class="w-full p-2 border border-border-dark rounded">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="bg-success text-white py-2 px-4 rounded-md font-bold hover:bg-green-700 transition cursor-pointer border-none"><i class="fa-solid fa-filter"></i> Terapkan</button>
                <a href="{{ route('kasir.laporan.index') }}" class="bg-slate-200 text-text-dark py-2 px-4 rounded-md font-bold hover:bg-slate-300 transition no-underline">Reset</a>
            </div>
        </form>
    </div>

    <!-- 4 Kartu Ringkasan Penjualan -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <div class="bg-white p-5 rounded-lg shadow-sm border-l-[5px] border-l-success">
            <div class="text-sm font-bold text-text-medium mb-1"><i class="fa-solid fa-sack-dollar text-success"></i> Total Pendapatan</div>
            <div class="text-2xl font-bold text-success">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-5 rounded-lg shadow-sm border-l-[5px] border-l-primary-brown">
            <div class="text-sm font-bold text-text-medium mb-1"><i class="fa-solid fa-receipt text-primary-brown"></i> Jumlah Transaksi Lunas</div>
            <div class="text-2xl font-bold text-dark-brown">{{ $jumlahTransaksi }} Transaksi</div>
        </div>
        <div class="bg-white p-5 rounded-lg shadow-sm border-l-[5px] border-l-warning">
            <div class="text-sm font-bold text-text-medium mb-1"><i class="fa-solid fa-box-open text-warning"></i> Total Produk Terjual</div>
            <div class="text-2xl font-bold text-dark-brown">{{ $totalProdukTerjual }} pcs</div>
        </div>
        <div class="bg-white p-5 rounded-lg shadow-sm border-l-[5px] border-l-dark-brown">
            <div class="text-sm font-bold text-text-medium mb-1"><i class="fa-solid fa-scale-balanced text-dark-brown"></i> Rata-Rata Transaksi</div>
            <div class="text-2xl font-bold text-dark-brown">Rp {{ number_format($rataRataTransaksi, 0, ',', '.') }}</div>
        </div>
    </div>

    <!-- Grafik Perkembangan Penjualan & Produk Terlaris -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <div class="lg:col-span-2 bg-white p-5 rounded-xl shadow-sm border border-border-light">
            <h3 class="text-base font-bold m-0 mb-3 text-dark-brown">
                <i class="fa-solid fa-chart-area text-primary-brown mr-1"></i> Grafik Perkembangan Penjualan
            </h3>
            <div class="relative h-[280px] w-full">
                <canvas id="kasirSalesChart"></canvas>
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl shadow-sm border border-border-light">
            <h3 class="text-base font-bold m-0 mb-3 text-dark-brown">
                <i class="fa-solid fa-trophy text-warning mr-1"></i> Produk Terlaris
            </h3>
            @if($produkTerlaris->count() > 0)
                <div class="space-y-3">
                    @foreach($produkTerlaris as $idx => $top)
                        <div class="flex items-center justify-between gap-3 pb-2.5 border-b border-dashed border-border-light last:border-none">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold shrink-0 {{ $idx === 0 ? 'bg-warning text-white' : 'bg-bg-cream text-dark-brown border border-border-cream' }}">
                                    {{ $idx + 1 }}
                                </span>
                                <div class="truncate">
                                    <div class="font-bold text-sm text-dark-brown truncate">{{ $top->product->nama ?? 'Produk Dihapus' }}</div>
                                    <div class="text-xs text-text-muted">Rp {{ number_format($top->total_revenue, 0, ',', '.') }}</div>
                                </div>
                            </div>
                            <span class="bg-green-50 text-green-800 py-1 px-2.5 rounded-full text-xs font-bold shrink-0">
                                {{ $top->total_qty }} pcs
                            </span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-text-light text-center py-10 m-0">Belum ada produk terjual pada periode ini.</p>
            @endif
        </div>
    </div>

    <!-- Tabel Rincian Transaksi Lunas -->
    <div class="bg-white p-5 rounded-xl shadow-sm border border-border-light overflow-x-auto">
        <h3 class="text-base font-bold m-0 mb-4 text-dark-brown">Rincian Transaksi Lunas</h3>
        <table class="w-full border-collapse text-left text-sm whitespace-nowrap">
            <thead>
                <tr>
                    <th class="bg-primary-brown text-white py-3 px-4">Waktu</th>
                    <th class="bg-primary-brown text-white py-3 px-4">No. Invoice</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Sumber</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Metode Bayar</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Nominal</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Detail</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transaksi as $t)
                    <tr class="hover:bg-gray-50">
                        <td class="py-3 px-4 border-b border-border-light text-xs text-text-medium">{{ $t->created_at->format('d M Y, H:i') }}</td>
                        <td class="py-3 px-4 border-b border-border-light font-bold text-dark-brown">{{ $t->invoice_number }}</td>
                        <td class="py-3 px-4 border-b border-border-light">@include('kasir.partials.order-type', ['t' => $t])</td>
                        <td class="py-3 px-4 border-b border-border-light">{{ $t->payment_method ?? '-' }}</td>
                        <td class="py-3 px-4 border-b border-border-light font-bold text-success">Rp {{ number_format($t->total_amount, 0, ',', '.') }}</td>
                        <td class="py-3 px-4 border-b border-border-light">
                            <a href="{{ route('kasir.transaksi.show', $t->id) }}" class="text-primary-brown font-bold no-underline hover:underline text-xs">
                                Lihat &rarr;
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-text-light p-8">Belum ada transaksi lunas pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="mt-4">
            {{ $transaksi->links('vendor.pagination.admin') }}
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const el = document.getElementById('kasirSalesChart');
        if (!el || typeof Chart === 'undefined') return;

        new Chart(el.getContext('2d'), {
            type: 'line',
            data: {
                labels: @json($chartLabels),
                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: @json($chartValues),
                    borderColor: '#4a3b32',
                    backgroundColor: 'rgba(189, 162, 143, 0.25)',
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: '#4a3b32',
                    pointRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function (value) {
                                return 'Rp ' + Number(value).toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });
    });
</script>
@endpush
