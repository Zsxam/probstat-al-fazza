@extends('layouts.admin')

@section('title', 'Kelola Kurir')

@section('content')
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
        <div>
            <h1 class="text-xl lg:text-3xl font-bold m-0 mb-2">Kelola Kurir Internal</h1>
            <p class="m-0 text-text-muted">Atur akun kurir pengantar Same-Day & dalam kota Al-Fazza Bakery.</p>
        </div>
        <a href="{{ route('admin.kurir.create') }}" class="bg-success text-white py-2.5 px-5 rounded-md font-bold hover:bg-green-700 transition inline-flex items-center gap-2">
            <i class="fa-solid fa-user-plus"></i> Tambah Kurir
        </a>
    </div>

    @if(session('success'))
        <div class="bg-green-100 text-green-800 p-4 rounded-md mb-5 border border-green-200">
            <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
        </div>
    @endif

    <div class="bg-white p-5 rounded-lg shadow-sm overflow-x-auto">
        <table class="w-full border-collapse text-left [&_th]:bg-primary-brown [&_th]:text-white [&_th]:py-3 [&_th]:px-4 [&_td]:py-3 [&_td]:px-4 [&_td]:border-b [&_td]:border-border-light [&_td]:align-middle [&_tr:hover]:bg-gray-50 text-xs lg:text-base whitespace-nowrap lg:whitespace-normal">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Kurir</th>
                    <th>Kendaraan</th>
                    <th>Email Login</th>
                    <th>No. WhatsApp</th>
                    <th>Pengantaran</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($couriers as $idx => $c)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td><strong>{{ $c->name }}</strong></td>
                        <td>
                            @if(($c->vehicle_type ?? 'motor') === 'mobil')
                                <span class="inline-flex items-center gap-1 bg-indigo-100 text-indigo-800 border border-indigo-200 px-2.5 py-0.5 rounded-full text-xs font-bold">
                                    <i class="fa-solid fa-car-side"></i> Mobil
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 bg-amber-100 text-amber-800 border border-amber-200 px-2.5 py-0.5 rounded-full text-xs font-bold">
                                    <i class="fa-solid fa-motorcycle"></i> Motor
                                </span>
                            @endif
                        </td>
                        <td>{{ $c->email }}</td>
                        <td>
                            @if($c->phone)
                                <a href="https://wa.me/{{ preg_replace('/^0/', '62', $c->phone) }}" target="_blank" class="text-success font-semibold hover:underline">
                                    <i class="fa-brands fa-whatsapp"></i> {{ $c->phone }}
                                </a>
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            <span class="inline-block bg-orange-50 text-orange-700 border border-orange-200 px-2 py-0.5 rounded-full text-xs font-bold">
                                {{ $c->active_deliveries_count }} Aktif
                            </span>
                            <span class="inline-block bg-green-50 text-green-700 border border-green-200 px-2 py-0.5 rounded-full text-xs font-bold ml-1">
                                {{ $c->completed_deliveries_count }} Selesai
                            </span>
                        </td>
                        <td>
                            <form action="{{ route('admin.kurir.toggle', $c->id) }}" method="POST" class="inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="border-none cursor-pointer py-1 px-3 rounded-full text-xs font-bold {{ $c->is_active ? 'bg-green-100 text-green-800 hover:bg-green-200' : 'bg-red-100 text-red-800 hover:bg-red-200' }}">
                                    <i class="fa-solid {{ $c->is_active ? 'fa-circle-check' : 'fa-circle-pause' }}"></i>
                                    {{ $c->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </form>
                        </td>
                        <td>
                            <a href="{{ route('admin.kurir.edit', $c->id) }}" class="py-1.5 px-3 rounded text-black text-sm mr-1 inline-block bg-yellow-400 hover:bg-yellow-500 transition" title="Edit">
                                <i class="fa-solid fa-pen"></i>
                            </a>
                            <form id="delete-courier-{{ $c->id }}" action="{{ route('admin.kurir.destroy', $c->id) }}" method="POST" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="button" onclick="confirmDeleteCourier({{ $c->id }}, '{{ addslashes($c->name) }}')" class="py-1.5 px-3 rounded text-white text-sm inline-block bg-danger hover:bg-red-700 transition cursor-pointer border-none" title="Hapus">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-text-light p-8">Belum ada akun kurir terdaftar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection

@push('scripts')
<script>
    function confirmDeleteCourier(id, name) {
        Swal.fire({
            title: 'Hapus Akun Kurir?',
            text: "Akun kurir '" + name + "' akan dihapus. Riwayat pesanan lama tetap aman.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d32f2f',
            cancelButtonColor: '#888',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('delete-courier-' + id).submit();
            }
        });
    }
</script>
@endpush

