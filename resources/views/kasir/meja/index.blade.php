@extends('layouts.kasir')

@section('title', 'Manajemen Meja & QR')

@section('content')
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div>
            <h1 class="text-xl lg:text-3xl font-bold m-0 mb-1.5"><i class="fa-solid fa-chair text-primary-brown mr-1.5"></i> Manajemen Meja &amp; QR Code</h1>
            <p class="m-0 text-text-muted">Kelola daftar meja pelanggan, pantau status pemakaian meja, serta lihat, salin, dan unduh QR Code unik setiap meja.</p>
        </div>
        <button type="button" onclick="openTableFormModal()" class="bg-success text-white py-2.5 px-5 rounded-lg font-bold hover:bg-green-700 transition cursor-pointer border-none text-sm whitespace-nowrap">
            <i class="fa-solid fa-plus"></i> Tambah Meja Baru
        </button>
    </div>

    @if(session('success'))
        <div class="bg-green-50 border-l-4 border-l-success text-green-800 py-3.5 px-5 rounded-lg mb-5 font-semibold flex items-center gap-2.5">
            <i class="fa-solid fa-circle-check text-lg"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error') || $errors->any())
        <div class="bg-bg-danger-light border-l-4 border-l-danger text-text-danger-dark py-3.5 px-5 rounded-lg mb-5 font-semibold">
            <i class="fa-solid fa-triangle-exclamation mr-1.5"></i>
            {{ session('error') ?? $errors->first() }}
        </div>
    @endif

    <!-- Ringkasan Status Meja -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 lg:gap-5 mb-6">
        <div class="bg-white p-4 rounded-lg shadow-sm border-l-[5px] border-l-primary-brown">
            <div class="text-sm font-bold text-text-medium mb-1"><i class="fa-solid fa-chair text-primary-brown"></i> Total Meja</div>
            <div class="text-2xl font-bold text-dark-brown">{{ $totalMeja }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow-sm border-l-[5px] border-l-success">
            <div class="text-sm font-bold text-text-medium mb-1"><i class="fa-solid fa-circle-check text-success"></i> Tersedia (Kosong)</div>
            <div class="text-2xl font-bold text-success">{{ $mejaTersedia }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow-sm border-l-[5px] border-l-warning">
            <div class="text-sm font-bold text-text-medium mb-1"><i class="fa-solid fa-users text-warning"></i> Sedang Digunakan</div>
            <div class="text-2xl font-bold text-warning">{{ $mejaDigunakan }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow-sm border-l-[5px] border-l-danger">
            <div class="text-sm font-bold text-text-medium mb-1"><i class="fa-solid fa-ban text-danger"></i> Nonaktif</div>
            <div class="text-2xl font-bold text-danger">{{ $mejaNonaktif }}</div>
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <div class="bg-white p-5 rounded-lg mb-6 shadow-sm">
        <form action="{{ route('kasir.meja.index') }}" method="GET" class="flex gap-3.5 items-end flex-wrap text-sm">
            <div class="flex-1 min-w-52">
                <label for="meja-search" class="block mb-1 font-semibold">Cari Nomor Meja / Lokasi:</label>
                <input type="search" id="meja-search" name="search" value="{{ request('search') }}" placeholder="Contoh: Meja-01 / Indoor..." class="w-full p-2 border border-border-dark rounded">
            </div>
            <div class="flex-1 min-w-44">
                <label for="meja-status" class="block mb-1 font-semibold">Filter Status Meja:</label>
                <select id="meja-status" name="status" class="w-full p-2 border border-border-dark rounded bg-white">
                    <option value="">Semua Status</option>
                    <option value="tersedia" @selected(request('status') === 'tersedia')>Tersedia</option>
                    <option value="digunakan" @selected(request('status') === 'digunakan')>Sedang Digunakan</option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="bg-success text-white py-2 px-4 rounded-md font-bold hover:bg-green-700 transition cursor-pointer border-none"><i class="fa-solid fa-filter"></i> Filter</button>
                <a href="{{ route('kasir.meja.index') }}" class="bg-slate-200 text-text-dark py-2 px-4 rounded-md font-bold hover:bg-slate-300 transition no-underline">Reset</a>
            </div>
        </form>
    </div>

    <!-- Grid Kartu Meja & QR -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        @forelse($tables as $table)
            @php
                $orderUrl = route('order.table', ['meja' => $table->slug]);
                $isInUse = $table->status !== 'nonaktif' && ($table->status === 'terisi' || $table->active_orders_count > 0);
                $tipePesanan = $table->tipe_pesanan ?: 'qr';
                $isNonQr = $tipePesanan === 'non_qr';
            @endphp
            <div class="bg-white rounded-xl shadow-sm border border-border-light p-5 flex flex-col justify-between transition hover:shadow-md">
                <div>
                    <div class="flex justify-between items-start gap-2 mb-3">
                        <div>
                            <h3 class="text-lg font-bold text-dark-brown m-0">{{ $table->nomor_meja }}</h3>
                            <p class="text-xs text-text-muted m-0 mt-0.5">
                                <i class="fa-solid fa-location-dot text-primary-brown"></i> {{ $table->lokasi ?: 'Area Utama' }}
                                &bull; <i class="fa-solid fa-user-group text-primary-brown"></i> {{ $table->kapasitas }} Kursi
                            </p>
                        </div>

                        @if($table->status === 'nonaktif')
                            <span class="py-1 px-2.5 rounded-full text-xs font-bold bg-red-50 text-red-800 whitespace-nowrap">
                                <i class="fa-solid fa-ban"></i> Nonaktif
                            </span>
                        @elseif($isInUse)
                            <span class="py-1 px-2.5 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200 whitespace-nowrap">
                                <i class="fa-solid fa-utensils"></i> Digunakan
                            </span>
                        @else
                            <span class="py-1 px-2.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 whitespace-nowrap">
                                <i class="fa-solid fa-check"></i> Tersedia
                            </span>
                        @endif
                    </div>

                    <!-- Status Pesanan QR / non QR & Tombol Kosongkan Meja (hanya muncul saat meja digunakan) -->
                    @if($isInUse)
                        @php
                            $activeTx = \App\Models\Transaction::where('table_number', $table->nomor_meja)
                                ->whereNotIn('order_status', ['selesai', 'ditolak'])
                                ->latest('id')
                                ->first();
                            $activeIsNonQr = $activeTx ? ($activeTx->order_type === 'kasir') : $isNonQr;
                            $orderStatusLabels = [
                                'baru' => 'Pesanan Masuk',
                                'dikonfirmasi' => 'Dikonfirmasi',
                                'diproses' => 'Sedang Diproses',
                                'siap_disajikan' => 'Siap Disajikan',
                            ];
                            $activeStatusText = $activeTx
                                ? ($orderStatusLabels[$activeTx->order_status] ?? ucfirst($activeTx->order_status))
                                : 'Sedang Digunakan';
                        @endphp
                        <div class="bg-[#fbf7f2] border border-border-cream rounded-xl p-3 mb-3 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="py-0.5 px-2.5 rounded-full text-xs font-bold inline-flex items-center gap-1.5 whitespace-nowrap {{ $activeIsNonQr ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-[#4a3728] text-[#f3dcc4]' }}">
                                    <i class="fa-solid {{ $activeIsNonQr ? 'fa-cash-register' : 'fa-qrcode' }} text-[11px]"></i>
                                    {{ $activeIsNonQr ? 'Pesanan non QR' : 'Pesanan QR' }}
                                </span>
                                <span class="text-[11px] font-bold text-primary-brown whitespace-nowrap">
                                    {{ $activeStatusText }}
                                </span>
                            </div>
                            <form action="{{ route('kasir.meja.release', $table->id) }}" method="POST" class="m-0"
                                  @if($table->active_orders_count > 0)
                                      onsubmit="return confirm('Meja {{ $table->nomor_meja }} masih memiliki pesanan aktif. Kosongkan meja sekarang? (Pesanan lunas akan ditandai Selesai, pesanan belum bayar akan dibatalkan)')"
                                  @endif>
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="w-full py-2 px-3 rounded-lg text-xs font-bold bg-white hover:bg-emerald-50 text-emerald-700 border border-emerald-200 hover:border-emerald-300 cursor-pointer transition inline-flex items-center justify-center gap-1.5 shadow-2xs">
                                    <i class="fa-solid fa-rotate-left"></i> Kosongkan Meja
                                </button>
                            </form>
                        </div>
                    @endif

                    @if($table->catatan && trim($table->catatan) !== 'Meja utama QR Self-Ordering')
                        <p class="text-xs text-text-medium bg-bg-cream px-3 py-2 rounded-lg mb-3 m-0">{{ $table->catatan }}</p>
                    @endif

                    <!-- Area Pratinjau QR Code -->
                    <div class="bg-bg-cream border border-dashed border-primary-brown rounded-lg p-4 text-center mb-4">
                        <canvas id="qr-canvas-{{ $table->id }}"
                                class="qr-table-canvas mx-auto bg-white p-2 rounded-lg border border-border-light shadow-xs cursor-pointer"
                                data-url="{{ $orderUrl }}"
                                data-label="{{ $table->nomor_meja }}"
                                onclick="openQrPreviewModal(@js($table->nomor_meja), @js($orderUrl))"></canvas>
                        <div class="mt-2 text-xs text-text-muted break-all">
                            <a href="{{ $orderUrl }}" target="_blank" class="text-dark-brown font-semibold hover:underline no-underline">
                                <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i> {{ $orderUrl }}
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Tombol Aksi QR & Edit Meja -->
                <div class="grid grid-cols-2 gap-2 pt-2 border-t border-border-light text-xs">
                    <button type="button" onclick="openQrPreviewModal(@js($table->nomor_meja), @js($orderUrl))" class="bg-bg-light border border-border-dark text-dark-brown py-2 px-3 rounded-lg font-bold cursor-pointer hover:bg-gray-200 transition">
                        <i class="fa-solid fa-expand"></i> Lihat QR
                    </button>
                    <button type="button" onclick="copyQrLink(@js($orderUrl), this)" class="bg-bg-light border border-border-dark text-dark-brown py-2 px-3 rounded-lg font-bold cursor-pointer hover:bg-gray-200 transition">
                        <i class="fa-regular fa-copy"></i> Salin Link
                    </button>
                    <button type="button" onclick="downloadTableQrPng(@js($table->nomor_meja), @js($table->slug), @js($orderUrl))" class="bg-btn-navy text-white border-none py-2 px-3 rounded-lg font-bold cursor-pointer hover:bg-btn-navy-hover transition">
                        <i class="fa-solid fa-download"></i> Unduh QR
                    </button>
                    <button type="button"
                            onclick="openTableFormModal(@js($table))"
                            class="bg-primary-brown text-white border-none py-2 px-3 rounded-lg font-bold cursor-pointer hover:bg-dark-brown transition">
                        <i class="fa-solid fa-pen"></i> Ubah Meja
                    </button>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white p-8 rounded-lg text-center text-text-light shadow-sm">
                Tidak ada data meja yang sesuai dengan filter.
            </div>
        @endforelse
    </div>

    <!-- Modal Tambah / Ubah Meja -->
    <div id="table-form-modal" class="hidden fixed inset-0 bg-black/60 z-[2000] justify-center items-center p-4">
        <div class="bg-white p-6 rounded-xl w-full max-w-lg shadow-xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center border-b border-border-light pb-3 mb-4">
                <h3 id="table-modal-title" class="m-0 text-lg font-bold text-dark-brown">Tambah Meja Baru</h3>
                <button type="button" onclick="closeTableFormModal()" class="bg-transparent border-none text-xl cursor-pointer text-text-muted hover:text-dark-brown">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="table-form" action="{{ route('kasir.meja.store') }}" method="POST">
                @csrf
                <input type="hidden" name="_method" id="table-form-method" value="POST">

                <div class="space-y-4 text-sm">
                    <div>
                        <label for="f-nomor-meja" class="block font-semibold mb-1">Nomor / Kode Meja *</label>
                        <input type="text" id="f-nomor-meja" name="nomor_meja" class="form-input" placeholder="Contoh: Meja-02" required>
                        <small class="text-xs text-text-muted">Akan otomatis membentuk URL pemesanan unik (contoh: <code>/order/meja-02</code>).</small>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="f-kapasitas" class="block font-semibold mb-1">Kapasitas Kursi *</label>
                            <input type="number" id="f-kapasitas" name="kapasitas" min="1" max="50" value="4" class="form-input" required>
                        </div>
                        <div>
                            <label for="f-status" class="block font-semibold mb-1">Status Meja *</label>
                            <select id="f-status" name="status" class="form-input bg-white" required>
                                <option value="tersedia">Tersedia</option>
                                <option value="terisi">Sedang Digunakan (Terisi)</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="f-tipe-pesanan" class="block font-semibold mb-1">Label Tipe Pesanan *</label>
                        <select id="f-tipe-pesanan" name="tipe_pesanan" class="form-input bg-white" required>
                            <option value="qr">Pesanan QR</option>
                            <option value="non_qr">Pesanan non QR</option>
                        </select>
                    </div>

                    <div>
                        <label for="f-lokasi" class="block font-semibold mb-1">Area / Lokasi</label>
                        <input type="text" id="f-lokasi" name="lokasi" class="form-input" placeholder="Contoh: Area Indoor / Teras Depan" value="Area Utama">
                    </div>

                    <div>
                        <label for="f-catatan" class="block font-semibold mb-1">Catatan (Opsional)</label>
                        <input type="text" id="f-catatan" name="catatan" maxlength="255" class="form-input" placeholder="Contoh: Dekat jendela / stopkontak">
                    </div>
                </div>

                <div class="flex justify-end gap-2.5 mt-6 pt-4 border-t border-border-light">
                    <button type="button" onclick="closeTableFormModal()" class="bg-gray-400 text-white border-none py-2.5 px-5 rounded-lg font-bold cursor-pointer hover:bg-gray-500 transition">Batal</button>
                    <button type="submit" class="bg-primary-brown text-white border-none py-2.5 px-5 rounded-lg font-bold cursor-pointer hover:bg-dark-brown transition">
                        <i class="fa-solid fa-floppy-disk mr-1"></i> Simpan Meja
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Lihat Detail QR Code -->
    <div id="qr-preview-modal" class="hidden fixed inset-0 bg-black/60 z-[2000] justify-center items-center p-4">
        <div class="bg-white p-6 rounded-xl w-full max-w-md shadow-xl text-center">
            <div class="flex justify-between items-center border-b border-border-light pb-3 mb-4">
                <h3 id="qr-preview-title" class="m-0 text-lg font-bold text-dark-brown">QR Code Meja</h3>
                <button type="button" onclick="closeQrPreviewModal()" class="bg-transparent border-none text-xl cursor-pointer text-text-muted hover:text-dark-brown">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="bg-bg-cream border border-border-cream rounded-xl p-5 mb-4">
                <div class="text-xs font-bold tracking-wider text-primary-brown uppercase mb-1">AL-FAZZA BAKERY</div>
                <div id="qr-preview-subtitle" class="text-xl font-bold text-dark-brown mb-3">Meja-01</div>
                <canvas id="qr-modal-canvas" class="mx-auto bg-white p-3 rounded-lg border border-border-light shadow-xs"></canvas>
                <p class="text-xs text-text-muted mt-3 mb-1">Scan QR untuk membuka halaman pemesanan:</p>
                <code id="qr-preview-url" class="text-xs bg-white px-2.5 py-1 rounded border border-border-medium text-dark-brown break-all inline-block"></code>
            </div>

            <div class="flex flex-wrap justify-center gap-2">
                <button type="button" id="qr-modal-copy-img-btn" onclick="copyModalQrImage()" class="bg-bg-light border border-border-dark text-dark-brown py-2 px-4 rounded-lg font-bold text-xs cursor-pointer hover:bg-gray-200 transition">
                    <i class="fa-regular fa-copy"></i> Salin QR / Link
                </button>
                <button type="button" id="qr-modal-download-btn" class="bg-btn-navy text-white border-none py-2 px-4 rounded-lg font-bold text-xs cursor-pointer hover:bg-btn-navy-hover transition">
                    <i class="fa-solid fa-download"></i> Unduh PNG
                </button>
                <a id="qr-modal-open-link" href="#" target="_blank" class="bg-primary-brown text-white py-2 px-4 rounded-lg font-bold text-xs no-underline hover:bg-dark-brown transition">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i> Buka Halaman
                </a>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
<script>
    let currentPreviewLabel = '';
    let currentPreviewUrl = '';

    function drawQrToCanvas(canvas, text, cellSize = 4, margin = 8) {
        if (!canvas || typeof qrcode === 'undefined') return;
        const qr = qrcode(0, 'M');
        qr.addData(text);
        qr.make();

        const count = qr.getModuleCount();
        const size = count * cellSize + margin * 2;
        canvas.width = size;
        canvas.height = size;

        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, size, size);

        ctx.fillStyle = '#4a3b32';
        for (let r = 0; r < count; r++) {
            for (let c = 0; c < count; c++) {
                if (qr.isDark(r, c)) {
                    ctx.fillRect(margin + c * cellSize, margin + r * cellSize, cellSize, cellSize);
                }
            }
        }
    }

    function buildPrintableQrCanvas(label, url) {
        const qr = qrcode(0, 'H');
        qr.addData(url);
        qr.make();

        const count = qr.getModuleCount();
        const cellSize = 8;
        const qrSize = count * cellSize;
        const padX = 48;
        const headerH = 95;
        const footerH = 75;
        const width = qrSize + padX * 2;
        const height = headerH + qrSize + footerH;

        const out = document.createElement('canvas');
        out.width = width;
        out.height = height;
        const ctx = out.getContext('2d');

        ctx.fillStyle = '#fdfaf6';
        ctx.fillRect(0, 0, width, height);

        ctx.strokeStyle = '#BDA28F';
        ctx.lineWidth = 4;
        ctx.strokeRect(8, 8, width - 16, height - 16);

        ctx.fillStyle = '#4a3b32';
        ctx.font = 'bold 20px sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText('AL-FAZZA BAKERY', width / 2, 42);

        ctx.fillStyle = '#a67c52';
        ctx.font = 'bold 26px sans-serif';
        ctx.fillText(label, width / 2, 76);

        ctx.fillStyle = '#ffffff';
        ctx.fillRect(padX - 10, headerH - 10, qrSize + 20, qrSize + 20);

        ctx.fillStyle = '#4a3b32';
        for (let r = 0; r < count; r++) {
            for (let c = 0; c < count; c++) {
                if (qr.isDark(r, c)) {
                    ctx.fillRect(padX + c * cellSize, headerH + r * cellSize, cellSize, cellSize);
                }
            }
        }

        ctx.fillStyle = '#333333';
        ctx.font = 'bold 15px sans-serif';
        ctx.fillText('Scan QR untuk Memesan dari Meja', width / 2, headerH + qrSize + 36);

        ctx.fillStyle = '#777777';
        ctx.font = '12px sans-serif';
        ctx.fillText(url, width / 2, headerH + qrSize + 56);

        return out;
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.qr-table-canvas').forEach(canvas => {
            drawQrToCanvas(canvas, canvas.dataset.url, 3, 6);
        });
    });

    function openQrPreviewModal(label, url) {
        currentPreviewLabel = label;
        currentPreviewUrl = url;
        document.getElementById('qr-preview-title').textContent = 'QR Code ' + label;
        document.getElementById('qr-preview-subtitle').textContent = label;
        document.getElementById('qr-preview-url').textContent = url;
        document.getElementById('qr-modal-open-link').href = url;

        const modalCanvas = document.getElementById('qr-modal-canvas');
        drawQrToCanvas(modalCanvas, url, 6, 12);

        const slug = label.toLowerCase().replace(/[^a-z0-9]+/g, '-');
        document.getElementById('qr-modal-download-btn').onclick = function () {
            downloadTableQrPng(label, slug, url);
        };

        const modal = document.getElementById('qr-preview-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeQrPreviewModal() {
        const modal = document.getElementById('qr-preview-modal');
        modal.classList.remove('flex');
        modal.classList.add('hidden');
    }

    function copyQrLink(url, btnEl) {
        navigator.clipboard?.writeText(url);
        const original = btnEl.innerHTML;
        btnEl.innerHTML = '<i class="fa-solid fa-check text-success"></i> Tersalin!';
        setTimeout(() => { btnEl.innerHTML = original; }, 1600);
    }

    async function copyModalQrImage() {
        try {
            if (navigator.clipboard && window.ClipboardItem) {
                const printable = buildPrintableQrCanvas(currentPreviewLabel, currentPreviewUrl);
                const blob = await new Promise(resolve => printable.toBlob(resolve, 'image/png'));
                await navigator.clipboard.write([new ClipboardItem({ 'image/png': blob })]);
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Gambar QR disalin ke clipboard!', showConfirmButton: false, timer: 1800 });
                return;
            }
        } catch (e) {
            // Fallback salin URL
        }
        await navigator.clipboard?.writeText(currentPreviewUrl);
        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Link QR disalin!', showConfirmButton: false, timer: 1800 });
    }

    function downloadTableQrPng(label, slug, url) {
        if (typeof qrcode === 'undefined') {
            Swal.fire({ icon: 'warning', title: 'QR Belum Termuat', text: 'Pastikan koneksi internet aktif untuk memuat generator QR.' });
            return;
        }
        const printable = buildPrintableQrCanvas(label, url);
        const link = document.createElement('a');
        link.download = `QR-AlFazza-${slug}.png`;
        link.href = printable.toDataURL('image/png');
        link.click();
    }

    function openTableFormModal(table = null) {
        const form = document.getElementById('table-form');
        const methodInput = document.getElementById('table-form-method');
        const title = document.getElementById('table-modal-title');

        if (table) {
            title.textContent = 'Ubah Data ' + table.nomor_meja;
            form.action = `/kasir/meja/${table.id}`;
            methodInput.value = 'PUT';
            document.getElementById('f-nomor-meja').value = table.nomor_meja;
            document.getElementById('f-kapasitas').value = table.kapasitas;
            document.getElementById('f-status').value = table.status;
            document.getElementById('f-tipe-pesanan').value = table.tipe_pesanan || 'qr';
            document.getElementById('f-lokasi').value = table.lokasi || '';
            document.getElementById('f-catatan').value = (table.catatan && table.catatan !== 'Meja utama QR Self-Ordering') ? table.catatan : '';
        } else {
            title.textContent = 'Tambah Meja Baru';
            form.action = @js(route('kasir.meja.store'));
            methodInput.value = 'POST';
            document.getElementById('f-nomor-meja').value = '';
            document.getElementById('f-kapasitas').value = 4;
            document.getElementById('f-status').value = 'tersedia';
            document.getElementById('f-tipe-pesanan').value = 'qr';
            document.getElementById('f-lokasi').value = 'Area Utama';
            document.getElementById('f-catatan').value = '';
        }

        const modal = document.getElementById('table-form-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeTableFormModal() {
        const modal = document.getElementById('table-form-modal');
        modal.classList.remove('flex');
        modal.classList.add('hidden');
    }
</script>
@endpush
