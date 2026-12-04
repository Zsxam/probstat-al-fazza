<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penjualan Al-Fazza</title>
    <style>
        body { font-family: sans-serif; font-size: 11px; color: #222; }
        h2 { margin: 0 0 4px 0; text-align: center; color: #4a3b32; }
        .sub { text-align: center; margin-bottom: 16px; color: #555; }
        .kpi { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .kpi td { border: 1px solid #ccc; padding: 8px; text-align: center; background: #fdfaf6; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        table.data th, table.data td { border: 1px solid #333; padding: 6px 8px; text-align: left; }
        table.data th { background: #BDA28F; color: #fff; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <h2>LAPORAN PENJUALAN AL-FAZZA BAKERY</h2>
    <div class="sub">Periode: {{ $periodeLabel }} | Dicetak: {{ now()->translatedFormat('d F Y, H:i') }}</div>

    <table class="kpi">
        <tr>
            <td><strong>Total Pendapatan</strong><br>Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</td>
            <td><strong>Jumlah Transaksi</strong><br>{{ $jumlahTransaksi }} Transaksi</td>
            <td><strong>Total Produk Terjual</strong><br>{{ $totalProdukTerjual }} pcs</td>
        </tr>
    </table>

    @if($produkTerlaris->count() > 0)
        <h4>Produk Terlaris</h4>
        <table class="data">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Produk</th>
                    <th>Jumlah Terjual</th>
                    <th class="right">Total Omzet</th>
                </tr>
            </thead>
            <tbody>
                @foreach($produkTerlaris as $i => $top)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $top->product->nama ?? 'Produk Dihapus' }}</td>
                        <td>{{ $top->total_qty }} pcs</td>
                        <td class="right">Rp {{ number_format($top->total_revenue, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h4>Rincian Transaksi Lunas</h4>
    <table class="data">
        <thead>
            <tr>
                <th>No</th>
                <th>Waktu</th>
                <th>No. Invoice</th>
                <th>Sumber</th>
                <th>Metode Bayar</th>
                <th class="right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transaksi as $idx => $t)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $t->created_at->format('d M Y, H:i') }}</td>
                    <td>{{ $t->invoice_number }}</td>
                    <td>{{ $t->order_type === 'qr' ? 'QR (' . ($t->table_number ?? 'Meja') . ')' : strtoupper($t->order_type) }}</td>
                    <td>{{ $t->payment_method ?? '-' }}</td>
                    <td class="right">Rp {{ number_format($t->total_amount, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align:center;">Tidak ada transaksi pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
