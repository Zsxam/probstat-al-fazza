@extends('layouts.kasir')

@section('title', $product ? 'Ubah Menu' : 'Tambah Menu Baru')

@section('content')
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div>
            <h1 class="text-xl lg:text-3xl font-bold m-0 mb-1.5">
                <i class="fa-solid {{ $product ? 'fa-pen-to-square' : 'fa-circle-plus' }} text-primary-brown mr-1.5"></i>
                {{ $product ? 'Ubah Menu Produk' : 'Tambah Menu Baru' }}
            </h1>
            <p class="m-0 text-text-muted">{{ $product ? 'Perbarui informasi harga, foto, deskripsi, atau ketersediaan menu.' : 'Tambahkan menu makanan atau minuman baru ke katalog Al-Fazza.' }}</p>
        </div>
        <a href="{{ route('kasir.menu.index') }}" class="bg-slate-200 text-text-dark py-2 px-4 rounded-lg font-bold no-underline hover:bg-slate-300 transition text-sm">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Daftar Menu
        </a>
    </div>

    <div class="bg-white p-6 md:p-8 rounded-lg shadow-sm">
        <form action="{{ $product ? route('kasir.menu.update', $product->id) : route('kasir.menu.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @if($product)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
                <div class="flex flex-col gap-1.5">
                    <label for="nama" class="font-semibold text-sm">Nama Menu *</label>
                    <input type="text" id="nama" name="nama" class="form-input" placeholder="Contoh: Cheese Cake / Es Kopi Susu Gula Aren" value="{{ old('nama', $product?->nama) }}" required>
                    @error('nama') <span class="text-danger text-xs">{{ $message }}</span> @enderror
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="kategori" class="font-semibold text-sm">Kategori *</label>
                    <select id="kategori" name="kategori" class="form-input bg-white" required>
                        <option value="">-- Pilih Kategori --</option>
                        @foreach($categories as $slug => $label)
                            <option value="{{ $slug }}" @selected(old('kategori', $product?->kategori) === $slug)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('kategori') <span class="text-danger text-xs">{{ $message }}</span> @enderror
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="tipe" class="font-semibold text-sm">Subkategori / Tipe Sajian *</label>
                    <input type="text" id="tipe" name="tipe" class="form-input" placeholder="Contoh: Kue Bolu / Kopi Dingin / Roti Manis" value="{{ old('tipe', $product?->tipe) }}" required>
                    @error('tipe') <span class="text-danger text-xs">{{ $message }}</span> @enderror
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="harga" class="font-semibold text-sm">Harga (Rp) *</label>
                    <input type="number" id="harga" name="harga" class="form-input" min="0" placeholder="Contoh: 18000" value="{{ old('harga', $product?->harga) }}" required>
                    @error('harga') <span class="text-danger text-xs">{{ $message }}</span> @enderror
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="stok" class="font-semibold text-sm">Stok Tersedia (pcs) *</label>
                    <input type="number" id="stok" name="stok" class="form-input" min="0" placeholder="Contoh: 30" value="{{ old('stok', $product?->stok ?? 20) }}" required>
                    @error('stok') <span class="text-danger text-xs">{{ $message }}</span> @enderror
                </div>

                <div class="flex flex-col gap-1.5 justify-center">
                    <label class="font-semibold text-sm">Status Ketersediaan</label>
                    <label class="inline-flex items-center gap-2.5 cursor-pointer bg-bg-cream p-3 rounded-lg border border-border-cream">
                        <input type="hidden" name="is_available" value="0">
                        <input type="checkbox" name="is_available" value="1" class="w-4 h-4 accent-dark-brown" @checked(old('is_available', $product ? $product->is_available : true))>
                        <span class="text-sm font-medium">Tersedia untuk dipesan pelanggan</span>
                    </label>
                </div>

                <div class="flex flex-col gap-1.5 md:col-span-2">
                    <label for="gambar" class="font-semibold text-sm">Foto Menu {{ $product ? '(Kosongkan jika tidak diganti)' : '*' }}</label>
                    <input type="file" id="gambar" name="gambar" class="form-input bg-white" accept="image/png, image/jpeg, image/jpg" {{ $product ? '' : 'required' }} onchange="previewMenuImage(event)">
                    <small class="text-text-muted text-xs">Format JPG, JPEG, PNG. Maksimal 2MB.</small>
                    @error('gambar') <span class="text-danger text-xs">{{ $message }}</span> @enderror

                    <div class="mt-2">
                        <img id="menu-image-preview"
                             src="{{ $product ? asset($product->gambar) : '' }}"
                             alt="Preview"
                             class="{{ $product ? '' : 'hidden' }} rounded-lg border border-border-medium h-36 w-36 object-cover">
                    </div>
                </div>

                <div class="flex flex-col gap-1.5 md:col-span-2">
                    <label for="deskripsi" class="font-semibold text-sm">Deskripsi Menu *</label>
                    <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="500" class="form-input" placeholder="Jelaskan cita rasa atau keunikan menu ini..." required>{{ old('deskripsi', $product?->deskripsi) }}</textarea>
                    @error('deskripsi') <span class="text-danger text-xs">{{ $message }}</span> @enderror
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="bahan" class="font-semibold text-sm">Komposisi / Bahan Utama (Opsional)</label>
                    <input type="text" id="bahan" name="bahan" class="form-input" placeholder="Contoh: Tepung Terigu, Keju, Susu Segar" value="{{ old('bahan', $product?->bahan) }}">
                    @error('bahan') <span class="text-danger text-xs">{{ $message }}</span> @enderror
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="saran_penyimpanan" class="font-semibold text-sm">Catatan Penyajian / Penyimpanan (Opsional)</label>
                    <input type="text" id="saran_penyimpanan" name="saran_penyimpanan" maxlength="500" class="form-input" placeholder="Contoh: Nikmat disajikan dingin / tahan 3 hari" value="{{ old('saran_penyimpanan', $product?->saran_penyimpanan) }}">
                    @error('saran_penyimpanan') <span class="text-danger text-xs">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-border-light">
                <a href="{{ route('kasir.menu.index') }}" class="bg-gray-400 text-white py-2.5 px-6 rounded-lg font-bold hover:bg-gray-500 transition no-underline">Batal</a>
                <button type="submit" class="bg-primary-brown text-white py-2.5 px-6 rounded-lg font-bold hover:bg-dark-brown transition cursor-pointer border-none">
                    <i class="fa-solid fa-floppy-disk mr-1"></i> {{ $product ? 'Simpan Perubahan' : 'Simpan Menu' }}
                </button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
    function previewMenuImage(event) {
        const preview = document.getElementById('menu-image-preview');
        const file = event.target.files?.[0];
        if (file) {
            preview.src = URL.createObjectURL(file);
            preview.classList.remove('hidden');
        }
    }
</script>
@endpush
