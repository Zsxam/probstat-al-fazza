@extends('layouts.kurir')

@section('title', 'Pengantaran ' . $transaction->invoice_number)

@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

@php
    $vehicleType = $transaction->courier_vehicle ?? Auth::user()->vehicle_type ?? 'motor';
    $isCar = $vehicleType === 'mobil';
@endphp

<div class="mb-3 sm:mb-4">
    <a href="{{ route('kurir.dashboard') }}" class="inline-flex items-center gap-2 text-xs sm:text-sm font-bold text-primary-brown hover:text-dark-brown no-underline bg-white px-3.5 py-2 rounded-xl border border-border-cream shadow-xs transition">
        <i class="fa-solid fa-arrow-left"></i> Kembali ke Tugas Saya
    </a>
</div>

<div class="mb-4 sm:mb-5 bg-white rounded-2xl p-4 sm:p-5 border border-border-cream shadow-[0_4px_18px_rgba(74,55,40,0.05)] flex flex-col sm:flex-row sm:items-center justify-between gap-3.5">
    <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-2 mb-1">
            <span class="text-[11px] font-bold uppercase tracking-wider text-text-light">Pengantaran</span>
            <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-bg-cream text-dark-brown border border-border-cream inline-flex items-center gap-1 whitespace-nowrap">
                <i class="fa-solid {{ $isCar ? 'fa-car-side' : 'fa-motorcycle' }} text-primary-brown"></i> {{ $isCar ? 'Kurir Mobil' : 'Kurir Motor' }}
            </span>
            @if($transaction->is_sameday)
                <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-bg-cream text-primary-brown border border-border-cream inline-flex items-center gap-1 whitespace-nowrap">
                    <i class="fa-solid fa-bolt"></i> Same-Day
                </span>
            @endif
        </div>
        <h1 class="text-lg sm:text-2xl font-extrabold text-dark-brown font-mono tracking-tight m-0 truncate">
            {{ $transaction->invoice_number }}
        </h1>
    </div>

    <a href="https://www.google.com/maps/dir/?api=1&destination={{ $defaultDest['lat'] }},{{ $defaultDest['lng'] }}&travelmode={{ $isCar ? 'driving' : 'two-wheeler' }}" target="_blank" class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition inline-flex items-center justify-center gap-2 no-underline shadow-xs whitespace-nowrap shrink-0">
        <i class="fa-solid fa-diamond-turn-right"></i> Buka Google Maps ({{ $isCar ? 'Mobil' : 'Motor' }})
    </a>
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
            <label for="kurir-note" class="block text-xs font-bold text-text-muted mb-1">Catatan ke Pelanggan (Opsional)</label>
            <div class="flex gap-2">
                <input type="text" id="kurir-note" onkeydown="if(event.key==='Enter'){event.preventDefault();sendKurirNote();}" placeholder="Contoh: Sudah di depan gerbang" class="form-input flex-1 min-w-0 text-xs">
                <button type="button" onclick="sendKurirNote()" class="shrink-0 bg-primary-brown hover:bg-dark-brown text-white border-none px-4 py-2 rounded-lg text-xs font-bold cursor-pointer transition inline-flex items-center gap-1.5 whitespace-nowrap">
                    <i class="fa-solid fa-paper-plane"></i> Kirim
                </button>
            </div>
        </div>

        <div class="pt-1 space-y-2.5">
            @if($transaction->order_status !== 'dikirim' && $transaction->order_status !== 'selesai')
                <button type="button" id="btn-start-delivery" onclick="startDeliveryNow()" class="w-full bg-blue-600 hover:bg-blue-700 text-white border-none py-3 rounded-xl font-bold text-sm cursor-pointer transition flex items-center justify-center gap-2 shadow-md">
                    <i class="fa-solid fa-motorcycle"></i> Mulai Antar (Berangkat Sekarang)
                </button>
            @endif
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

    const VEHICLE_TYPE = @json($vehicleType);
    const IS_CAR = VEHICLE_TYPE === 'mobil';

    async function fetchShortestRoute(fromLatLng, toLatLng) {
        const coords = `${fromLatLng[1]},${fromLatLng[0]};${toLatLng[1]},${toLatLng[0]}`;
        const endpoints = IS_CAR
            ? [`https://router.project-osrm.org/route/v1/driving/${coords}?overview=full&geometries=geojson&alternatives=true`]
            : [
                `https://routing.openstreetmap.de/routed-bike/route/v1/driving/${coords}?overview=full&geometries=geojson&alternatives=true`,
                `https://router.project-osrm.org/route/v1/driving/${coords}?overview=full&geometries=geojson&alternatives=true`
            ];

        for (const url of endpoints) {
            try {
                const res = await fetch(url);
                if (!res.ok) continue;
                const data = await res.json();
                if (data.code === 'Ok' && Array.isArray(data.routes) && data.routes.length > 0) {
                    const best = data.routes.reduce((a, b) => (b.distance < a.distance ? b : a));
                    const distM = best.distance || 0;
                    // Untuk motor di jalan kota (~24 km/jam), hitung estimasi waktu realistis motor
                    const durationS = IS_CAR ? (best.duration || 0) : Math.max(180, Math.round((distM / 1000) / 24 * 3600));
                    return {
                        points: best.geometry.coordinates.map(c => [c[1], c[0]]),
                        distance: distM,
                        duration: durationS
                    };
                }
            } catch (_) {}
        }
        return null;
    }

    async function loadOsrmRoute() {
        const route = await fetchShortestRoute(STORE, DEST);
        if (route) {
            roadPoints = route.points;
            roadDurationS = route.duration;
            baseRoadLine.setLatLngs(roadPoints);
            map.fitBounds(L.latLngBounds(roadPoints), { padding: [45, 45] });
            const km = (route.distance / 1000).toFixed(2);
            const mins = Math.max(3, Math.ceil(route.duration / 60));
            document.getElementById('kurir-gps-status').textContent = `Rute ${IS_CAR ? 'mobil' : 'motor'}: ${km} km (~${mins} mnt)`;
            return;
        }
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
        const kurirIcon = L.divIcon({
            html: IS_CAR
                ? '<div style="background:#4f46e5;color:#fff;width:42px;height:42px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:3px solid #fff;box-shadow:0 4px 12px rgba(79,70,229,0.5);font-size:18px;"><i class="fa-solid fa-car-side"></i></div>'
                : '<div style="background:#ef6c00;color:#fff;width:42px;height:42px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:3px solid #fff;box-shadow:0 4px 12px rgba(239,108,0,0.5);font-size:18px;"><i class="fa-solid fa-motorcycle"></i></div>',
            className: '', iconSize: [42, 42], iconAnchor: [21, 21]
        });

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

    function sendKurirNote() {
        const noteInput = document.getElementById('kurir-note');
        if (!noteInput || !noteInput.value.trim()) {
            noteInput?.focus();
            return;
        }
        sendKurirStatus('dikirim', true);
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

    async function startDeliveryNow() {
        const btn = document.getElementById('btn-start-delivery');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memulai Pengantaran...';
        }
        await sendKurirStatus('dikirim', true, 'Kurir berangkat dari toko menuju lokasi Anda');
        if (btn) btn.classList.add('hidden');
    }
</script>
@endsection

