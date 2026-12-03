@extends('layouts.main')

@section('content')
    <div class="max-w-6xl my-10 mx-auto px-5 flex flex-col lg:flex-row gap-8 items-start">
        <div class="flex-2 bg-white p-8 rounded-lg shadow-[0_2px_10px_rgba(0,0,0,0.05)] w-full">
            <h2 class="text-primary-brown border-b-2 border-border-light pb-2.5 mb-5 mt-0 font-bold text-2xl">Informasi Pemesan</h2>
            <form id="checkoutForm" class="text-sm">
                
                <div class="flex gap-4 mb-6 flex-wrap text-sm">
                    <div class="flex-1 min-w-48 mb-4">
                        <label class="block mb-1.5 font-medium text-sm">Nama Pemesan *</label>
                        <input type="text" id="nama" required placeholder="Masukkan nama lengkap" class="form-input">
                    </div>
                    
                    <div class="flex-1 min-w-48 mb-4">
                        <label class="block mb-1.5 font-medium text-sm">Email *</label>
                        <input type="email" id="email" required placeholder="Masukkan email aktif" class="form-input">
                    </div>
                    
                    <div class="flex-1 min-w-48 mb-4">
                        <label class="block mb-1.5 font-medium text-sm">No. WhatsApp *</label>
                        <input type="tel" id="nohp" required placeholder="Contoh: 081234567890" class="form-input" maxlength="13" oninput="updateCharCount('nohp', 13)">
                        <div class="text-right text-xs text-gray-400 mt-1"><span id="nohp-count">0</span>/13</div>
                    </div>
                </div>

                <h2 class="text-primary-brown border-b-2 border-border-light pb-2.5 mb-5 mt-8 font-bold text-2xl">Informasi Pengiriman</h2>
                
                <div class="mb-5">
                    <label class="block mb-1.5 font-medium text-sm">Tanggal Pengiriman *</label>
                    <input type="date" id="tanggal_kirim" required min="{{ date('Y-m-d') }}" class="form-input" onchange="checkSameDayBanner()">
                    <div id="sameday-banner" class="hidden mt-2.5 flex items-center gap-2.5 bg-orange-50 border border-orange-200 text-orange-700 p-3 rounded-lg text-xs font-semibold">
                        <i class="fa-solid fa-bolt text-base text-orange-500"></i>
                        <span><strong>Pengiriman Same-Day Aktif!</strong> Anda dapat melacak posisi kurir secara real-time di peta setelah pesanan dikirim.</span>
                    </div>
                </div>
                
                <div class="mb-6">
                    <label class="block mb-1.5 font-medium text-sm">Detail Alamat Pengiriman *</label>
                    <textarea id="alamat" rows="4" required maxlength="300" placeholder="Isi dengan detail tambahan seperti nomor rumah, blok, nama gedung, patokan, dll." class="form-input" oninput="updateCharCount('alamat', 300)"></textarea>
                    <div class="text-right text-xs text-gray-400 mt-1"><span id="alamat-count">0</span>/300 karakter</div>
                </div>

                <!-- Optional Pin Lokasi Peta untuk Akurasi Kurir Same-Day -->
                <div class="mb-6">
                    <div class="flex flex-wrap justify-between items-center gap-2 mb-2">
                        <label class="font-medium text-sm m-0">
                            <i class="fa-solid fa-map-pin text-danger"></i> Pin Titik Pengiriman di Peta <span class="text-xs text-text-light font-normal">(Opsional — disarankan untuk Same-Day)</span>
                        </label>
                        <button type="button" onclick="useMyCurrentLocation()" class="bg-bg-cream hover:bg-border-cream text-dark-brown border border-border-medium px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer transition">
                            <i class="fa-solid fa-location-crosshairs"></i> Gunakan Lokasi Saya
                        </button>
                    </div>
                    <div id="checkout-pin-map" class="w-full h-56 rounded-xl border border-border-medium overflow-hidden z-10"></div>
                    <input type="hidden" id="destination_lat" value="">
                    <input type="hidden" id="destination_lng" value="">
                    <div id="pin-status-text" class="text-xs text-text-light mt-1.5">Klik atau geser pin merah di peta untuk menandai titik pengiriman Anda.</div>
                </div>

                <div class="flex items-center gap-2.5 bg-green-100 p-4 rounded-lg text-success mt-5">
                    <i class="fa-solid fa-shield-halved text-2xl"></i>
                    <p class="m-0 text-sm leading-normal">Pembayaran diproses secara aman dan otomatis melalui Midtrans. <strong>Invoice akan dikirimkan ke Email Anda.</strong></p>
                </div>

                <div class="flex items-center gap-2.5 bg-yellow-100 p-4 rounded-lg text-warning-dark mt-4">
                    <i class="fa-solid fa-triangle-exclamation text-2xl"></i>
                    <p class="m-0 text-sm leading-normal"><strong>Peringatan:</strong> Mohon pastikan memilih metode pembayaran yang tepat. Metode pembayaran tidak dapat diubah setelah Anda melanjutkan ke halaman Midtrans.</p>
                </div>
                
            </form>
        </div>

        <div class="flex-1 sticky top-5 w-full">
            <div class="bg-white rounded-lg overflow-hidden shadow-[0_2px_10px_rgba(0,0,0,0.05)] mb-5">
                <div class="bg-primary-brown text-white p-4">
                    <h3 class="m-0 text-lg font-bold">Ringkasan Pesanan</h3>
                </div>
                
                <div class="p-5 border-b border-dashed border-border-light" id="checkout-order-list">
                    </div>

                <div class="p-5">
                    <div class="flex justify-between mb-2.5 text-sm">
                        <span>Total Harga</span>
                        <span id="checkout-subtotal">Rp 0</span>
                    </div>
                    <div class="flex justify-between text-lg font-bold text-dark-brown mt-4 border-t-2 border-border-light pt-4">
                        <span>Total Bayar</span>
                        <span id="checkout-grandtotal">Rp 0</span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg overflow-hidden shadow-[0_2px_10px_rgba(0,0,0,0.05)] mb-5">
                <div class="bg-primary-brown text-white p-4">
                    <h3 class="m-0 text-lg font-bold">Catatan</h3>
                </div>
                <textarea id="catatan" rows="3" maxlength="200" placeholder="Tulis catatan pesanan (Opsional)" class="w-full border-none p-5 resize-none outline-none font-inherit" oninput="updateCharCount('catatan', 200)"></textarea>
                <div class="text-right text-xs text-gray-400 px-5 pb-3"><span id="catatan-count">0</span>/200 karakter</div>
            </div>

            <button type="button" class="w-full bg-btn-navy text-white p-4 border-none rounded-lg text-lg font-bold cursor-pointer transition-colors duration-300 hover:bg-btn-navy-hover flex justify-center items-center gap-2.5 shadow-[0_4px_6px_rgba(0,0,0,0.1)] mt-5" onclick="payNow()">
                <i class="fa-solid fa-credit-card"></i> PESAN & BAYAR SEKARANG
            </button>
        </div>
    </div>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://app{{ config('midtrans.is_production') ? '' : '.sandbox' }}.midtrans.com/snap/snap.js" data-client-key="{{ config('midtrans.client_key') }}"></script>
    <script>
        let checkoutMap = null;
        let checkoutPin = null;

        function checkSameDayBanner() {
            const val = document.getElementById('tanggal_kirim')?.value;
            const today = "{{ date('Y-m-d') }}";
            const banner = document.getElementById('sameday-banner');
            if (!banner) return;
            if (val === today) {
                banner.classList.remove('hidden');
            } else {
                banner.classList.add('hidden');
            }
        }

        function setCheckoutPin(lat, lng) {
            document.getElementById('destination_lat').value = lat.toFixed(7);
            document.getElementById('destination_lng').value = lng.toFixed(7);
            document.getElementById('pin-status-text').innerHTML = `<span class="text-success font-semibold"><i class="fa-solid fa-circle-check"></i> Titik pengiriman ditandai (${lat.toFixed(5)}, ${lng.toFixed(5)})</span>`;
            if (checkoutPin) {
                checkoutPin.setLatLng([lat, lng]);
            } else if (checkoutMap) {
                checkoutPin = L.marker([lat, lng], { draggable: true }).addTo(checkoutMap);
                checkoutPin.on('dragend', () => {
                    const p = checkoutPin.getLatLng();
                    setCheckoutPin(p.lat, p.lng);
                });
            }
        }

        function useMyCurrentLocation() {
            if (!navigator.geolocation) {
                Swal.fire({ icon: 'warning', text: 'Browser Anda tidak mendukung fitur lokasi GPS.' });
                return;
            }
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    setCheckoutPin(pos.coords.latitude, pos.coords.longitude);
                    if (checkoutMap) checkoutMap.setView([pos.coords.latitude, pos.coords.longitude], 16);
                },
                () => {
                    Swal.fire({ icon: 'info', text: 'Izin lokasi ditolak. Anda bisa klik langsung di peta untuk menandai alamat.' });
                }
            );
        }

        document.addEventListener("DOMContentLoaded", function() {
            if (typeof renderCheckoutSummary === "function") {
                renderCheckoutSummary();
            }
            checkSameDayBanner();

            const mapEl = document.getElementById('checkout-pin-map');
            if (mapEl && typeof L !== 'undefined') {
                const storePos = [-6.9484908, 107.7289165];
                checkoutMap = L.map('checkout-pin-map').setView(storePos, 14);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap'
                }).addTo(checkoutMap);

                L.circleMarker(storePos, { radius: 8, color: '#4a3b32', fillColor: '#BDA28F', fillOpacity: 0.9 })
                    .addTo(checkoutMap).bindPopup('<strong>Al-Fazza Bakery</strong>');

                checkoutMap.on('click', (e) => {
                    setCheckoutPin(e.latlng.lat, e.latlng.lng);
                });
            }
        });
        const noHpInput = document.getElementById('nohp');

        if (noHpInput) {
            // Event 'input' berjalan setiap kali ada karakter yang diketik
            noHpInput.addEventListener("input", function (e) {
                // Hapus SEMUA karakter selain angka (0-9) secara instan
                this.value = this.value.replace(/[^0-9]/g, '');
            });
        }
    </script>
@endsection