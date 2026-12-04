@extends('layouts.kasir')

@section('title', 'Riwayat Transaksi')

@section('content')
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div>
            <h1 class="text-xl lg:text-3xl font-bold m-0 mb-1.5"><i class="fa-solid fa-money-check-dollar text-primary-brown mr-1.5"></i> Riwayat Transaksi</h1>
            <p class="m-0 text-text-muted">Kelola verifikasi pembayaran dan lihat seluruh riwayat Pesanan QR, rincian produk, serta detail transaksi dalam satu halaman.</p>
        </div>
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

    <!-- Ringkasan Status Pembayaran -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div class="bg-white p-5 rounded-lg shadow-sm border-l-[5px] border-l-warning">
            <div class="text-sm font-bold text-text-medium mb-1"><i class="fa-solid fa-clock text-warning"></i> Belum Dibayar / Menunggu Verifikasi</div>
            <div class="text-2xl font-bold text-warning">{{ $countPending }} Transaksi</div>
            <div class="text-xs text-text-muted mt-1">Nilai tertunda: <strong>Rp {{ number_format($nominalPending, 0, ',', '.') }}</strong></div>
        </div>
        <div class="bg-white p-5 rounded-lg shadow-sm border-l-[5px] border-l-success">
            <div class="text-sm font-bold text-text-medium mb-1"><i class="fa-solid fa-circle-check text-success"></i> Transaksi Lunas</div>
            <div class="text-2xl font-bold text-success">{{ $countSuccess }} Transaksi</div>
            <div class="text-xs text-text-muted mt-1">Total lunas: <strong>Rp {{ number_format($nominalSuccess, 0, ',', '.') }}</strong></div>
        </div>
        <div class="bg-white p-5 rounded-lg shadow-sm border-l-[5px] border-l-danger">
            <div class="text-sm font-bold text-text-medium mb-1"><i class="fa-solid fa-circle-xmark text-danger"></i> Ditolak / Gagal</div>
            <div class="text-2xl font-bold text-danger">{{ $countFailed }} Transaksi</div>
            <div class="text-xs text-text-muted mt-1">Transaksi dibatalkan atau gagal</div>
        </div>
    </div>

    <!-- Tab Pemisahan Status Pembayaran -->
    <div class="flex gap-2 flex-wrap border-b border-border-medium mb-5">
        @php
            $tabs = [
                'semua' => ['label' => 'Semua Transaksi', 'icon' => 'fa-list', 'count' => null],
                'pending' => ['label' => 'Belum Dibayar', 'icon' => 'fa-clock', 'count' => $countPending],
                'success' => ['label' => 'Lunas', 'icon' => 'fa-circle-check', 'count' => $countSuccess],
                'failed' => ['label' => 'Ditolak / Gagal', 'icon' => 'fa-circle-xmark', 'count' => $countFailed],
            ];
        @endphp
        @foreach($tabs as $key => $info)
            <a href="{{ route('kasir.transaksi.index', array_merge(request()->except('page'), ['tab' => $key])) }}"
               data-trx-tab="{{ $key }}"
               class="py-2.5 px-4 font-bold rounded-t-lg no-underline text-xs md:text-sm transition {{ $tab === $key ? 'bg-dark-brown text-white' : 'bg-white text-text-medium hover:bg-gray-100' }}">
                <i class="fa-solid {{ $info['icon'] }} mr-1"></i> {{ $info['label'] }}
                @if($info['count'] !== null)
                    <span class="trx-tab-unread hidden ml-1 py-0.5 px-2 rounded-full text-xs font-extrabold {{ $key === 'failed' ? 'bg-danger text-white' : ($key === 'success' ? 'bg-success text-white' : 'bg-warning text-white') }}"
                          data-tab-key="{{ $key }}"
                          data-current-count="{{ $info['count'] }}">0</span>
                @endif
            </a>
        @endforeach
    </div>

    <!-- Pencarian & Filter -->
    <div class="bg-white p-5 rounded-lg mb-5 shadow-sm">
        <form action="{{ route('kasir.transaksi.index') }}" method="GET" class="flex gap-3.5 items-end flex-wrap text-sm">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="flex-1 min-w-48">
                <label for="trx-search" class="block mb-1 font-semibold">Cari Kode / Invoice / Meja:</label>
                <input type="search" id="trx-search" name="search" value="{{ request('search') }}" placeholder="Kode (MRK-01), Invoice, Meja, Nama..." class="w-full p-2 border border-border-dark rounded">
            </div>
            <div class="flex-1 min-w-36">
                <label for="trx-metode" class="block mb-1 font-semibold">Metode Bayar:</label>
                <select id="trx-metode" name="metode" class="w-full p-2 border border-border-dark rounded bg-white">
                    <option value="">Semua Metode</option>
                    <option value="Bayar di Kasir" @selected(request('metode') === 'Bayar di Kasir')>Bayar di Kasir</option>
                    <option value="QRIS" @selected(request('metode') === 'QRIS')>QRIS (Midtrans)</option>
                    <option value="Transfer" @selected(request('metode') === 'Transfer')>Transfer / VA (Midtrans)</option>
                </select>
            </div>
            <div class="flex-1 min-w-36">
                <label for="trx-order-status" class="block mb-1 font-semibold">Status Pesanan:</label>
                <select id="trx-order-status" name="order_status" class="w-full p-2 border border-border-dark rounded bg-white">
                    <option value="">Semua Status</option>
                    <option value="baru" @selected(request('order_status') === 'baru')>Menunggu Konfirmasi</option>
                    <option value="dikonfirmasi" @selected(request('order_status') === 'dikonfirmasi')>Dikonfirmasi</option>
                    <option value="diproses" @selected(request('order_status') === 'diproses')>Diproses</option>
                    <option value="siap_disajikan" @selected(request('order_status') === 'siap_disajikan')>Siap Disajikan</option>
                </select>
            </div>
            <div class="flex-1 min-w-36">
                <label for="trx-start" class="block mb-1 font-semibold">Dari Tanggal:</label>
                <input type="date" id="trx-start" name="start_date" value="{{ request('start_date') }}" class="w-full p-2 border border-border-dark rounded">
            </div>
            <div class="flex-1 min-w-36">
                <label for="trx-end" class="block mb-1 font-semibold">Sampai Tanggal:</label>
                <input type="date" id="trx-end" name="end_date" value="{{ request('end_date') }}" class="w-full p-2 border border-border-dark rounded">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="bg-success text-white py-2 px-4 rounded-md font-bold hover:bg-green-700 transition cursor-pointer border-none"><i class="fa-solid fa-filter"></i> Filter</button>
                <a href="{{ route('kasir.transaksi.index', ['tab' => $tab]) }}" class="bg-slate-200 text-text-dark py-2 px-4 rounded-md font-bold hover:bg-slate-300 transition no-underline">Reset</a>
            </div>
        </form>
    </div>

    @php
        $orderStatusLabels = [
            'baru' => ['label' => 'Menunggu Konfirmasi', 'class' => 'bg-amber-100 text-amber-800'],
            'dikonfirmasi' => ['label' => 'Dikonfirmasi', 'class' => 'bg-sky-100 text-sky-800'],
            'diproses' => ['label' => 'Diproses', 'class' => 'bg-blue-100 text-blue-800'],
            'siap_disajikan' => ['label' => 'Siap Disajikan', 'class' => 'bg-indigo-100 text-indigo-800'],
            'selesai' => ['label' => 'Selesai', 'class' => 'bg-green-50 text-green-800'],
            'ditolak' => ['label' => 'Ditolak', 'class' => 'bg-red-50 text-red-800'],
        ];
    @endphp

    <!-- Tabel Gabungan Transaksi & Riwayat -->
    <div class="bg-white p-5 rounded-lg shadow-sm overflow-x-auto">
        <table class="w-full border-collapse text-left text-sm">
            <thead>
                <tr>
                    <th class="bg-primary-brown text-white py-3 px-4">Waktu &amp; Invoice</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Meja &amp; Pelanggan</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Produk Dipesan</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Metode &amp; Nominal</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Status</th>
                    <th class="bg-primary-brown text-white py-3 px-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $t)
                    @php
                        $oInfo = $orderStatusLabels[$t->order_status] ?? ['label' => ucfirst($t->order_status), 'class' => 'bg-gray-100 text-gray-800'];
                    @endphp
                    <tr class="hover:bg-gray-50 align-middle">
                        <td class="py-3.5 px-4 border-b border-border-light whitespace-nowrap">
                            <div class="font-extrabold text-[#4a3728] tracking-wide">Kode: {{ $t->short_code }}</div>
                            <div class="text-[11px] text-text-muted font-mono">{{ $t->invoice_number }}</div>
                            <div class="text-xs text-text-muted mt-0.5">{{ $t->formatted_date }}</div>
                        </td>
                        <td class="py-3.5 px-4 border-b border-border-light whitespace-nowrap">
                            <div>@include('kasir.partials.order-type', ['t' => $t])</div>
                            <div class="text-xs text-text-muted mt-0.5">{{ $t->customer_name }}</div>
                        </td>
                        <td class="py-3.5 px-4 border-b border-border-light min-w-[190px]">
                            @if($t->details->count() > 0)
                                <div class="text-xs space-y-0.5">
                                    @foreach($t->details->take(2) as $d)
                                        <div><strong>{{ $d->qty }}x</strong> {{ $d->product->nama ?? 'Produk' }}</div>
                                    @endforeach
                                    @if($t->details->count() > 2)
                                        <div class="text-primary-brown font-semibold">+{{ $t->details->count() - 2 }} item lainnya</div>
                                    @endif
                                </div>
                            @else
                                <span class="text-xs text-text-light">-</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 border-b border-border-light whitespace-nowrap">
                            <div class="font-bold text-dark-brown">Rp {{ number_format($t->total_amount, 0, ',', '.') }}</div>
                            <div class="text-xs text-text-muted">{{ $t->payment_method ?? '-' }}</div>
                        </td>
                        <td class="py-3.5 px-4 border-b border-border-light whitespace-nowrap">
                            <div class="flex flex-col gap-1 items-start">
                                @if($t->payment_status === 'success')
                                    <span class="py-0.5 px-2.5 rounded-full text-xs font-bold bg-green-50 text-green-800 inline-flex items-center gap-1">
                                        <i class="fa-solid fa-circle-check"></i> Lunas
                                    </span>
                                @elseif($t->payment_status === 'failed' || $t->order_status === 'ditolak')
                                    <span class="py-0.5 px-2.5 rounded-full text-xs font-bold bg-red-50 text-red-800 inline-flex items-center gap-1">
                                        <i class="fa-solid fa-circle-xmark"></i> Ditolak
                                    </span>
                                @else
                                    <span class="py-0.5 px-2.5 rounded-full text-xs font-bold bg-orange-100 text-orange-800 inline-flex items-center gap-1">
                                        <i class="fa-solid fa-clock"></i> Belum Dibayar
                                    </span>
                                @endif
                                <span class="py-0.5 px-2 rounded-full text-[11px] font-semibold {{ $oInfo['class'] }}">
                                    Pesanan: {{ $oInfo['label'] }}
                                </span>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 border-b border-border-light whitespace-nowrap">
                            <div class="flex items-center gap-1.5">
                                @if($t->payment_status === 'pending' && $t->order_status !== 'ditolak')
                                    <form action="{{ route('kasir.transaksi.verify', $t->id) }}" method="POST" class="inline" onsubmit="if(this.dataset.submitting==='1')return false; if(!confirm('{{ $t->payment_method === 'Bayar di Kasir' ? 'Terima pembayaran Kode ' . $t->short_code . ' sebesar Rp ' . number_format($t->total_amount, 0, ',', '.') . '? Status otomatis menjadi Lunas & Diproses.' : 'Verifikasi pembayaran ' . $t->invoice_number . ' sebesar Rp ' . number_format($t->total_amount, 0, ',', '.') . ' sebagai Lunas?' }}'))return false; this.dataset.submitting='1'; return true;">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="bg-success text-white border-none py-1.5 px-3 rounded font-bold text-xs cursor-pointer hover:bg-green-700 transition">
                                            <i class="fa-solid fa-check"></i> {{ $t->payment_method === 'Bayar di Kasir' ? 'Terima Pembayaran' : 'Verifikasi' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('kasir.transaksi.reject', $t->id) }}" method="POST" class="inline" onsubmit="if(this.dataset.submitting==='1')return false; if(!confirm('Batalkan transaksi Kode {{ $t->short_code }} ({{ $t->invoice_number }}) dan kembalikan stok produk?'))return false; this.dataset.submitting='1'; return true;">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="bg-danger text-white border-none py-1.5 px-2.5 rounded font-bold text-xs cursor-pointer hover:bg-red-700 transition" title="Batalkan Pesanan">
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>
                                    </form>
                                @endif

                                <a href="{{ route('kasir.transaksi.show', $t->id) }}" class="bg-primary-brown text-white py-1.5 px-3 rounded font-bold text-xs no-underline hover:bg-dark-brown transition" title="Lihat Detail">
                                    <i class="fa-solid fa-eye"></i> Detail
                                </a>

                                @if($t->payment_status === 'success')
                                    <a href="{{ route('kasir.cetak', $t->id) }}" target="_blank" class="bg-btn-navy text-white py-1.5 px-2.5 rounded font-bold text-xs no-underline hover:bg-btn-navy-hover transition" title="Cetak Struk">
                                        <i class="fa-solid fa-print"></i>
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-text-light p-8">Belum ada data transaksi atau riwayat pesanan yang sesuai.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $transactions->links('vendor.pagination.admin') }}
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const activeTab = @json($tab);
        const badges = document.querySelectorAll('.trx-tab-unread');

        badges.forEach(badge => {
            const key = badge.dataset.tabKey;
            const current = parseInt(badge.dataset.currentCount || '0', 10);
            const storageKey = 'alfazza_kasir_trx_seen_' + key;
            const storedRaw = localStorage.getItem(storageKey);

            // Jika belum pernah tercatat atau sedang membuka tab ini, tandai semua sebagai sudah dibaca
            if (storedRaw === null || activeTab === key) {
                localStorage.setItem(storageKey, String(current));
                badge.classList.add('hidden');
                return;
            }

            let seen = parseInt(storedRaw, 10);
            if (isNaN(seen) || current < seen) {
                seen = current;
                localStorage.setItem(storageKey, String(seen));
            }

            const unread = current - seen;
            if (unread > 0) {
                badge.textContent = unread;
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }
        });

        document.querySelectorAll('a[data-trx-tab]').forEach(link => {
            link.addEventListener('click', function () {
                const key = this.dataset.trxTab;
                const badge = this.querySelector('.trx-tab-unread');
                if (badge) {
                    localStorage.setItem('alfazza_kasir_trx_seen_' + key, badge.dataset.currentCount || '0');
                    badge.classList.add('hidden');
                }
            });
        });
    });
</script>
@endpush
