@extends('layouts.admin')

@section('title', 'Manajemen Pesanan')

@section('content')
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
        <div>
            <h1 class="text-xl lg:text-3xl font-bold m-0 mb-2">Manajemen Pesanan</h1>
            <p>Kelola dan periksa detail pesanan pelanggan.</p>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="bg-white p-5 rounded-lg mb-5">
        <form action="{{ route('admin.pesanan.index') }}" method="GET" class="flex gap-4 items-end flex-wrap text-sm lg:text-base">
            
            <div class="flex-1 min-w-40">
                <label>Cari (Nama / Invoice):</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Ketik kata kunci..." class="border border-border-medium rounded w-full p-2">
            </div>
            <div class="flex-1 min-w-40">
                <label>Filter Status:</label>
                <select name="status" class="border border-border-medium rounded w-full p-2">
                    <option value="">Semua Status</option>
                    <option value="baru" {{ request('status') == 'baru' ? 'selected' : '' }}>Pesanan Baru</option>
                    <option value="diproses" {{ request('status') == 'diproses' ? 'selected' : '' }}>Sedang Dibuat</option>
                    <option value="dikirim" {{ request('status') == 'dikirim' ? 'selected' : '' }}>Sedang Dikirim</option>
                    <option value="selesai" {{ request('status') == 'selesai' ? 'selected' : '' }}>Selesai</option>
                </select>
            </div>

            <div class="flex-1 min-w-40">
                <label>Jenis Pesanan:</label>
                <select name="jenis" class="border border-border-medium rounded w-full p-2">
                    <option value="">Semua Jenis</option>
                    <option value="online" {{ request('jenis') == 'online' ? 'selected' : '' }}>Online (Roti Biasa)</option>
                    <option value="qr" {{ request('jenis') == 'qr' ? 'selected' : '' }}>QR Self-Order</option>
                    <option value="custom-order" {{ request('jenis') == 'custom-order' ? 'selected' : '' }}>Custom Cake</option>
                    <option value="kasir" {{ request('jenis') == 'kasir' ? 'selected' : '' }}>Kasir (Offline)</option>
                </select>
            </div>

            <div>
                <button type="submit" class="bg-success text-white py-2.5 px-5 rounded-md font-bold hover:bg-green-700 transition inline-block"><i class="fa-solid fa-filter"></i> Filter</button>
                <a href="{{ route('admin.pesanan.index') }}" class="bg-slate-200 text-text-dark py-2.5 px-5 rounded-md font-bold hover:bg-slate-300 transition inline-block no-underline">Reset</a>
            </div>
        </form>
    </div>

    <div class="bg-white p-5 rounded-lg shadow-sm overflow-x-auto">
        <table class="w-full border-collapse text-left [&_th]:bg-primary-brown [&_th]:text-white [&_th]:py-3 [&_th]:px-4 [&_td]:py-3 [&_td]:px-4 [&_td]:border-b [&_td]:border-border-light [&_td]:align-middle [&_tr:hover]:bg-gray-50 text-xs lg:text-base whitespace-nowrap lg:whitespace-normal">
            <thead>
                <tr class="hover:bg-gray-50">
                    <th class="bg-primary-brown text-white py-3 px-4">Invoice & Waktu</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Info Pelanggan & Pengiriman</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Detail Item / Custom Cake</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Status</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Ubah Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pesanan as $p)
                <tr class="hover:bg-gray-50">
                    <!-- Kolom 1: Invoice -->
                    <td class="align-top py-3 px-4 border-b border-border-light align-middle">
                        <strong>{{ $p->invoice_number }}</strong><br>
                        <small>Dipesan: {{ $p->created_at->format('d M Y') }}</small><br>
                        
                        <!-- Tampilkan Tanggal Harus Dikirim -->
                        @if($p->delivery_date)
                            <div class="inline-block mt-1 p-1 bg-bg-warning-light border border-orange-200 rounded text-xs text-orange-600">
                                <i class="fa-regular fa-calendar-check"></i> Krm: <strong>{{ \Carbon\Carbon::parse($p->delivery_date)->format('d M Y') }}</strong>
                            </div><br>
                        @endif

                        <span class="inline-block mt-1 py-1 px-1.5 rounded text-[11px] font-bold 
                            {{ $p->order_type == 'custom-order' ? 'bg-purple-500 text-white' : ($p->order_type == 'kasir' ? 'bg-primary-brown text-white' : ($p->order_type == 'qr' ? 'bg-teal-600 text-white' : 'bg-blue-500 text-white')) }}">
                            {{ strtoupper($p->order_type) }}
                        </span>
                        @if($p->is_sameday && in_array($p->order_type, ['online', 'custom-order']))
                            <span class="inline-block mt-1 py-1 px-1.5 rounded text-[11px] font-bold bg-orange-500 text-white">
                                <i class="fa-solid fa-bolt"></i> SAME-DAY
                            </span>
                        @endif
                    </td>
                    
                    <!-- Kolom 2: Info Pengiriman -->
                    <td class="align-top min-w-[220px] whitespace-normal break-words py-3 px-4 border-b border-border-light align-middle">
                        <strong>{{ $p->customer_name }}</strong><br>
                        <i class="fa-solid fa-phone"></i> {{ $p->customer_phone ?? '-' }}<br>
                        @if(in_array($p->order_type, ['online', 'custom-order']))
                            @php $shipMethod = $p->shipping_method ?? 'kurir_toko'; @endphp
                            <div class="mt-1.5 flex flex-wrap gap-1 items-center">
                                @if($shipMethod === 'ekspedisi')
                                    <span class="inline-flex items-center gap-1 bg-blue-100 text-blue-800 px-2 py-0.5 rounded text-[11px] font-bold">
                                        <i class="fa-solid fa-box-open"></i> Ekspedisi: {{ $p->expedition_service ?? 'Reguler' }}
                                    </span>
                                @elseif($shipMethod === 'ambil_toko')
                                    <span class="inline-flex items-center gap-1 bg-green-100 text-green-800 px-2 py-0.5 rounded text-[11px] font-bold">
                                        <i class="fa-solid fa-store"></i> Ambil di Toko
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 bg-amber-100 text-amber-800 px-2 py-0.5 rounded text-[11px] font-bold">
                                        <i class="fa-solid fa-motorcycle"></i> Kurir Al-Fazza{{ $p->shipping_distance_km ? ' (~' . number_format($p->shipping_distance_km, 1) . ' km)' : '' }}
                                    </span>
                                @endif
                                @if(($p->shipping_cost ?? 0) > 0)
                                    <span class="inline-block bg-gray-100 text-text-dark px-2 py-0.5 rounded text-[11px] font-semibold">
                                        Ongkir: Rp {{ number_format($p->shipping_cost, 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="inline-block bg-green-50 text-green-700 px-2 py-0.5 rounded text-[11px] font-semibold">
                                        Ongkir: Gratis
                                    </span>
                                @endif
                            </div>
                            @if($shipMethod === 'kurir_toko' && ($p->courier || $p->courier_name))
                                @php $assignedVeh = $p->courier_vehicle ?? $p->courier->vehicle_type ?? 'motor'; @endphp
                                <div class="mt-1 text-xs text-primary-brown font-semibold flex items-center gap-1.5 flex-wrap">
                                    <span><i class="fa-solid {{ $assignedVeh === 'mobil' ? 'fa-car-side text-indigo-600' : 'fa-motorcycle text-orange-600' }}"></i> Kurir: {{ $p->courier->name ?? $p->courier_name }}</span>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $assignedVeh === 'mobil' ? 'bg-indigo-100 text-indigo-800' : 'bg-amber-100 text-amber-800' }}">{{ $assignedVeh === 'mobil' ? 'Mobil' : 'Motor' }}</span>
                                </div>
                            @endif
                            @if($shipMethod === 'ekspedisi' && $p->tracking_number)
                                <div class="mt-1 text-xs text-blue-800 bg-blue-50 border border-blue-200 px-2 py-1 rounded font-bold">
                                    <i class="fa-solid fa-barcode"></i> Resi: {{ $p->tracking_number }}
                                </div>
                            @endif
                        @endif
                        <hr class="my-1.5 border-t border-border-light">
                        <span class="text-xs text-text-medium">{{ $p->delivery_address ?? 'Beli di Tempat (Kasir)' }}</span>
                        @if($p->notes && $p->notes != '-')
                            <div class="mt-1 text-xs text-orange-600 bg-orange-50 p-1 rounded">
                                <strong>Catatan:</strong> {{ $p->notes }}
                            </div>
                        @endif
                    </td>
                    
                    <!-- Kolom 3: Detail Produk -->
                    <td class="align-top min-w-[250px] whitespace-normal break-words py-3 px-4 border-b border-border-light align-middle">
                        @if($p->order_type == 'custom-order')
                            <!-- Tampilkan Detail Custom Cake -->
                            <div class="text-sm text-text-dark bg-gray-50 p-2 rounded-md">
                                {!! str_replace(', ', '<br>', $p->custom_details) !!}
                            </div>
                        @else
                            <!-- Tampilkan List Roti Biasa -->
                            <ul class="pl-5 m-0 text-sm">
                                @foreach($p->details as $detail)
                                    <li>
                                        {{ $detail->product->nama}} 
                                        @if($detail->product && $detail->product->trashed())
                                            <span class="text-xs text-red-500 font-normal italic ml-1">(Dihapus)</span>
                                        @endif
                                        (x{{ $detail->qty }})
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </td>

                    <!-- Kolom 4: Badge Status -->
                    <td class="py-3 px-4 border-b border-border-light align-middle whitespace-nowrap">
                        @php $isPickupBadge = ($p->shipping_method ?? '') === 'ambil_toko'; @endphp
                        @if($p->order_status == 'baru')
                            <span class="inline-block whitespace-nowrap font-semibold bg-red-500 text-white py-1 px-2.5 rounded text-xs">Pesanan Baru</span>
                        @elseif($p->order_status == 'dikonfirmasi')
                            <span class="inline-block whitespace-nowrap font-semibold bg-sky-600 text-white py-1 px-2.5 rounded text-xs">Dikonfirmasi</span>
                        @elseif($p->order_status == 'diproses')
                            <span class="inline-block whitespace-nowrap font-semibold bg-warning text-white py-1 px-2.5 rounded text-xs">Diproses/Dibuat</span>
                        @elseif($p->order_status == 'siap_disajikan')
                            <span class="inline-block whitespace-nowrap font-semibold bg-indigo-600 text-white py-1 px-2.5 rounded text-xs">Siap Disajikan</span>
                        @elseif($p->order_status == 'dikirim')
                            @if($isPickupBadge)
                                <span class="inline-block whitespace-nowrap font-semibold bg-teal-600 text-white py-1 px-2.5 rounded text-xs">Siap Diambil</span>
                            @else
                                <span class="inline-block whitespace-nowrap font-semibold bg-blue-500 text-white py-1 px-2.5 rounded text-xs">Sedang Dikirim</span>
                            @endif
                        @elseif($p->order_status == 'ditolak')
                            <span class="inline-block whitespace-nowrap font-semibold bg-gray-700 text-white py-1 px-2.5 rounded text-xs">Ditolak</span>
                        @else
                            <span class="inline-block whitespace-nowrap font-semibold bg-success text-white py-1 px-2.5 rounded text-xs">Selesai</span>
                        @endif
                    </td>

                    <!-- Kolom 5: Form Ubah Status & Penugasan Pengiriman -->
                    <td class="align-top min-w-[200px] py-3 px-4 border-b border-border-light align-middle">
                        @php
                            $shipMethodAction = $p->shipping_method ?? 'kurir_toko';
                            $isCourierDelivery = in_array($p->order_type, ['online', 'custom-order'], true) && $shipMethodAction === 'kurir_toko';
                        @endphp
                        @if($p->order_status === 'selesai')
                            <div class="text-xs font-bold text-success bg-green-50 border border-green-200 rounded-lg p-2 text-center">
                                <i class="fa-solid fa-circle-check"></i> Pesanan Selesai
                            </div>
                        @elseif($isCourierDelivery && $p->order_status === 'dikirim')
                            <div class="text-xs font-bold text-blue-800 bg-blue-50 border border-blue-200 rounded-lg p-2 text-center">
                                <i class="fa-solid fa-motorcycle"></i> Menunggu Konfirmasi Kurir
                            </div>
                        @else
                            <form action="{{ route('admin.pesanan.updateStatus', $p->id) }}" method="POST">
                                @csrf
                                @method('PUT')
                                <select name="order_status" onchange="confirmStatusChange(this)" class="p-1.5 rounded w-full border border-border-medium text-xs lg:text-sm">
                                    <option value="baru" {{ $p->order_status == 'baru' ? 'selected' : '' }}>Baru</option>
                                    <option value="diproses" {{ $p->order_status == 'diproses' ? 'selected' : '' }}>Diproses</option>
                                    @if(!$isCourierDelivery || !empty($p->courier_id))
                                        <option value="dikirim" {{ $p->order_status == 'dikirim' ? 'selected' : '' }}>{{ $shipMethodAction === 'ambil_toko' ? 'Siap Diambil' : 'Dikirim' }}</option>
                                    @endif
                                    @if(!$isCourierDelivery)
                                        <option value="selesai" {{ $p->order_status == 'selesai' ? 'selected' : '' }}>Selesai</option>
                                    @endif
                                </select>
                            </form>
                        @endif

                        @if(in_array($p->order_type, ['online', 'custom-order']))

                            @if($shipMethodAction === 'ekspedisi')
                                <!-- Form Input Nomor Resi Ekspedisi (Layanan ekspedisi dikunci sesuai pilihan pelanggan saat checkout) -->
                                <form action="{{ route('admin.pesanan.updateResi', $p->id) }}" method="POST" class="mt-2 p-2 bg-blue-50 border border-blue-200 rounded-lg space-y-1.5">
                                    @csrf
                                    @method('PUT')
                                    <div class="text-[11px] font-bold text-blue-900"><i class="fa-solid fa-box-open"></i> Input Resi Ekspedisi</div>
                                    <div class="w-full px-2 py-1 text-xs font-bold text-blue-900 bg-white border border-blue-200 rounded flex items-center justify-between">
                                        <span>{{ $p->expedition_service ?? 'JNE Reguler' }}</span>
                                        <i class="fa-solid fa-lock text-[10px] text-blue-400" title="Dipilih pelanggan saat checkout"></i>
                                    </div>
                                    <input type="text" name="tracking_number" value="{{ $p->tracking_number }}" required placeholder="No. Resi (mis: JNE123...)" class="w-full p-1 text-xs border border-blue-300 rounded bg-white uppercase">
                                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-1 px-2 rounded text-xs font-bold border-none cursor-pointer transition">
                                        <i class="fa-solid fa-floppy-disk"></i> {{ $p->tracking_number ? 'Perbarui Resi' : 'Simpan Resi & Kirim' }}
                                    </button>
                                </form>
                            @elseif($shipMethodAction === 'ambil_toko')
                                <div class="mt-2 text-xs text-green-800 bg-green-50 border border-green-200 rounded-lg p-2 text-center font-semibold">
                                    <i class="fa-solid fa-store"></i> Ambil Langsung di Toko
                                </div>
                            @else
                                <!-- Form Tugaskan Kurir Internal (hanya muncul setelah status Diproses) -->
                                @if($p->order_status === 'baru')
                                    <div class="mt-2 text-[11px] text-amber-800 bg-amber-50 border border-amber-200 rounded-lg p-2 text-center">
                                        <i class="fa-solid fa-circle-info"></i> Ubah status ke <strong>Diproses</strong> dahulu untuk menugaskan kurir.
                                    </div>
                                @elseif($p->order_status !== 'selesai')
                                    @if(empty($p->courier_id))
                                        @if(isset($activeCouriers) && $activeCouriers->count() > 0)
                                            @php
                                                $totalQtyOrder = $p->details->sum('qty');
                                                $isLargeCake = $p->order_type === 'custom-order' && preg_match('/\b(24|30)\s*cm/i', (string) $p->custom_details);
                                                $recommendCar = $isLargeCake || $totalQtyOrder >= 20;
                                            @endphp
                                            <form action="{{ route('admin.pesanan.assignCourier', $p->id) }}" method="POST" class="mt-2.5 p-3 bg-[#fbf7f2] border border-border-cream rounded-xl space-y-2 shadow-2xs">
                                                @csrf
                                                @method('PUT')
                                                <div class="text-[11px] font-bold text-dark-brown flex items-center justify-between gap-1.5">
                                                    <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-motorcycle text-primary-brown"></i> Tugaskan Kurir</span>
                                                    @if($recommendCar)
                                                        <span class="bg-bg-cream text-primary-brown border border-border-cream px-2 py-0.5 rounded-full text-[10px] font-semibold"><i class="fa-solid fa-car-side"></i> Saran: Mobil</span>
                                                    @endif
                                                </div>
                                                <select name="courier_id" required class="w-full py-2 px-2.5 text-xs border border-border-medium rounded-lg bg-white text-dark-brown outline-none focus:border-primary-brown transition">
                                                    <option value="">-- Pilih Kurir --</option>
                                                    @foreach($activeCouriers as $kurir)
                                                        <option value="{{ $kurir->id }}">{{ $kurir->name }} ({{ ($kurir->vehicle_type ?? 'motor') === 'mobil' ? 'Mobil' : 'Motor' }})</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="w-full bg-[#4a3728] hover:bg-[#3a2a1e] text-white py-2 px-3 rounded-lg text-xs font-bold border-none cursor-pointer transition inline-flex items-center justify-center gap-1.5 shadow-2xs">
                                                    <i class="fa-solid fa-user-check"></i> Tugaskan Kurir
                                                </button>
                                            </form>
                                        @else
                                            <a href="{{ route('admin.kurir.create') }}" class="mt-2.5 block text-center text-[11px] text-dark-brown bg-[#fbf7f2] border border-border-cream rounded-xl p-2.5 font-semibold no-underline hover:bg-bg-cream transition">
                                                <i class="fa-solid fa-user-plus text-primary-brown"></i> Tambah Kurir Dahulu
                                            </a>
                                        @endif
                                    @else
                                        <div class="mt-2.5 text-xs text-dark-brown bg-[#fbf7f2] border border-border-cream rounded-xl p-2.5 text-center font-semibold">
                                            <i class="fa-solid fa-motorcycle text-primary-brown"></i> Kurir: {{ $p->courier->name ?? 'Sudah Ditugaskan' }}
                                            @if($p->order_status === 'diproses')
                                                <div class="text-[10px] font-normal text-text-muted mt-0.5">Menunggu kurir mulai mengantar</div>
                                            @endif
                                        </div>
                                    @endif
                                @endif

                                <a href="{{ route('admin.pesanan.courier', $p->id) }}" class="mt-2.5 w-full bg-btn-navy hover:bg-btn-navy-hover text-white py-2 px-3 rounded-xl text-xs font-bold inline-flex items-center justify-center gap-1.5 transition no-underline shadow-2xs">
                                    <i class="fa-solid fa-map-location-dot"></i> Pantau Live GPS
                                </a>
                            @endif
                        @endif
                    </td>
                </tr>
                @empty
                <tr class="hover:bg-gray-50">
                    <td colspan="5" class="text-center p-8">Tidak ada pesanan.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Navigasi Halaman --}}
    <div class="mt-4">
        {{ $pesanan->links('vendor.pagination.admin') }}
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function confirmStatusChange(selectEl) {
    const label = selectEl.options[selectEl.selectedIndex].text;
    
    Swal.fire({
        title: 'Konfirmasi Perubahan',
        text: 'Ubah status pesanan menjadi "' + label + '"?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#1976d2',
        cancelButtonColor: '#888',
        confirmButtonText: 'Ya, Ubah',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            showLoader();
            selectEl.form.submit();
        } else {
            // Kembalikan ke nilai sebelumnya (sebelum user geser dropdown)
            selectEl.value = selectEl.dataset.original ?? selectEl.value;
        }
    });
}

// Simpan nilai awal setiap dropdown agar bisa di-reset jika batal
document.querySelectorAll('select[name="order_status"]').forEach(function(el) {
    el.dataset.original = el.value;
});
</script>
@endpush