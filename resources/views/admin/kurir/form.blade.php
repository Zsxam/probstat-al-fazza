@extends('layouts.admin')

@section('title', $courier ? 'Edit Kurir' : 'Tambah Kurir')

@section('content')
    <div class="mb-8">
        <a href="{{ route('admin.kurir.index') }}" class="text-primary-brown font-bold text-sm hover:underline inline-flex items-center gap-1.5 mb-2">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Kelola Kurir
        </a>
        <h1 class="text-xl lg:text-3xl font-bold m-0 mb-1">{{ $courier ? 'Edit Akun Kurir' : 'Tambah Akun Kurir Baru' }}</h1>
        <p class="m-0 text-text-muted">Kurir dapat login melalui halaman /login untuk mengakses daftar tugas pengantaran & GPS live.</p>
    </div>

    <div class="bg-white p-6 md:p-8 rounded-lg shadow-sm max-w-2xl">
        <form action="{{ $courier ? route('admin.kurir.update', $courier->id) : route('admin.kurir.store') }}" method="POST">
            @csrf
            @if($courier)
                @method('PUT')
            @endif

            <div class="space-y-5">
                <div>
                    <label class="block font-bold text-sm mb-1.5">Nama Lengkap Kurir *</label>
                    <input type="text" name="name" value="{{ old('name', $courier->name ?? '') }}" required placeholder="Contoh: Kang Budi (Kurir)" class="form-input">
                    @error('name') <span class="text-danger text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block font-bold text-sm mb-1.5">Email Login *</label>
                    <input type="email" name="email" value="{{ old('email', $courier->email ?? '') }}" required placeholder="contoh: budi.kurir@alfazza.com" class="form-input">
                    @error('email') <span class="text-danger text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block font-bold text-sm mb-1.5">No. WhatsApp Kurir *</label>
                    <input type="text" name="phone" value="{{ old('phone', $courier->phone ?? '') }}" required placeholder="081234567890" class="form-input">
                    @error('phone') <span class="text-danger text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block font-bold text-sm mb-1.5">Jenis Kendaraan *</label>
                    @php $selectedVehicle = old('vehicle_type', $courier->vehicle_type ?? 'motor'); @endphp
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border-2 cursor-pointer transition {{ $selectedVehicle === 'motor' ? 'border-primary-brown bg-bg-cream/60' : 'border-border-light bg-white hover:border-border-medium' }}">
                            <input type="radio" name="vehicle_type" value="motor" {{ $selectedVehicle === 'motor' ? 'checked' : '' }} class="mt-1">
                            <div>
                                <div class="font-bold text-sm text-dark-brown flex items-center gap-1.5">
                                    <i class="fa-solid fa-motorcycle text-orange-600"></i> Motor
                                </div>
                                <div class="text-xs text-text-muted mt-0.5">Cepat, bisa lewat jalan komplek/pintas. Cocok untuk roti, pastry, cookies, &amp; cake kecil.</div>
                            </div>
                        </label>
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border-2 cursor-pointer transition {{ $selectedVehicle === 'mobil' ? 'border-primary-brown bg-bg-cream/60' : 'border-border-light bg-white hover:border-border-medium' }}">
                            <input type="radio" name="vehicle_type" value="mobil" {{ $selectedVehicle === 'mobil' ? 'checked' : '' }} class="mt-1">
                            <div>
                                <div class="font-bold text-sm text-dark-brown flex items-center gap-1.5">
                                    <i class="fa-solid fa-car-side text-indigo-600"></i> Mobil
                                </div>
                                <div class="text-xs text-text-muted mt-0.5">Aman &amp; ber-AC (jalur jalan raya). Cocok untuk Custom Cake besar (≥ 24 cm) atau pesanan banyak.</div>
                            </div>
                        </label>
                    </div>
                    @error('vehicle_type') <span class="text-danger text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block font-bold text-sm mb-1.5">Password {{ $courier ? '(Kosongkan jika tidak diubah)' : '*' }}</label>
                    <input type="password" name="password" {{ $courier ? '' : 'required' }} placeholder="Minimal 6 karakter" class="form-input">
                    @error('password') <span class="text-danger text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div class="flex items-center gap-2.5 pt-1">
                    <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $courier->is_active ?? true) ? 'checked' : '' }} class="w-4 h-4">
                    <label for="is_active" class="text-sm font-semibold m-0">Akun Kurir Aktif (Siap menerima tugas pengantaran)</label>
                </div>
            </div>

            <div class="mt-8 flex justify-end gap-2.5">
                <a href="{{ route('admin.kurir.index') }}" class="bg-gray-400 text-white py-2.5 px-5 rounded-md font-bold hover:bg-gray-500 transition">Batal</a>
                <button type="submit" class="bg-primary-brown text-white py-2.5 px-6 rounded-md font-bold hover:bg-dark-brown transition border-none cursor-pointer">
                    <i class="fa-solid fa-save"></i> {{ $courier ? 'Simpan Perubahan' : 'Buat Akun Kurir' }}
                </button>
            </div>
        </form>
    </div>
@endsection

