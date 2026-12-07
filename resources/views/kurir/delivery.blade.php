@extends('layouts.kurir')

@section('title', 'Pengantaran ' . $transaction->invoice_number)

@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<div class="mb-5 flex flex-wrap justify-between items-center gap-3">
    <div>
        <a href="{{ route('kurir.dashboard') }}" class="text-primary-brown font-bold text-xs hover:underline inline-flex items-center gap-1 mb-1">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Tugas Saya
        </a>
        <h1 class="text-xl md:text-2xl font-extrabold text-dark-brown m-0">
            Pengantaran {{ $transaction->invoice_number }}
            @if($transaction->is_sameday)
                <span class="ml-1 bg-orange-100 text-orange-700 text-xs px-2 py-0.5 rounded-full"><i class="fa-solid fa-bolt"></i> SAME-DAY</span>
            @endif
        </h1>
    </div>

    <div class="flex flex-wrap gap-2">
        <a href="https://www.google.com/maps/dir/?api=1&destination={{ $defaultDest['lat'] }},{{ $defaultDest['lng'] }}" target="_blank" class="bg-blue-600 hover:bg-blue-700 text-white px-3.5 py-2 rounded-lg text-xs font-bold transition inline-flex items-center gap-1.5">
            <i class="fa-solid fa-diamond-turn-right"></i> Buka Google Maps
        </a>
        <a href="{{ route('tracking.index', ['invoice' => $transaction->invoice_number]) }}" target="_blank" class="bg-white border border-border-medium text-dark-brown px-3.5 py-2 rounded-lg text-xs font-bold transition inline-flex items-center gap-1.5">
            <i class="fa-solid fa-eye"></i> Tampilan Pelanggan
        </a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] gap-5 items-start">
    <!-- Live Map Card -->
    <div class="min-w-0 bg-white rounded-2xl shadow-xs border border-border-cream overflow-hidden">
        <div class="bg-dark-brown text-white p-3.5 sm:p-4 flex flex-wrap justify-between items-center gap-2">
            <div class="text-xs md:text-sm font-bold flex items-center gap-2">
                <i class="fa-solid fa-motorcycle text-yellow-400"></i> Rute Jalan Pengantaran
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" id="btn-gps" onclick="toggleKurirGps()" class="bg-blue-600 hover:bg-blue-700 text-white border-none py-1.5 px-3 rounded-lg text-xs font-bold cursor-pointer transition inline-flex items-center gap-1.5 whitespace-nowrap">
                    <i class="fa-solid fa-satellite-dish"></i> GPS HP Asli
                </button>
                <button type="button" id="btn-sim" onclick="toggleKurirSim()" class="bg-warning hover:bg-orange-600 text-white border-none py-1.5 px-3 rounded-lg text-xs font-bold cursor-pointer transition inline-flex items-center gap-1.5 whitespace-nowrap">
                    <i class="fa-solid fa-play"></i> Simulasi Demo
                </button>
            </div>
        </div>

        <div id="kurir-map" class="w-full h-[300px] sm:h-[360px] lg:h-[420px] z-10"></div>

        <div class="p-3.5 bg-bg-light border-t border-border-light flex flex-wrap justify-between items-center gap-2 text-xs text-text-muted">
            <span>Klik peta / aktifkan GPS untuk kirim posisi live</span>
            <span id="kurir-gps-status" class="font-bold text-primary-brown">Siap mengantar</span>
        </div>
    </div>

    <!-- Action Panel -->
    <div class="min-w-0 bg-white rounded-2xl shadow-xs border border-border-cream p-4 sm:p-5 flex flex-col gap-4">
        <div class="border-b border-border-light pb-3">
            <div class="text-xs font-bold text-text-light uppercase">Penerima</div>
            <div class="text-base font-extrabold text-dark-brown break-words">{{ $transaction->customer_name }}</div>
            <div class="text-xs text-text-muted mt-1 break-words leading-relaxed">{{ $transaction->delivery_address }}</div>
            @if($transaction->customer_phone)
                <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $transaction->customer_phone)) }}" target="_blank" class="mt-2.5 inline-flex items-center gap-1.5 bg-green-50 text-success border border-green-200 px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-green-100 no-underline">
                    <i class="fa-brands fa-whatsapp"></i> Chat WA {{ $transaction->customer_phone }}
                </a>
            @endif
        </div>

        <div>
            <div class="text-xs font-bold text-text-light uppercase mb-1.5">Item Pesanan</div>
            @if($transaction->order_type === 'custom-order')
                <div class="text-xs bg-bg-cream p-3 rounded-lg break-words">{{ $transaction->custom_details }}</div>
            @else
                <ul class="m-0 pl-4 text-xs text-text-dark space-y-1">
                    @foreach($transaction->details as $d)
                        <li class="break-words">{{ $d->product->nama ?? 'Produk' }} <strong>(x{{ $d->qty }})</strong></li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div>
            <label class="block text-xs font-bold text-text-muted mb-1">Catatan ke Pelanggan (Opsional — tekan Enter untuk kirim)</label>
            <input type="text" id="kurir-note" onkeydown="if(event.key==='Enter'){event.preventDefault();sendKurirStatus('dikirim', true);}" placeholder="Contoh: Sudah di depan gerbang" class="form-input w-full text-xs">
        </div>

        <div class="pt-1 space-y-2.5">
            <div id="kurir-distance-lock-hint" class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs text-center font-semibold leading-relaxed">
                <i class="fa-solid fa-location-crosshairs mr-1"></i> Tombol <strong>Pesanan Selesai</strong> muncul otomatis saat posisi GPS kurir tiba di titik lokasi pemesan.
            </div>
            <button type="button" id="btn-complete-delivery" onclick="confirmCompleteDelivery()" class="hidden w-full bg-success hover:bg-green-700 text-white border-none py-3 rounded-xl font-bold text-sm cursor-pointer transition flex items-center justify-center gap-2 shadow-md">
                <i class="fa-solid fa-circle-check"></i> Pesanan Diterima (Selesai)
            </button>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    const KURIR_UPDATE_URL = "{{ route('kurir.delivery.location', $transaction->id) }}";
    const KURIR_CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const STORE = [{{ $storeCoords['lat'] }}, {{ $storeCoords['lng'] }}];
    const DEST = [{{ $defaultDest['lat'] }}, {{ $defaultDest['lng'] }}];

    let curPos = [{{ $transaction->courier_lat ?? $storeCoords['lat'] }}, {{ $transaction->courier_lng ?? $storeCoords['lng'] }}];
    let map, courierMarker, baseRoadLine, passedRoadLine;
    let roadPoints = [];
    let roadDurationS = 0;
    let simTimer = null;
    let gpsWatchId = null;
    const ARRIVAL_RADIUS_METERS = 10;

    function haversineMeters(a, b) {
        const R = 6371000;
        const dLat = (b[0] - a[0]) * Math.PI / 180;
        const dLon = (b[1] - a[1]) * Math.PI / 180;
        const s = Math.sin(dLat / 2) ** 2
            + Math.cos(a[0] * Math.PI / 180) * Math.cos(b[0] * Math.PI / 180) * Math.sin(dLon / 2) ** 2;
        return R * (2 * Math.atan2(Math.sqrt(s), Math.sqrt(1 - s)));
    }

    function syncArrivalButton() {
        const btnComplete = document.getElementById('btn-complete-delivery');
        const hintEl = document.getElementById('kurir-distance-lock-hint');
        if (!btnComplete) return;

        const distM = Math.round(haversineMeters(curPos, DEST));
        const hasArrived = distM <= ARRIVAL_RADIUS_METERS;

        btnComplete.classList.toggle('hidden', !hasArrived);
        if (hintEl) {
            hintEl.classList.toggle('hidden', hasArrived);
            if (!hasArrived) {
                const distLabel = distM >= 1000 ? (distM / 1000).toFixed(2) + ' km' : distM + ' m';
                hintEl.innerHTML = `<i class="fa-solid fa-location-crosshairs mr-1"></i> Jarak ke titik pemesan: <strong>${distLabel}</strong> — tiba di lokasi untuk konfirmasi selesai.`;
            }
        }
    }

    async function loadOsrmRoute() {
        try {
            const url = `https://router.project-osrm.org/route/v1/driving/${STORE[1]},${STORE[0]};${DEST[1]},${DEST[0]}?overview=full&geometries=geojson`;
            const res = await fetch(url);
            const data = await res.json();
            if (data.code === 'Ok' && data.routes?.length) {
                roadPoints = data.routes[0].geometry.coordinates.map(c => [c[1], c[0]]);
                roadDurationS = data.routes[0].duration;
                baseRoadLine.setLatLngs(roadPoints);
                map.fitBounds(L.latLngBounds(roadPoints), { padding: [45, 45] });
                const km = (data.routes[0].distance / 1000).toFixed(2);
                document.getElementById('kurir-gps-status').textContent = `Rute jalan: ${km} km`;
                return;
            }
        } catch (e) {}
        roadPoints = [STORE, DEST];
    }

    function samplePoints(pts, count = 16) {
        if (!pts || pts.length <= 2) {
            const out = [];
            for (let i = 0; i <= count; i++) {
                const t = i / count;
                out.push([STORE[0] + (DEST[0] - STORE[0]) * t, STORE[1] + (DEST[1] - STORE[1]) * t]);
            }
            return out;
        }
        if (pts.length <= count) return pts;
        const out = [];
        for (let i = 0; i < count; i++) {
            out.push(pts[Math.round((i / (count - 1)) * (pts.length - 1))]);
        }
        return out;
    }

    document.addEventListener('DOMContentLoaded', async () => {
        map = L.map('kurir-map').setView(curPos, 15);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);

        const storeIcon = L.divIcon({ html: '<div style="background:#4a3b32;color:#fff;width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:3px solid #fff;"><i class="fa-solid fa-store"></i></div>', className: '', iconSize: [34, 34], iconAnchor: [17, 17] });
        const destIcon = L.divIcon({ html: '<div style="background:#d32f2f;color:#fff;width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:3px solid #fff;"><i class="fa-solid fa-house"></i></div>', className: '', iconSize: [34, 34], iconAnchor: [17, 17] });
        const kurirIcon = L.divIcon({ html: '<div style="background:#ef6c00;color:#fff;width:42px;height:42px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:3px solid #fff;box-shadow:0 4px 12px rgba(239,108,0,0.5);font-size:18px;"><i class="fa-solid fa-motorcycle"></i></div>', className: '', iconSize: [42, 42], iconAnchor: [21, 21] });

        L.marker(STORE, { icon: storeIcon }).addTo(map).bindPopup('<strong>Al-Fazza Bakery</strong>');
        L.marker(DEST, { icon: destIcon }).addTo(map).bindPopup('<strong>Tujuan Pelanggan</strong>');
        courierMarker = L.marker(curPos, { icon: kurirIcon, draggable: true }).addTo(map);
        courierMarker.on('dragend', () => {
            const p = courierMarker.getLatLng();
            curPos = [p.lat, p.lng];
            syncArrivalButton();
            sendKurirStatus('dikirim', false);
        });

        baseRoadLine = L.polyline([STORE, DEST], { color: '#1a365d', weight: 5, opacity: 0.7 }).addTo(map);
        passedRoadLine = L.polyline([], { color: '#ef6c00', weight: 5, opacity: 0.95 }).addTo(map);

        await loadOsrmRoute();
        syncArrivalButton();

        map.on('click', (e) => {
            curPos = [e.latlng.lat, e.latlng.lng];
            courierMarker.setLatLng(curPos);
            syncArrivalButton();
            sendKurirStatus('dikirim', false);
        });
    });

    async function sendKurirStatus(status, showToast = false, etaLabel = null) {
        const stEl = document.getElementById('kurir-gps-status');
        stEl.textContent = 'Mengirim lokasi...';

        const res = await fetch(KURIR_UPDATE_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': KURIR_CSRF },
            body: JSON.stringify({
                courier_lat: curPos[0],
                courier_lng: curPos[1],
                order_status: status,
                estimated_arrival: etaLabel,
                log_note: document.getElementById('kurir-note').value.trim() || null,
            })
        });
        const data = await res.json();
        if (res.ok && data.success) {
            stEl.textContent = 'Terkirim ' + data.updated_at;
            document.getElementById('kurir-note').value = '';
            if (showToast) {
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: status === 'selesai' ? 'Pesanan Selesai Diantar!' : 'Lokasi terkirim ke pelanggan!', showConfirmButton: false, timer: 2000 });
            }
            if (status === 'selesai') {
                setTimeout(() => { window.location.href = "{{ route('kurir.dashboard') }}"; }, 1400);
            }
        }
    }

    function confirmCompleteDelivery() {
        if (haversineMeters(curPos, DEST) > ARRIVAL_RADIUS_METERS) {
            Swal.fire({ icon: 'warning', title: 'Belum Tiba di Lokasi', text: 'Posisi GPS kurir harus berada tepat di lokasi pemesan terlebih dahulu.' });
            return;
        }
        Swal.fire({
            title: 'Tandai Pesanan Selesai?',
            text: 'Pastikan pesanan sudah diterima langsung oleh pelanggan.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Sudah Diterima',
            cancelButtonText: 'Batal'
        }).then((r) => {
            if (r.isConfirmed) {
                curPos = DEST;
                courierMarker.setLatLng(DEST);
                sendKurirStatus('selesai', true, 'Pesanan telah tiba di tujuan');
            }
        });
    }

    function toggleKurirGps() {
        const btn = document.getElementById('btn-gps');
        if (gpsWatchId !== null) {
            navigator.geolocation.clearWatch(gpsWatchId);
            gpsWatchId = null;
            btn.innerHTML = '<i class="fa-solid fa-satellite-dish"></i> GPS HP Asli';
            return;
        }
        if (!navigator.geolocation) {
            Swal.fire({ icon: 'warning', text: 'Browser tidak mendukung GPS.' });
            return;
        }
        btn.innerHTML = '<i class="fa-solid fa-stop"></i> Stop GPS';
        gpsWatchId = navigator.geolocation.watchPosition(
            (pos) => {
                curPos = [pos.coords.latitude, pos.coords.longitude];
                courierMarker.setLatLng(curPos);
                map.panTo(curPos);
                syncArrivalButton();
                sendKurirStatus('dikirim', false);
            },
            (err) => {
                Swal.fire({ icon: 'error', text: 'GPS error: ' + err.message });
                navigator.geolocation.clearWatch(gpsWatchId);
                gpsWatchId = null;
                btn.innerHTML = '<i class="fa-solid fa-satellite-dish"></i> GPS HP Asli';
            },
            { enableHighAccuracy: true, maximumAge: 4000 }
        );
    }

    async function toggleKurirSim() {
        const btn = document.getElementById('btn-sim');
        if (simTimer) {
            clearInterval(simTimer);
            simTimer = null;
            btn.innerHTML = '<i class="fa-solid fa-play"></i> Simulasi Demo';
            btn.classList.replace('bg-danger', 'bg-warning');
            return;
        }
        if (roadPoints.length < 2) await loadOsrmRoute();

        const steps = samplePoints(roadPoints, 16);
        let idx = 0;
        btn.innerHTML = '<i class="fa-solid fa-stop"></i> Stop Simulasi';
        btn.classList.replace('bg-warning', 'bg-danger');

        curPos = steps[0];
        courierMarker.setLatLng(curPos);
        passedRoadLine.setLatLngs([steps[0]]);
        syncArrivalButton();
        sendKurirStatus('dikirim', false, 'Kurir berangkat dari toko');

        simTimer = setInterval(() => {
            idx++;
            if (idx >= steps.length - 1) {
                curPos = DEST;
                courierMarker.setLatLng(DEST);
                passedRoadLine.setLatLngs(roadPoints);
                syncArrivalButton();
                clearInterval(simTimer);
                simTimer = null;
                btn.innerHTML = '<i class="fa-solid fa-play"></i> Simulasi Demo';
                btn.classList.replace('bg-danger', 'bg-warning');
                sendKurirStatus('dikirim', true, 'Kurir telah tiba di lokasi pemesan');
            } else {
                curPos = steps[idx];
                courierMarker.setLatLng(curPos);
                passedRoadLine.setLatLngs(steps.slice(0, idx + 1));
                map.panTo(curPos, { animate: true });
                syncArrivalButton();
                const remainMins = roadDurationS > 0
                    ? Math.max(1, Math.ceil((roadDurationS * ((steps.length - 1 - idx) / (steps.length - 1))) / 60))
                    : Math.max(1, steps.length - idx);
                sendKurirStatus('dikirim', false, `Estimasi tiba ~${remainMins} menit`);
            }
        }, 2000);
    }
</script>
@endsection

