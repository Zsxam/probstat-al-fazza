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
                    <th>Detail</th>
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
                            @php
                                $detailPayload = [
                                    'name' => $c->name,
                                    'vehicle' => ($c->vehicle_type ?? 'motor') === 'mobil' ? 'Mobil' : 'Motor',
                                    'active' => (int) $c->active_deliveries_count,
                                    'completed' => (int) $c->completed_deliveries_count,
                                    'rated_count' => (int) $c->rated_deliveries_count,
                                    'avg_rating' => $c->rated_deliveries_count > 0 ? round((float) $c->avg_courier_rating, 1) : null,
                                    'reviews' => $c->assignedDeliveries->map(fn ($tx) => [
                                        'customer' => $tx->customer_name ?? 'Pelanggan',
                                        'invoice' => $tx->invoice_number,
                                        'rating' => (int) $tx->courier_rating,
                                        'review' => $tx->courier_review,
                                        'date' => $tx->updated_at?->translatedFormat('d M Y, H:i') ?? '',
                                    ])->values(),
                                ];
                            @endphp
                            <button
                                type="button"
                                onclick='openCourierDetailModal(@json($detailPayload))'
                                class="inline-flex items-center gap-2 bg-bg-cream hover:bg-[#efe4d6] text-dark-brown border border-border-cream px-3 py-1.5 rounded-xl text-xs font-bold cursor-pointer transition shadow-2xs whitespace-nowrap"
                            >
                                <i class="fa-solid fa-star {{ $c->rated_deliveries_count > 0 ? 'text-amber-500' : 'text-text-light' }}"></i>
                                <span>{{ $c->rated_deliveries_count > 0 ? number_format((float) $c->avg_courier_rating, 1) : 'Belum ada' }}</span>
                                <span class="text-border-medium">|</span>
                                <span class="text-primary-brown">Detail</span>
                            </button>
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

    <!-- Modal Detail Kurir (Rating & Ulasan Pelanggan) -->
    <div id="courier-detail-modal" class="fixed inset-0 z-[9999] hidden items-center justify-center p-4 bg-black/45 backdrop-blur-[2px]" onclick="if(event.target===this) closeCourierDetailModal()">
        <div class="bg-white w-full max-w-xl rounded-3xl shadow-2xl border border-border-cream overflow-hidden flex flex-col max-h-[85vh]">
            <!-- Header Modal -->
            <div class="bg-gradient-to-r from-[#fbf6ef] to-[#f6ede2] px-6 py-5 border-b border-border-cream flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-[11px] font-bold uppercase tracking-[0.12em] text-text-light">Detail Kurir &amp; Ulasan</div>
                    <h3 id="cdm-name" class="text-xl font-extrabold text-dark-brown m-0 mt-0.5 truncate"></h3>
                    <div id="cdm-meta" class="text-xs text-text-muted mt-1"></div>
                </div>
                <button type="button" onclick="closeCourierDetailModal()" aria-label="Tutup" class="w-9 h-9 rounded-xl bg-white hover:bg-bg-light text-text-muted hover:text-dark-brown border border-border-cream flex items-center justify-center cursor-pointer transition shrink-0">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Ringkasan Skor & Pengantaran -->
            <div class="px-6 pt-5 pb-3 grid grid-cols-3 gap-3">
                <div class="bg-[#fbf6ef] border border-border-cream rounded-2xl p-3 text-center">
                    <div class="text-[11px] font-semibold text-text-muted">Rating</div>
                    <div class="text-lg font-extrabold text-dark-brown mt-0.5 flex items-center justify-center gap-1">
                        <i class="fa-solid fa-star text-amber-500 text-sm"></i>
                        <span id="cdm-rating">-</span>
                    </div>
                    <div id="cdm-rated-count" class="text-[11px] text-text-light mt-0.5">0 ulasan</div>
                </div>
                <div class="bg-bg-light border border-border-light rounded-2xl p-3 text-center">
                    <div class="text-[11px] font-semibold text-text-muted">Aktif</div>
                    <div id="cdm-active" class="text-lg font-extrabold text-dark-brown mt-0.5">0</div>
                    <div class="text-[11px] text-text-light mt-0.5">pesanan</div>
                </div>
                <div class="bg-bg-light border border-border-light rounded-2xl p-3 text-center">
                    <div class="text-[11px] font-semibold text-text-muted">Selesai</div>
                    <div id="cdm-completed" class="text-lg font-extrabold text-emerald-700 mt-0.5">0</div>
                    <div class="text-[11px] text-text-light mt-0.5">pengantaran</div>
                </div>
            </div>

            <!-- Daftar Ulasan -->
            <div class="px-6 pb-6 pt-2 overflow-y-auto space-y-3 flex-1">
                <div class="text-xs font-bold uppercase tracking-wider text-text-light">Ulasan Pelanggan</div>
                <div id="cdm-reviews-list" class="space-y-3"></div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function escHtml(str) {
        const d = document.createElement('div');
        d.textContent = str ?? '';
        return d.innerHTML;
    }

    function openCourierDetailModal(data) {
        const modal = document.getElementById('courier-detail-modal');
        if (!modal || !data) return;

        document.getElementById('cdm-name').textContent = data.name || 'Kurir';
        document.getElementById('cdm-meta').textContent = 'Kendaraan: ' + (data.vehicle || 'Motor');
        document.getElementById('cdm-rating').textContent = data.avg_rating !== null ? Number(data.avg_rating).toFixed(1) : '-';
        document.getElementById('cdm-rated-count').textContent = (data.rated_count || 0) + ' ulasan';
        document.getElementById('cdm-active').textContent = data.active || 0;
        document.getElementById('cdm-completed').textContent = data.completed || 0;

        const list = document.getElementById('cdm-reviews-list');
        const reviews = Array.isArray(data.reviews) ? data.reviews : [];

        if (reviews.length === 0) {
            list.innerHTML = `
                <div class="text-center py-8 px-4 rounded-2xl bg-bg-light border border-border-light text-text-light text-sm">
                    <i class="fa-regular fa-comment-dots text-2xl mb-2 block opacity-60"></i>
                    Belum ada ulasan atau rating dari pelanggan untuk kurir ini.
                </div>
            `;
        } else {
            list.innerHTML = reviews.map((rev) => {
                let stars = '';
                for (let s = 1; s <= 5; s++) {
                    stars += `<i class="fa-${s <= rev.rating ? 'solid' : 'regular'} fa-star"></i>`;
                }
                const commentHtml = rev.review
                    ? `<p class="text-xs sm:text-sm text-text-dark bg-white p-3 rounded-xl border border-border-light m-0 mt-2.5 leading-relaxed">"${escHtml(rev.review)}"</p>`
                    : `<p class="text-xs text-text-light m-0 mt-2 italic">Rating tanpa komentar tambahan.</p>`;

                return `
                    <div class="p-4 rounded-2xl bg-[#fcfaf7] border border-border-cream/80">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-bold text-sm text-dark-brown truncate">${escHtml(rev.customer)}</div>
                                <div class="text-[11px] text-text-light font-mono mt-0.5">${escHtml(rev.invoice)}${rev.date ? ` • <span class="font-sans">${escHtml(rev.date)}</span>` : ''}</div>
                            </div>
                            <span class="inline-flex items-center gap-1 bg-white border border-border-cream px-2.5 py-0.5 rounded-full text-xs font-bold text-dark-brown shrink-0">
                                <i class="fa-solid fa-star text-amber-500 text-[11px]"></i> ${rev.rating}/5
                            </span>
                        </div>
                        <div class="flex items-center gap-0.5 text-amber-400 text-xs mt-2">${stars}</div>
                        ${commentHtml}
                    </div>
                `;
            }).join('');
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeCourierDetailModal() {
        const modal = document.getElementById('courier-detail-modal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeCourierDetailModal();
    });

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

