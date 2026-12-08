@extends('layouts.admin')

@section('title', 'Pantau Live GPS')

@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

@php
    $assignedCourierName = $transaction->courier->name ?? $transaction->courier_name ?? 'Belum Ditugaskan';
    $assignedCourierPhone = $transaction->courier->phone ?? $transaction->courier_phone ?? null;
    $vehicleType = $transaction->courier_vehicle ?? $transaction->courier->vehicle_type ?? 'motor';
    $isCar = $vehicleType === 'mobil';
    $waCourierDigits = $assignedCourierPhone ? preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $assignedCourierPhone)) : null;

    $statusMeta = match ($transaction->order_status) {
        'baru' => ['label' => 'Pesanan Baru', 'class' => 'bg-red-100 text-red-700 border-red-200'],
        'diproses' => ['label' => 'Sedang Diproses', 'class' => 'bg-amber-100 text-amber-800 border-amber-200'],
        'dikirim' => ['label' => 'Sedang Diantar Kurir', 'class' => 'bg-blue-100 text-blue-800 border-blue-200'],
        'selesai' => ['label' => 'Selesai (Dikonfirmasi Kurir)', 'class' => 'bg-green-100 text-green-800 border-green-200'],
        default => ['label' => ucfirst((string) $transaction->order_status), 'class' => 'bg-gray-100 text-gray-700 border-gray-200'],
    };
@endphp

<div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
    <div>
        <a href="{{ route('admin.pesanan.index') }}" class="text-primary-brown font-bold text-sm hover:underline inline-flex items-center gap-1.5 mb-2">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Kelola Pesanan
        </a>
        <h1 class="text-xl lg:text-3xl font-bold m-0 mb-1">Pantau Live GPS</h1>
        <p class="text-sm text-text-muted m-0">
            Invoice: <strong>{{ $transaction->invoice_number }}</strong> • Pelanggan: <strong>{{ $transaction->customer_name }}</strong>
            @if($transaction->is_sameday)
                <span class="ml-2 bg-orange-100 text-orange-700 px-2 py-0.5 rounded-full text-xs font-bold"><i class="fa-solid fa-bolt"></i> SAME-DAY</span>
            @endif
        </p>
    </div>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('tracking.index', ['invoice' => $transaction->invoice_number]) }}" target="_blank" class="bg-blue-600 text-white py-2.5 px-4 rounded-lg font-bold text-sm hover:bg-blue-700 transition inline-flex items-center gap-2 no-underline">
            <i class="fa-solid fa-up-right-from-square"></i> Buka Tampilan Pelanggan
        </a>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-[2fr_1fr] gap-6">
    <!-- Map (Read-Only) -->
    <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-border-cream">
        <div class="bg-dark-brown text-white p-4 flex flex-wrap justify-between items-center gap-3">
            <div class="font-bold text-sm flex items-center gap-2">
                <i class="fa-solid fa-motorcycle text-yellow-400"></i> Pemantauan Posisi Kurir &amp; Tujuan Pelanggan (Read-Only)
            </div>
            <span class="inline-flex items-center gap-1.5 bg-white/15 px-3 py-1 rounded-full text-xs font-bold">
                <span class="w-2 h-2 rounded-full bg-green-400 animate-pulse"></span> Live Sync 5 Detik
            </span>
        </div>

        <div id="courier-admin-map" class="w-full h-[420px] z-10"></div>

        <div class="p-4 bg-bg-light border-t border-border-light flex flex-wrap justify-between items-center gap-2 text-xs text-text-muted">
            <span><i class="fa-solid fa-store text-dark-brown"></i> Toko Al-Fazza &nbsp;|&nbsp; <i class="fa-solid fa-motorcycle text-orange-600"></i> Posisi Kurir &nbsp;|&nbsp; <i class="fa-solid fa-house text-danger"></i> Lokasi Pemesan</span>
            <span id="gps-status-text" class="font-bold text-primary-brown">Memantau koordinat kurir</span>
        </div>
    </div>

    <!-- Read-Only Delivery Info Card -->
    <div class="bg-white rounded-xl shadow-sm p-6 border border-border-cream flex flex-col gap-4">
        <div class="flex items-center justify-between border-b border-border-light pb-3">
            <h3 class="text-lg font-bold text-dark-brown m-0 flex items-center gap-2">
                <i class="fa-solid fa-circle-info text-primary-brown"></i> Info Pengiriman
            </h3>
            <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-gray-100 text-text-muted">READ-ONLY</span>
        </div>

        <div>
            <div class="text-xs font-bold text-text-muted mb-1.5">Status Pengiriman</div>
            <div id="live-status-badge" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-xs font-bold {{ $statusMeta['class'] }}">
                <i class="fa-solid fa-signal"></i>
                <span id="live-status-text">{{ $statusMeta['label'] }}</span>
            </div>
            <p class="m-0 mt-1.5 text-[11px] text-text-light">
                Ubah status pesanan dilakukan dari menu <strong>Kelola Pesanan</strong>; konfirmasi <strong>Selesai</strong> dilakukan oleh kurir saat tiba di lokasi.
            </p>
        </div>

        <!-- Info Kurir Bertugas -->
        <div class="bg-amber-50/70 border border-amber-200 rounded-xl p-3.5">
            <div class="flex items-center justify-between gap-2 mb-1.5">
                <span class="text-[11px] font-bold uppercase tracking-wide text-amber-800">
                    <i class="fa-solid fa-helmet-safety"></i> Kurir Bertugas
                </span>
                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full {{ $isCar ? 'bg-indigo-100 text-indigo-800' : 'bg-amber-200/80 text-amber-900' }}">
                    <i class="fa-solid {{ $isCar ? 'fa-car-side' : 'fa-motorcycle' }}"></i> {{ $isCar ? 'Mobil' : 'Motor' }}
                </span>
            </div>
            <div class="font-bold text-sm text-dark-brown" id="live-courier-name">{{ $assignedCourierName }}</div>
            <div class="text-xs text-text-muted mt-0.5">
                <i class="fa-solid fa-phone mr-1"></i> {{ $assignedCourierPhone ?? '-' }}
            </div>
            @if($waCourierDigits)
                <a href="https://wa.me/{{ $waCourierDigits }}" target="_blank" class="mt-2.5 w-full bg-success hover:bg-green-700 text-white py-2 px-3 rounded-lg text-xs font-bold inline-flex items-center justify-center gap-1.5 transition no-underline">
                    <i class="fa-brands fa-whatsapp text-sm"></i> Hubungi Kurir via WhatsApp
                </a>
            @endif
        </div>

        <!-- ETA & Jarak -->
        <div class="bg-bg-light border border-border-light rounded-xl p-3.5 text-xs space-y-1.5">
            <div class="flex justify-between gap-2">
                <span class="text-text-muted">Estimasi Tiba</span>
                <strong id="live-eta-text" class="text-dark-brown text-right">{{ $transaction->estimated_arrival ?? '-' }}</strong>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-text-muted">Update GPS Terakhir</span>
                <strong id="live-updated-at" class="text-dark-brown">{{ $transaction->courier_updated_at ? $transaction->courier_updated_at->format('H:i:s') . ' WIB' : 'Belum ada' }}</strong>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-text-muted">Koordinat Kurir</span>
                <span class="font-mono text-[11px] text-dark-brown">
                    <span id="live-lat">{{ number_format((float) ($transaction->courier_lat ?? $storeCoords['lat']), 6) }}</span>,
                    <span id="live-lng">{{ number_format((float) ($transaction->courier_lng ?? $storeCoords['lng']), 6) }}</span>
                </span>
            </div>
        </div>

        <!-- Info Pelanggan & Alamat Tujuan -->
        <div class="bg-bg-cream p-3.5 rounded-xl border border-border-cream text-xs text-text-medium space-y-1">
            <div class="font-bold text-dark-brown"><i class="fa-solid fa-location-dot text-danger mr-1"></i> Alamat Tujuan Pelanggan</div>
            <div>{{ $transaction->delivery_address ?? '-' }}</div>
            <div class="pt-1 text-text-light">
                Penerima: <strong class="text-dark-brown">{{ $transaction->customer_name }}</strong> ({{ $transaction->customer_phone ?? '-' }})
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    const STORE = [{{ $storeCoords['lat'] }}, {{ $storeCoords['lng'] }}];
    let destPos = [{{ $defaultDest['lat'] }}, {{ $defaultDest['lng'] }}];
    let courierPos = [
        {{ $transaction->courier_lat ?? $storeCoords['lat'] }},
        {{ $transaction->courier_lng ?? $storeCoords['lng'] }}
    ];

    let adminMap, courierMarker, destMarker, baseRoadLine, remainingRoadLine;
    let roadRoutePoints = [];
    let roadTotalDistanceM = 0;

    const VEHICLE_TYPE = @json($vehicleType);
    const IS_CAR = VEHICLE_TYPE === 'mobil';

    async function fetchRoadRoute(fromLatLng, toLatLng) {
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
                    const durS = IS_CAR ? (best.duration || 0) : Math.max(180, Math.round((distM / 1000) / 24 * 3600));
                    return {
                        points: best.geometry.coordinates.map(c => [c[1], c[0]]),
                        distance: distM,
                        duration: durS,
                    };
                }
            } catch (_) {}
        }
        return { points: [fromLatLng, toLatLng], distance: 0, duration: 0 };
    }

    async function refreshRoadPath() {
        const statusEl = document.getElementById('gps-status-text');
        if (statusEl) statusEl.textContent = 'Memuat rute jalan raya...';

        const result = await fetchRoadRoute(STORE, destPos);
        roadRoutePoints = result.points;
        roadTotalDistanceM = result.distance;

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
            statusEl.textContent = `Rute jalan raya dimuat (${km})`;
        }
    }

    function updateStatusBadge(orderStatus) {
        const badge = document.getElementById('live-status-badge');
        const text = document.getElementById('live-status-text');
        if (!badge || !text) return;

        const mapStyle = {
            baru: { label: 'Pesanan Baru', cls: 'bg-red-100 text-red-700 border-red-200' },
            diproses: { label: 'Sedang Diproses', cls: 'bg-amber-100 text-amber-800 border-amber-200' },
            dikirim: { label: 'Sedang Diantar Kurir', cls: 'bg-blue-100 text-blue-800 border-blue-200' },
            selesai: { label: 'Selesai (Dikonfirmasi Kurir)', cls: 'bg-green-100 text-green-800 border-green-200' },
        };
        const info = mapStyle[orderStatus] || { label: orderStatus, cls: 'bg-gray-100 text-gray-700 border-gray-200' };
        badge.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-xs font-bold ' + info.cls;
        text.textContent = info.label;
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
            html: IS_CAR
                ? '<div style="background:#4f46e5;color:#fff;width:42px;height:42px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:3px solid #fff;box-shadow:0 4px 12px rgba(79,70,229,0.5);font-size:18px;"><i class="fa-solid fa-car-side"></i></div>'
                : '<div style="background:#ef6c00;color:#fff;width:42px;height:42px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:3px solid #fff;box-shadow:0 4px 12px rgba(239,108,0,0.5);font-size:18px;"><i class="fa-solid fa-motorcycle"></i></div>',
            className: '', iconSize: [42, 42], iconAnchor: [21, 21]
        });

        L.marker(STORE, { icon: storeIcon }).addTo(adminMap).bindPopup('<strong>Al-Fazza Bakery (Titik Awal)</strong>');
        destMarker = L.marker(destPos, { icon: destIcon, draggable: false }).addTo(adminMap).bindPopup('<strong>Lokasi Pemesan</strong>');
        courierMarker = L.marker(courierPos, { icon: courierIcon, draggable: false }).addTo(adminMap).bindPopup('<strong>Kurir Pengantar</strong>');

        remainingRoadLine = L.polyline([], { color: '#ef6c00', weight: 5, opacity: 0.9 }).addTo(adminMap);

        await refreshRoadPath();

        // Sinkronisasi otomatis posisi kurir & status dari server setiap 5 detik (Read-Only)
        const trackStatusUrl = @json(route('api.tracking.status', ['invoice' => $transaction->invoice_number]));
        setInterval(async () => {
            try {
                const res = await fetch(trackStatusUrl, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const live = await res.json();

                if (live?.order_status) {
                    updateStatusBadge(live.order_status);
                }
                if (live?.courier?.lat != null && live?.courier?.lng != null) {
                    courierPos = [Number(live.courier.lat), Number(live.courier.lng)];
                    courierMarker.setLatLng(courierPos);
                    const latEl = document.getElementById('live-lat');
                    const lngEl = document.getElementById('live-lng');
                    if (latEl) latEl.textContent = courierPos[0].toFixed(6);
                    if (lngEl) lngEl.textContent = courierPos[1].toFixed(6);
                }
                if (live?.courier?.updated_at) {
                    const updEl = document.getElementById('live-updated-at');
                    const statusEl = document.getElementById('gps-status-text');
                    if (updEl) updEl.textContent = live.courier.updated_at + ' WIB';
                    if (statusEl) statusEl.textContent = 'Posisi kurir diperbarui pukul ' + live.courier.updated_at;
                }
                if (live?.estimated_arrival) {
                    const etaEl = document.getElementById('live-eta-text');
                    if (etaEl) etaEl.textContent = live.estimated_arrival;
                }
            } catch (_) {}
        }, 5000);
    });
</script>
@endsection
