{{-- Label tipe pesanan. Variabel: $t (Transaction) --}}
@if($t->order_type == 'kasir')
    <span class="text-primary-brown font-bold whitespace-nowrap"><i class="fa-solid fa-store"></i> Kasir</span>
@elseif($t->order_type == 'qr')
    <span class="text-emerald-700 font-bold whitespace-nowrap"><i class="fa-solid fa-qrcode"></i> QR ({{ $t->table_number ?? 'Meja 01' }})</span>
@elseif($t->order_type == 'custom-order')
    <span class="text-purple-500 font-bold whitespace-nowrap"><i class="fa-solid fa-cake-candles"></i> Custom Cake</span>
@else
    <span class="text-blue-600 font-bold whitespace-nowrap"><i class="fa-solid fa-globe"></i> Online</span>
@endif
