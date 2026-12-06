@extends('layouts.admin')

@section('title', 'Panel Kurir & Live GPS')

@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<meta name="csrf-token" content="{{ csrf_token() }}">

<div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
    <div>
        <a href="{{ route('admin.pesanan.index') }}" class="text-primary-brown font-bold text-sm hover:underline inline-flex items-center gap-1.5 mb-2">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Kelola Pesanan
        </a>
        <h1 class="text-xl lg:text-3xl font-bold m-0 mb-1">Panel Kurir & Live GPS Tracker</h1>
        <p class="text-sm text-text-muted m-0">
            Invoice: <strong>{{ $transaction->invoice_number }}</strong> • Pelanggan: <strong>{{ $transaction->customer_name }}</strong>
            @if($transaction->is_sameday)
                <span class="ml-2 bg-orange-100 text-orange-700 px-2 py-0.5 rounded-full text-xs font-bold"><i class="fa-solid fa-bolt"></i> SAME-DAY</span>
            @endif
        </p>
    </div>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('tracking.index', ['invoice' => $transaction->invoice_number]) }}" target="_blank" class="bg-blue-600 text-white py-2.5 px-4 rounded-lg font-bold text-sm hover:bg-blue-700 transition inline-flex items-center gap-2">
            <i class="fa-solid fa-up-right-from-square"></i> Buka Tampilan Pelanggan
        </a>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-[2fr_1fr] gap-6">
    <!-- Map & Controls -->
    <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-border-cream">
        <div class="bg-dark-brown text-white p-4 flex flex-wrap justify-between items-center gap-3">
            <div class="font-bold text-sm flex items-center gap-2">
                <i class="fa-solid fa-motorcycle text-yellow-400"></i> Klik Peta untuk Pindah Kurir / Jalankan Simulasi Demo
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" id="btn-start-gps" onclick="toggleRealGps()" class="bg-blue-600 hover:bg-blue-700 text-white border-none py-1.5 px-3 rounded-lg text-xs font-bold cursor-pointer transition inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-satellite-dish"></i> GPS HP Asli
                </button>
                <button type="button" id="btn-simulate" onclick="toggleSimulation()" class="bg-warning hover:bg-orange-600 text-white border-none py-1.5 px-3 rounded-lg text-xs font-bold cursor-pointer transition inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-play"></i> Simulasi Kurir (Demo)
                </button>
            </div>
        </div>

        <div id="courier-admin-map" class="w-full h-[420px] z-10"></div>

        <div class="p-4 bg-bg-light border-t border-border-light flex flex-wrap justify-between items-center gap-2 text-xs text-text-muted">
            <span><i class="fa-solid fa-store text-dark-brown"></i> Toko Al-Fazza &nbsp;|&nbsp; <i class="fa-solid fa-motorcycle text-orange-600"></i> Posisi Kurir (Bisa digeser/klik) &nbsp;|&nbsp; <i class="fa-solid fa-house text-danger"></i> Tujuan (Bisa digeser)</span>
            <span id="gps-status-text" class="font-bold text-primary-brown">Siap mengirim koordinat</span>
        </div>
    </div>

    <!-- Courier Metadata Form -->
    <div class="bg-white rounded-xl shadow-sm p-6 border border-border-cream flex flex-col gap-4">
        <h3 class="text-lg font-bold text-dark-brown m-0 border-b border-border-light pb-3">
            <i class="fa-solid fa-sliders text-primary-brown"></i> Kontrol Pengiriman
        </h3>

        <div>
            <label class="block text-xs font-bold text-text-muted mb-1">Status Pengiriman</label>
            <select id="ctrl-status" class="form-input text-sm">
                <option value="baru" {{ $transaction->order_status === 'baru' ? 'selected' : '' }}>Pesanan Baru</option>
                <option value="diproses" {{ $transaction->order_status === 'diproses' ? 'selected' : '' }}>Sedang Diproses</option>
                <option value="dikirim" {{ $transaction->order_status === 'dikirim' ? 'selected' : '' }}>Sedang Diantar Kurir (Aktifkan Map)</option>
                <option value="selesai" {{ $transaction->order_status === 'selesai' ? 'selected' : '' }}>Selesai / Telah Tiba</option>
            </select>
        </div>

        <div>
            <label class="block text-xs font-bold text-text-muted mb-1">Nama Kurir</label>
            <input type="text" id="ctrl-courier-name" value="{{ $transaction->courier_name ?? 'Kurir Al-Fazza' }}" class="form-input text-sm">
        </div>

        <div>
            <label class="block text-xs font-bold text-text-muted mb-1">No. WhatsApp Kurir</label>
            <input type="text" id="ctrl-courier-phone" value="{{ $transaction->courier_phone ?? '081221315946' }}" class="form-input text-sm">
        </div>

        <div>
            <label class="block text-xs font-bold text-text-muted mb-1">Estimasi Tiba (ETA)</label>
            <input type="text" id="ctrl-eta" value="{{ $transaction->estimated_arrival ?? 'Same-Day (Estimasi 15-30 menit)' }}" class="form-input text-sm">
        </div>

        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="block text-[11px] font-bold text-text-muted mb-1">Lat Kurir</label>
                <input type="text" id="ctrl-lat" value="{{ $transaction->courier_lat ?? $storeCoords['lat'] }}" readonly class="form-input text-xs bg-gray-50">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-text-muted mb-1">Lng Kurir</label>
                <input type="text" id="ctrl-lng" value="{{ $transaction->courier_lng ?? $storeCoords['lng'] }}" readonly class="form-input text-xs bg-gray-50">
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-text-muted mb-1">Catatan Log Tambahan (Opsional)</label>
            <input type="text" id="ctrl-note" placeholder="Contoh: Kurir sudah dekat gerbang perumahan" class="form-input text-sm">
        </div>

        <button type="button" onclick="pushLocationUpdate(true)" class="w-full bg-success hover:bg-green-700 text-white border-none py-3 rounded-lg font-bold text-sm cursor-pointer transition flex items-center justify-center gap-2">
            <i class="fa-solid fa-paper-plane"></i> Simpan & Update ke Pelanggan
        </button>

        <div class="bg-bg-cream p-3.5 rounded-lg border border-border-cream text-xs text-text-medium">
            <strong>Alamat Tujuan:</strong><br>
            {{ $transaction->delivery_address ?? '-' }}
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    const UPDATE_URL = "{{ route('admin.pesanan.courier.location', $transaction->id) }}";
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    const STORE = [{{ $storeCoords['lat'] }}, {{ $storeCoords['lng'] }}];
    let destPos = [{{ $defaultDest['lat'] }}, {{ $defaultDest['lng'] }}];
    let courierPos = [
        {{ $transaction->courier_lat ?? $storeCoords['lat'] }},
        {{ $transaction->courier_lng ?? $storeCoords['lng'] }}
    ];

    let adminMap, courierMarker, destMarker, baseRoadLine, remainingRoadLine;
    let roadRoutePoints = [];
    let roadTotalDistanceM = 0;
    let roadTotalDurationS = 0;
    let simTimer = null;
    let gpsWatchId = null;

    async function fetchRoadRoute(fromLatLng, toLatLng) {
        try {
            const url = `https://router.project-osrm.org/route/v1/driving/${fromLatLng[1]},${fromLatLng[0]};${toLatLng[1]},${toLatLng[0]}?overview=full&geometries=geojson`;
            const res = await fetch(url);
            if (!res.ok) throw new Error('OSRM failed');
            const data = await res.json();
            if (data.code === 'Ok' && data.routes && data.routes.length > 0) {
                const route = data.routes[0];
                return {
                    points: route.geometry.coordinates.map(c => [c[1], c[0]]),
                    distance: route.distance,
                    duration: route.duration,
                };
            }
        } catch (err) {
            console.warn('OSRM routing fallback to straight line:', err);
        }
        return {
            points: [fromLatLng, toLatLng],
            distance: 0,
            duration: 0,
        };
    }

    async function refreshRoadPath() {
        const statusEl = document.getElementById('gps-status-text');
        if (statusEl) statusEl.textContent = 'Memuat rute jalan raya...';

        const result = await fetchRoadRoute(STORE, destPos);
        roadRoutePoints = result.points;
        roadTotalDistanceM = result.distance;
        roadTotalDurationS = result.duration;

        if (baseRoadLine) {
            baseRoadLine.setLatLngs(roadRoutePoints);
        } else {
            baseRoadLine = L.polyline(roadRoutePoints, {
                color: '#1a365d',
                weight: 5,
                opacity: 0.75
            }).addTo(adminMap);
        }

        if (roadRoutePoints.length > 1) {
            adminMap.fitBounds(L.latLngBounds(roadRoutePoints), { padding: [50, 50] });
        }

        if (statusEl) {
            const km = roadTotalDistanceM > 0 ? (roadTotalDistanceM / 1000).toFixed(2) + ' km' : 'Rute siap';
            statusEl.textContent = `Rute jalan raya dimuat (${km} • ${roadRoutePoints.length} titik jalan)`;
        }
    }

    function sampleRoutePoints(points, targetCount = 16) {
        if (!points || points.length <= 2) {
            // Interpolasi fallback jika hanya 2 titik
            const [s, e] = points.length === 2 ? points : [STORE, destPos];
            const out = [];
            for (let i = 0; i <= targetCount; i++) {
                const t = i / targetCount;
                out.push([s[0] + (e[0] - s[0]) * t, s[1] + (e[1] - s[1]) * t]);
            }
            return out;
        }
        if (points.length <= targetCount) {
            return points;
        }
        const sampled = [];
        for (let i = 0; i < targetCount; i++) {
            const idx = Math.round((i / (targetCount - 1)) * (points.length - 1));
            sampled.push(points[idx]);
        }
        return sampled;
    }

    document.addEventListener('DOMContentLoaded', async () => {
        adminMap = L.map('courier-admin-map').setView(courierPos, 15);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(adminMap);

        const storeIcon = L.divIcon({
            html: '<div style="background:#4a3b32;color:#fff;width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:3px solid #fff;box-shadow:0 3px 8px rgba(0,0,0,0.3);"><i class="fa-solid fa-store"></i></div>',
            className: '', iconSize: [36, 36], iconAnchor: [18, 18]
        });
        const destIcon = L.divIcon({
            html: '<div style="background:#d32f2f;color:#fff;width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:3px solid #fff;box-shadow:0 3px 8px rgba(0,0,0,0.3);"><i class="fa-solid fa-house"></i></div>',
            className: '', iconSize: [36, 36], iconAnchor: [18, 18]
        });
        const courierIcon = L.divIcon({
            html: '<div style="background:#ef6c00;color:#fff;width:42px;height:42px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:3px solid #fff;box-shadow:0 4px 12px rgba(239,108,0,0.5);font-size:18px;"><i class="fa-solid fa-motorcycle"></i></div>',
            className: '', iconSize: [42, 42], iconAnchor: [21, 21]
        });

        L.marker(STORE, { icon: storeIcon }).addTo(adminMap).bindPopup('<strong>Al-Fazza Bakery (Titik Awal)</strong>');

        destMarker = L.marker(destPos, { icon: destIcon, draggable: true }).addTo(adminMap).bindPopup('<strong>Tujuan Pelanggan</strong> (Geser untuk ubah)');
        destMarker.on('dragend', async () => {
            const p = destMarker.getLatLng();
            destPos = [p.lat, p.lng];
            await refreshRoadPath();
            pushLocationUpdate(false);
        });

        courierMarker = L.marker(courierPos, { icon: courierIcon, draggable: true }).addTo(adminMap).bindPopup('<strong>Kurir Pengantar</strong>');
        courierMarker.on('dragend', () => {
            const p = courierMarker.getLatLng();
            setCourierCoords(p.lat, p.lng, true);
        });

        remainingRoadLine = L.polyline([], { color: '#ef6c00', weight: 5, opacity: 0.9 }).addTo(adminMap);

        await refreshRoadPath();

        adminMap.on('click', (e) => {
            setCourierCoords(e.latlng.lat, e.latlng.lng, true);
        });
    });

    function setCourierCoords(lat, lng, shouldPush = false, passedPoints = null) {
        courierPos = [lat, lng];
        courierMarker.setLatLng(courierPos);
        document.getElementById('ctrl-lat').value = lat.toFixed(7);
        document.getElementById('ctrl-lng').value = lng.toFixed(7);
        if (passedPoints && remainingRoadLine) {
            remainingRoadLine.setLatLngs(passedPoints);
        }
        if (shouldPush) pushLocationUpdate(false);
    }

    async function pushLocationUpdate(showAlert = false) {
        const statusEl = document.getElementById('gps-status-text');
        if (statusEl) statusEl.textContent = 'Mengirim lokasi...';

        const payload = {
            courier_lat: parseFloat(document.getElementById('ctrl-lat').value),
            courier_lng: parseFloat(document.getElementById('ctrl-lng').value),
            destination_lat: destPos[0],
            destination_lng: destPos[1],
            courier_name: document.getElementById('ctrl-courier-name').value,
            courier_phone: document.getElementById('ctrl-courier-phone').value,
            estimated_arrival: document.getElementById('ctrl-eta').value,
            order_status: document.getElementById('ctrl-status').value,
            log_note: document.getElementById('ctrl-note').value.trim() || null,
        };

        try {
            const res = await fetch(UPDATE_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                if (statusEl) statusEl.textContent = 'Terkirim pada ' + data.updated_at;
                document.getElementById('ctrl-note').value = '';
                if (showAlert) {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Lokasi & status berhasil diperbarui!', showConfirmButton: false, timer: 2000 });
                }
            } else {
                if (statusEl) statusEl.textContent = 'Gagal menyimpan!';
            }
        } catch (err) {
            console.error(err);
            if (statusEl) statusEl.textContent = 'Error koneksi';
        }
    }

    async function toggleSimulation() {
        const btn = document.getElementById('btn-simulate');
        if (simTimer) {
            clearInterval(simTimer);
            simTimer = null;
            btn.innerHTML = '<i class="fa-solid fa-play"></i> Simulasi Kurir (Demo)';
            btn.classList.remove('bg-danger');
            btn.classList.add('bg-warning');
            return;
        }

        if (roadRoutePoints.length < 2) {
            await refreshRoadPath();
        }

        const simSteps = sampleRoutePoints(roadRoutePoints, 18);
        const totalSteps = simSteps.length - 1;
        let step = 0;

        document.getElementById('ctrl-status').value = 'dikirim';
        setCourierCoords(simSteps[0][0], simSteps[0][1], false, [simSteps[0]]);

        btn.innerHTML = '<i class="fa-solid fa-stop"></i> Hentikan Simulasi';
        btn.classList.remove('bg-warning');
        btn.classList.add('bg-danger');

        pushLocationUpdate(false);

        simTimer = setInterval(() => {
            step++;
            const currentPoint = simSteps[Math.min(step, totalSteps)];
            const travelled = simSteps.slice(0, Math.min(step, totalSteps) + 1);

            if (step >= totalSteps) {
                document.getElementById('ctrl-status').value = 'selesai';
                document.getElementById('ctrl-eta').value = 'Telah tiba di tujuan';
                setCourierCoords(destPos[0], destPos[1], true, roadRoutePoints);
                clearInterval(simTimer);
                simTimer = null;
                btn.innerHTML = '<i class="fa-solid fa-play"></i> Simulasi Kurir (Demo)';
                btn.classList.remove('bg-danger');
                btn.classList.add('bg-warning');
                Swal.fire({ icon: 'success', title: 'Simulasi Selesai!', text: 'Kurir menyusuri jalanan hingga tiba di lokasi pelanggan dan status berubah menjadi SELESAI.' });
            } else {
                const ratioRemain = (totalSteps - step) / totalSteps;
                const estMins = roadTotalDurationS > 0
                    ? Math.max(1, Math.ceil((roadTotalDurationS * ratioRemain) / 60))
                    : Math.max(1, Math.round((totalSteps - step) * 1.2));
                document.getElementById('ctrl-eta').value = `Same-Day (Estimasi tiba ~${estMins} menit)`;
                setCourierCoords(currentPoint[0], currentPoint[1], true, travelled);
                adminMap.panTo(currentPoint, { animate: true });
            }
        }, 2000);
    }

    function toggleRealGps() {
        const btn = document.getElementById('btn-start-gps');
        if (gpsWatchId !== null) {
            navigator.geolocation.clearWatch(gpsWatchId);
            gpsWatchId = null;
            btn.innerHTML = '<i class="fa-solid fa-satellite-dish"></i> GPS HP Asli';
            return;
        }
        if (!navigator.geolocation) {
            Swal.fire({ icon: 'warning', text: 'Browser ini tidak mendukung Geolocation GPS.' });
            return;
        }
        document.getElementById('ctrl-status').value = 'dikirim';
        btn.innerHTML = '<i class="fa-solid fa-stop"></i> Stop GPS';
        gpsWatchId = navigator.geolocation.watchPosition(
            (pos) => {
                setCourierCoords(pos.coords.latitude, pos.coords.longitude, true);
                adminMap.panTo([pos.coords.latitude, pos.coords.longitude]);
            },
            (err) => {
                Swal.fire({ icon: 'error', text: 'Gagal membaca GPS: ' + err.message });
                navigator.geolocation.clearWatch(gpsWatchId);
                gpsWatchId = null;
                btn.innerHTML = '<i class="fa-solid fa-satellite-dish"></i> GPS HP Asli';
            },
            { enableHighAccuracy: true, maximumAge: 5000 }
        );
    }
</script>
@endsection

