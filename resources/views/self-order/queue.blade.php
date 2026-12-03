<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Layar Antrean Pesanan - Al-Fazza Bakery</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
</head>
<body class="bg-[#1e1815] text-white font-sans min-h-screen flex flex-col">

    <!-- Top Monitor Header -->
    <header class="bg-dark-brown border-b border-white/10 px-6 md:px-10 py-4 flex flex-col sm:flex-row justify-between items-center gap-3">
        <div class="flex items-center gap-4">
            <img src="{{ asset('assets/img/footer-logo.png') }}" alt="Al-Fazza" class="h-14">
            <div>
                <h1 class="text-xl md:text-3xl font-black tracking-wide m-0 text-white">MONITOR ANTREAN AL-FAZZA</h1>
                <p class="text-xs md:text-sm text-white/70 m-0" id="queue-date-label">Memuat tanggal...</p>
            </div>
        </div>
        <div class="flex items-center gap-4">
            <div class="text-right">
                <div class="text-2xl md:text-4xl font-black font-mono text-yellow-300" id="queue-clock">--:--:--</div>
                <div class="text-[11px] text-green-400 font-bold flex items-center justify-end gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-green-400 animate-pulse"></span> AUTO-UPDATE LIVE
                </div>
            </div>
        </div>
    </header>

    <!-- Main 2-Column Display (Ala McDonald's / Mie Gacoan) -->
    <main class="flex-1 grid grid-cols-1 lg:grid-cols-2 gap-6 p-6 md:p-8 max-w-[1600px] w-full mx-auto">
        <!-- Left Column: SEDANG DISIAPKAN -->
        <section class="bg-[#2b221e] rounded-3xl border border-white/10 overflow-hidden flex flex-col shadow-2xl">
            <div class="bg-warning px-6 py-4 flex justify-between items-center">
                <h2 class="text-xl md:text-2xl font-black m-0 text-white flex items-center gap-2.5">
                    <i class="fa-solid fa-fire-burner"></i> SEDANG DISIAPKAN
                </h2>
                <span id="count-preparing" class="bg-black/25 text-white px-3.5 py-1 rounded-full text-sm font-extrabold">0</span>
            </div>
            <div id="grid-preparing" class="p-6 grid grid-cols-2 sm:grid-cols-3 gap-4 flex-1 content-start">
                <div class="col-span-full text-center text-white/40 py-16 text-lg">Belum ada antrean sedang disiapkan</div>
            </div>
        </section>

        <!-- Right Column: SIAP DIAMBIL -->
        <section class="bg-[#2b221e] rounded-3xl border-2 border-green-500/50 overflow-hidden flex flex-col shadow-2xl">
            <div class="bg-success px-6 py-4 flex justify-between items-center">
                <h2 class="text-xl md:text-2xl font-black m-0 text-white flex items-center gap-2.5">
                    <i class="fa-solid fa-bell-concierge"></i> SIAP DIAMBIL DI COUNTER
                </h2>
                <span id="count-ready" class="bg-black/25 text-white px-3.5 py-1 rounded-full text-sm font-extrabold">0</span>
            </div>
            <div id="grid-ready" class="p-6 grid grid-cols-2 sm:grid-cols-3 gap-4 flex-1 content-start">
                <div class="col-span-full text-center text-white/40 py-16 text-lg">Belum ada pesanan siap diambil</div>
            </div>
        </section>
    </main>

    <!-- Bottom Ticker: Waiting Cash at Cashier -->
    <footer class="bg-dark-brown/90 border-t border-white/10 px-6 md:px-10 py-3.5 flex flex-wrap justify-between items-center gap-3 text-sm">
        <div class="flex items-center gap-3 flex-wrap">
            <span class="bg-primary-brown text-white px-3 py-1 rounded-lg font-bold text-xs uppercase">Menunggu Bayar di Kasir:</span>
            <div id="list-waiting-cash" class="flex items-center gap-2 flex-wrap text-yellow-200 font-bold">
                <span class="text-white/50 font-normal text-xs">Tidak ada antrean tunai</span>
            </div>
        </div>
        <a href="{{ route('self-order.index') }}" class="text-xs text-white/75 hover:text-white underline">
            + Buat Pesanan Mandiri (Kiosk)
        </a>
    </footer>

    <script>
        const QUEUE_API_URL = "{{ route('api.queue.status') }}";
        let knownReadyIds = new Set();
        let firstLoad = true;

        function playDingChime() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(880, ctx.currentTime);
                osc.frequency.exponentialRampToValueAtTime(1174.66, ctx.currentTime + 0.15);
                gain.gain.setValueAtTime(0.15, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.6);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.6);
            } catch (e) {}
        }

        function escapeHtml(text) {
            const d = document.createElement('div');
            d.textContent = text || '';
            return d.innerHTML;
        }

        async function refreshQueueBoard() {
            try {
                const res = await fetch(QUEUE_API_URL, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();

                document.getElementById('queue-clock').textContent = data.server_time;
                document.getElementById('queue-date-label').textContent = data.date_label;
                document.getElementById('count-preparing').textContent = data.preparing.length;
                document.getElementById('count-ready').textContent = data.ready.length;

                // Render Preparing
                const prepGrid = document.getElementById('grid-preparing');
                if (data.preparing.length === 0) {
                    prepGrid.innerHTML = '<div class="col-span-full text-center text-white/40 py-16 text-lg">Belum ada antrean sedang disiapkan</div>';
                } else {
                    prepGrid.innerHTML = data.preparing.map(q => `
                        <div class="bg-[#3b2f29] border border-orange-400/30 rounded-2xl p-4 text-center shadow-lg">
                            <div class="text-3xl md:text-4xl font-black text-orange-300 tracking-wider">${escapeHtml(q.queue_number)}</div>
                            <div class="text-sm font-bold text-white truncate mt-1">${escapeHtml(q.customer_name)}</div>
                            <div class="text-[11px] text-white/60 mt-1">${q.dining_option === 'take-away' ? 'Take Away' : ('Dine-In' + (q.table_number ? ' • Meja ' + escapeHtml(q.table_number) : ''))}</div>
                        </div>
                    `).join('');
                }

                // Render Ready + chime when a new queue enters ready
                const readyGrid = document.getElementById('grid-ready');
                let hasNewReady = false;
                data.ready.forEach(q => {
                    if (!firstLoad && !knownReadyIds.has(q.id)) hasNewReady = true;
                });
                knownReadyIds = new Set(data.ready.map(q => q.id));
                if (hasNewReady) playDingChime();
                firstLoad = false;

                if (data.ready.length === 0) {
                    readyGrid.innerHTML = '<div class="col-span-full text-center text-white/40 py-16 text-lg">Belum ada pesanan siap diambil</div>';
                } else {
                    readyGrid.innerHTML = data.ready.map(q => `
                        <div class="bg-green-900/60 border-2 border-green-400 rounded-2xl p-4 text-center shadow-xl">
                            <div class="text-4xl md:text-5xl font-black text-green-300 tracking-wider">${escapeHtml(q.queue_number)}</div>
                            <div class="text-base font-bold text-white truncate mt-1">${escapeHtml(q.customer_name)}</div>
                            <div class="text-xs text-green-200 mt-1 font-semibold">Silakan Ambil di Counter</div>
                        </div>
                    `).join('');
                }

                // Render Waiting Cash
                const cashList = document.getElementById('list-waiting-cash');
                if (data.waiting_cash.length === 0) {
                    cashList.innerHTML = '<span class="text-white/50 font-normal text-xs">Tidak ada antrean tunai</span>';
                } else {
                    cashList.innerHTML = data.waiting_cash.map(q => `
                        <span class="bg-yellow-500/20 border border-yellow-400/40 px-2.5 py-0.5 rounded-full text-xs">
                            ${escapeHtml(q.queue_number)} (${escapeHtml(q.customer_name)})
                        </span>
                    `).join('');
                }
            } catch (err) {
                console.warn('Queue board poll failed:', err);
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            refreshQueueBoard();
            setInterval(refreshQueueBoard, 5000);
        });
    </script>
</body>
</html>

