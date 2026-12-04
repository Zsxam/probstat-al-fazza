@extends('layouts.kasir')

@section('title', 'Detail Pesanan ' . $transaksi->invoice_number)

@section('content')
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-3">
        <div>
            <h1 class="text-xl lg:text-2xl font-bold m-0 mb-1">
                <i class="fa-solid fa-file-invoice text-primary-brown mr-1.5"></i> Detail Pesanan {{ $transaksi->invoice_number }}
            </h1>
            <p class="m-0 text-text-muted text-sm">Rincian lengkap item pesanan, informasi meja, serta status pembayaran.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if($transaksi->order_status === 'ditolak' || $transaksi->payment_status === 'failed')
                <form id="delete-rejected-tx-form" action="{{ route('kasir.transaksi.destroy', $transaksi->id) }}" method="POST" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="button" onclick="confirmDeleteRejectedHistory(@js($transaksi->invoice_number))" class="bg-danger text-white border-none py-2 px-4 rounded-lg font-bold text-sm cursor-pointer hover:bg-red-700 transition">
                        <i class="fa-solid fa-trash"></i> Hapus Riwayat
                    </button>
                </form>
            @endif
            @if($transaksi->payment_status === 'success')
                <a href="{{ route('kasir.cetak', $transaksi->id) }}" target="_blank" class="bg-btn-navy text-white py-2 px-4 rounded-lg font-bold text-sm no-underline hover:bg-btn-navy-hover transition">
                    <i class="fa-solid fa-print"></i> Cetak Struk
                </a>
            @endif
            <a href="{{ route('kasir.transaksi.index') }}" class="bg-slate-200 text-text-dark py-2 px-4 rounded-lg font-bold text-sm no-underline hover:bg-slate-300 transition">
                <i class="fa-solid fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>

    @if(session('error'))
        <div class="bg-bg-danger-light border-l-4 border-l-danger text-text-danger-dark py-3.5 px-5 rounded-lg mb-5 font-semibold flex items-center gap-2.5">
            <i class="fa-solid fa-triangle-exclamation text-lg"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @php
        $orderStatusText = [
            'baru' => 'Menunggu Konfirmasi',
            'dikonfirmasi' => 'Dikonfirmasi',
            'diproses' => 'Sedang Diproses',
            'siap_disajikan' => 'Siap Disajikan',
            'selesai' => 'Selesai',
            'ditolak' => 'Ditolak',
        ][$transaksi->order_status] ?? ucfirst($transaksi->order_status);
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white p-6 rounded-xl shadow-sm border border-border-light space-y-4">
            <h3 class="text-base font-bold border-b border-border-light pb-2.5 m-0 text-dark-brown">Informasi Pesanan</h3>

            <div class="space-y-2.5 text-sm">
                <div class="flex justify-between">
                    <span class="text-text-muted">Kode Pesanan</span>
                    <strong class="text-[#4a3728] tracking-wide">{{ $transaksi->short_code }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-text-muted">No. Invoice</span>
                    <strong class="text-dark-brown font-mono text-xs">{{ $transaksi->invoice_number }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-text-muted">Nomor Meja</span>
                    <strong>{{ $transaksi->table_number ?? 'Meja-01' }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-text-muted">Pelanggan</span>
                    <strong>{{ $transaksi->customer_name }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-text-muted">Waktu Transaksi</span>
                    <span>{{ $transaksi->formatted_date }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-text-muted">Metode Pembayaran</span>
                    <strong>{{ $transaksi->payment_method ?? '-' }}</strong>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-text-muted">Status Pesanan</span>
                    <span class="py-1 px-2.5 rounded-full text-xs font-bold {{ $transaksi->order_status === 'selesai' ? 'bg-green-50 text-green-800' : ($transaksi->order_status === 'ditolak' ? 'bg-red-50 text-red-800' : 'bg-orange-100 text-orange-800') }}">
                        {{ $orderStatusText }}
                    </span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-text-muted">Status Pembayaran</span>
                    <span class="py-1 px-2.5 rounded-full text-xs font-bold {{ $transaksi->payment_status === 'success' ? 'bg-green-50 text-green-800' : ($transaksi->payment_status === 'failed' ? 'bg-red-50 text-red-800' : 'bg-orange-100 text-orange-800') }}">
                        {{ $transaksi->payment_status === 'success' ? 'Lunas' : ($transaksi->payment_status === 'failed' ? 'Ditolak / Gagal' : 'Belum Dibayar') }}
                    </span>
                </div>
                @if($kasirVerifier)
                    <div class="flex justify-between">
                        <span class="text-text-muted">Diverifikasi Oleh</span>
                        <span>{{ $kasirVerifier->name }}</span>
                    </div>
                @endif
            </div>

            @if($transaksi->notes && $transaksi->notes !== '-')
                <div class="bg-bg-cream p-3 rounded-lg border border-border-cream text-xs">
                    <strong>Catatan Pelanggan:</strong><br>
                    {{ $transaksi->notes }}
                </div>
            @endif
        </div>

        <div class="lg:col-span-2 bg-white p-6 rounded-xl shadow-sm border border-border-light">
            <h3 class="text-base font-bold border-b border-border-light pb-2.5 mb-4 text-dark-brown">Rincian Item Pesanan</h3>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm mb-4">
                    <thead>
                        <tr>
                            <th class="bg-bg-cream text-dark-brown py-2.5 px-3 border-b border-border-medium">Produk</th>
                            <th class="bg-bg-cream text-dark-brown py-2.5 px-3 border-b border-border-medium text-center">Jumlah</th>
                            <th class="bg-bg-cream text-dark-brown py-2.5 px-3 border-b border-border-medium text-right">Harga Satuan</th>
                            <th class="bg-bg-cream text-dark-brown py-2.5 px-3 border-b border-border-medium text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transaksi->details as $detail)
                            <tr>
                                <td class="py-3 px-3 border-b border-border-light font-semibold">
                                    {{ $detail->product->nama ?? 'Produk Dihapus' }}
                                </td>
                                <td class="py-3 px-3 border-b border-border-light text-center">{{ $detail->qty }} pcs</td>
                                <td class="py-3 px-3 border-b border-border-light text-right">Rp {{ number_format($detail->price, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 border-b border-border-light text-right font-bold">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-text-light py-6">Tidak ada detail item tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex justify-between items-center pt-4 border-t-2 border-border-light text-lg font-bold">
                <span>Total Pembayaran</span>
                <span class="text-danger">Rp {{ number_format($transaksi->total_amount, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>
@endsection

@if($transaksi->order_status === 'ditolak' || $transaksi->payment_status === 'failed')
@push('scripts')
<script>
    function confirmDeleteRejectedHistory(invoice) {
        Swal.fire({
            title: 'Hapus Riwayat Transaksi?',
            text: `Riwayat pesanan ditolak ${invoice} akan dihapus permanen dari daftar transaksi.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('delete-rejected-tx-form').submit();
            }
        });
    }
</script>
@endpush
@endif
