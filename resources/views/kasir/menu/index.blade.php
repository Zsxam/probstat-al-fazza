@extends('layouts.kasir')

@section('title', 'Menu & Kategori Produk')

@section('content')
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div>
            <h1 class="text-xl lg:text-3xl font-bold m-0 mb-1.5"><i class="fa-solid fa-utensils text-primary-brown mr-1.5"></i> Menu &amp; Kategori Produk</h1>
            <p class="m-0 text-text-muted">Kelola daftar makanan, minuman, harga, foto, deskripsi, dan status ketersediaan menu.</p>
        </div>
        <a href="{{ route('kasir.menu.create') }}" class="bg-success text-white py-2.5 px-5 rounded-lg font-bold hover:bg-green-700 transition no-underline text-sm whitespace-nowrap">
            <i class="fa-solid fa-plus"></i> Tambah Menu Baru
        </a>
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

    <!-- Ringkasan Menu -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 lg:gap-5 mb-6">
        <div class="bg-white p-4 rounded-lg shadow-sm border-l-[5px] border-l-primary-brown">
            <div class="text-sm font-bold text-text-medium mb-1"><i class="fa-solid fa-layer-group text-primary-brown"></i> Total Menu</div>
            <div class="text-2xl font-bold text-dark-brown">{{ $totalProduk }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow-sm border-l-[5px] border-l-warning">
            <div class="text-sm font-bold text-text-medium mb-1"><i class="fa-solid fa-bread-slice text-warning"></i> Makanan &amp; Roti</div>
            <div class="text-2xl font-bold text-dark-brown">{{ $totalMakanan }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow-sm border-l-[5px] border-l-dark-brown">
            <div class="text-sm font-bold text-text-medium mb-1"><i class="fa-solid fa-mug-hot text-dark-brown"></i> Minuman</div>
            <div class="text-2xl font-bold text-dark-brown">{{ $totalMinuman }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow-sm border-l-[5px] border-l-success">
            <div class="text-sm font-bold text-text-medium mb-1"><i class="fa-solid fa-circle-check text-success"></i> Tersedia / Nonaktif</div>
            <div class="text-2xl font-bold text-success">{{ $totalTersedia }} <span class="text-sm font-normal text-danger">/ {{ $totalTidakTersedia }} habis</span></div>
        </div>
    </div>

    <!-- Tab Cepat Kategori -->
    <div class="flex gap-2 flex-wrap mb-4">
        @php $katAktif = request('kategori', ''); @endphp
        <a href="{{ route('kasir.menu.index', array_filter(['search' => request('search'), 'ketersediaan' => request('ketersediaan')])) }}"
           class="py-1.5 px-4 rounded-full text-xs md:text-sm font-bold no-underline transition {{ $katAktif === '' ? 'bg-dark-brown text-white' : 'bg-white text-text-medium border border-border-medium hover:bg-gray-100' }}">
            Semua Menu
        </a>
        <a href="{{ route('kasir.menu.index', array_filter(['kategori' => 'semua_makanan', 'search' => request('search'), 'ketersediaan' => request('ketersediaan')])) }}"
           class="py-1.5 px-4 rounded-full text-xs md:text-sm font-bold no-underline transition {{ $katAktif === 'semua_makanan' ? 'bg-dark-brown text-white' : 'bg-white text-text-medium border border-border-medium hover:bg-gray-100' }}">
            <i class="fa-solid fa-bread-slice"></i> Semua Makanan
        </a>
        <a href="{{ route('kasir.menu.index', array_filter(['kategori' => 'minuman', 'search' => request('search'), 'ketersediaan' => request('ketersediaan')])) }}"
           class="py-1.5 px-4 rounded-full text-xs md:text-sm font-bold no-underline transition {{ $katAktif === 'minuman' ? 'bg-dark-brown text-white' : 'bg-white text-text-medium border border-border-medium hover:bg-gray-100' }}">
            <i class="fa-solid fa-mug-hot"></i> Minuman
        </a>
    </div>

    <!-- Pencarian & Filter -->
    <div class="bg-white p-5 rounded-lg mb-5 shadow-sm">
        <form action="{{ route('kasir.menu.index') }}" method="GET" class="flex gap-3.5 items-end flex-wrap text-sm">
            <div class="flex-1 min-w-52">
                <label for="menu-search" class="block mb-1 font-semibold">Cari Nama / Deskripsi:</label>
                <input type="search" id="menu-search" name="search" value="{{ request('search') }}" placeholder="Ketik nama makanan atau minuman..." class="w-full p-2 border border-border-dark rounded">
            </div>
            <div class="flex-1 min-w-40">
                <label for="menu-kategori" class="block mb-1 font-semibold">Filter Kategori:</label>
                <select id="menu-kategori" name="kategori" class="w-full p-2 border border-border-dark rounded bg-white">
                    <option value="">Semua Kategori</option>
                    <option value="semua_makanan" @selected(request('kategori') === 'semua_makanan')>Semua Makanan</option>
                    @foreach($categories as $slug => $label)
                        <option value="{{ $slug }}" @selected(request('kategori') === $slug)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex-1 min-w-40">
                <label for="menu-ketersediaan" class="block mb-1 font-semibold">Ketersediaan:</label>
                <select id="menu-ketersediaan" name="ketersediaan" class="w-full p-2 border border-border-dark rounded bg-white">
                    <option value="">Semua Status</option>
                    <option value="tersedia" @selected(request('ketersediaan') === 'tersedia')>Tersedia</option>
                    <option value="habis" @selected(request('ketersediaan') === 'habis')>Habis / Nonaktif</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="bg-success text-white py-2 px-4 rounded-md font-bold hover:bg-green-700 transition cursor-pointer border-none"><i class="fa-solid fa-filter"></i> Filter</button>
                <a href="{{ route('kasir.menu.index') }}" class="bg-slate-200 text-text-dark py-2 px-4 rounded-md font-bold hover:bg-slate-300 transition no-underline">Reset</a>
            </div>
        </form>
    </div>

    <!-- Tabel Menu -->
    <div class="bg-white p-5 rounded-lg shadow-sm overflow-x-auto">
        <table class="w-full border-collapse text-left text-sm">
            <thead>
                <tr>
                    <th class="bg-primary-brown text-white py-3 px-4">Foto</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Nama &amp; Deskripsi Menu</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Kategori</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Harga</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Stok &amp; Ketersediaan</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $p)
                    @php
                        $ready = $p->is_available && $p->stok > 0;
                    @endphp
                    <tr class="hover:bg-gray-50 align-middle">
                        <td class="py-3 px-4 border-b border-border-light w-20">
                            <img loading="lazy" src="{{ asset($p->gambar) }}" alt="{{ $p->nama }}" class="w-14 h-14 object-cover rounded-lg border border-border-medium">
                        </td>
                        <td class="py-3 px-4 border-b border-border-light min-w-[220px]">
                            <div class="font-bold text-dark-brown">{{ $p->nama }}</div>
                            <div class="text-xs text-primary-brown font-semibold">{{ $p->tipe }}</div>
                            @if($p->deskripsi)
                                <div class="text-xs text-text-muted mt-1 line-clamp-2 max-w-md">{{ \Illuminate\Support\Str::limit($p->deskripsi, 90) }}</div>
                            @endif
                        </td>
                        <td class="py-3 px-4 border-b border-border-light whitespace-nowrap">
                            <span class="bg-bg-cream border border-border-cream text-dark-brown py-1 px-2.5 rounded-full text-xs font-bold">
                                @if($p->kategori === 'minuman')
                                    <i class="fa-solid fa-mug-hot"></i> Minuman
                                @else
                                    <i class="fa-solid fa-bread-slice"></i> {{ ucfirst($p->kategori) }}
                                @endif
                            </span>
                        </td>
                        <td class="py-3 px-4 border-b border-border-light font-bold whitespace-nowrap">
                            Rp {{ number_format($p->harga, 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-4 border-b border-border-light whitespace-nowrap">
                            <div class="flex flex-col gap-1 items-start">
                                @if($ready)
                                    <span class="py-1 px-2.5 rounded-full text-xs font-bold bg-green-50 text-green-800">
                                        <i class="fa-solid fa-check"></i> Tersedia ({{ $p->stok }} pcs)
                                    </span>
                                @elseif(!$p->is_available)
                                    <span class="py-1 px-2.5 rounded-full text-xs font-bold bg-red-50 text-red-800">
                                        <i class="fa-solid fa-ban"></i> Nonaktif ({{ $p->stok }} pcs)
                                    </span>
                                @else
                                    <span class="py-1 px-2.5 rounded-full text-xs font-bold bg-orange-50 text-orange-800">
                                        <i class="fa-solid fa-triangle-exclamation"></i> Stok Habis (0 pcs)
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td class="py-3 px-4 border-b border-border-light whitespace-nowrap">
                            <div class="flex items-center gap-1.5">
                                <form action="{{ route('kasir.menu.toggleAvailability', $p->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" title="{{ $p->is_available ? 'Nonaktifkan Menu' : 'Aktifkan Menu' }}"
                                            class="py-1.5 px-2.5 rounded text-xs font-bold border-none cursor-pointer transition {{ $p->is_available ? 'bg-amber-100 text-amber-900 hover:bg-amber-200' : 'bg-green-100 text-green-800 hover:bg-green-200' }}">
                                        <i class="fa-solid {{ $p->is_available ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                        {{ $p->is_available ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>

                                <a href="{{ route('kasir.menu.edit', $p->id) }}" class="py-1.5 px-2.5 rounded bg-primary-brown text-white text-xs font-bold no-underline hover:bg-dark-brown transition" title="Ubah Menu">
                                    <i class="fa-solid fa-pen"></i>
                                </a>

                                <form id="delete-menu-{{ $p->id }}" action="{{ route('kasir.menu.destroy', $p->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" onclick="confirmDeleteMenu({{ $p->id }}, @js($p->nama))" class="py-1.5 px-2.5 rounded bg-danger text-white text-xs font-bold border-none cursor-pointer hover:bg-red-700 transition" title="Hapus Menu">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-text-light p-8">Belum ada menu yang sesuai dengan pencarian/filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $products->links('vendor.pagination.admin') }}
    </div>
@endsection

@push('scripts')
<script>
    function confirmDeleteMenu(id, nama) {
        Swal.fire({
            title: 'Hapus Menu?',
            text: `Menu "${nama}" akan dihapus dari daftar katalog.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('delete-menu-' + id).submit();
            }
        });
    }
</script>
@endpush
