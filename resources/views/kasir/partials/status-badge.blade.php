{{-- Badge status pesanan & pembayaran. Variabel: $t (Transaction) --}}
@php
    $statusLabels = [
        'baru' => 'Menunggu Konfirmasi',
        'dikonfirmasi' => 'Dikonfirmasi',
        'diproses' => 'Diproses',
        'siap_disajikan' => 'Siap Disajikan',
        'dikirim' => 'Dikirim',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
    ];
    $orderLabel = $statusLabels[$t->order_status] ?? ucfirst($t->order_status);

    if ($t->order_status === 'ditolak') {
        [$label, $class, $icon] = ['Ditolak', 'bg-red-50 text-red-800', 'fa-ban'];
    } elseif ($t->payment_status === 'failed') {
        [$label, $class, $icon] = ['Gagal', 'bg-red-50 text-red-800', 'fa-xmark'];
    } elseif ($t->payment_status === 'pending') {
        $label = $t->order_type === 'qr' ? $orderLabel . ' • Belum Verifikasi Bayar' : 'Menunggu Bayar';
        [$class, $icon] = ['bg-orange-50 text-orange-800', 'fa-clock'];
    } elseif ($t->order_status === 'selesai') {
        [$label, $class, $icon] = ['Selesai', 'bg-green-50 text-green-800', 'fa-check'];
    } else {
        [$label, $class, $icon] = [$orderLabel, 'bg-blue-50 text-blue-800', 'fa-spinner'];
    }
@endphp
<span class="py-1 px-2.5 rounded-full text-sm font-bold inline-block whitespace-nowrap {{ $class }}"><i class="fa-solid {{ $icon }}"></i> {{ $label }}</span>
