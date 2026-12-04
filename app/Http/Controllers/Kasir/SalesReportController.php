<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesReportController extends Controller
{
    private function resolvePeriodRange(Request $request): array
    {
        $periode = $request->query('periode', 'mingguan');

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $start = Carbon::parse($request->start_date)->startOfDay();
            $end = Carbon::parse($request->end_date)->endOfDay();
            if ($end->lt($start)) {
                [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
            }
            $label = $start->translatedFormat('d M Y') . ' – ' . $end->translatedFormat('d M Y');
            return ['kustom', $start, $end, $label];
        }

        if ($periode === 'harian') {
            $start = Carbon::today()->startOfDay();
            $end = Carbon::today()->endOfDay();
            return ['harian', $start, $end, 'Hari Ini (' . $start->translatedFormat('d F Y') . ')'];
        }

        if ($periode === 'bulanan') {
            $start = Carbon::now()->startOfMonth()->startOfDay();
            $end = Carbon::now()->endOfDay();
            return ['bulanan', $start, $end, 'Bulan Ini (' . $start->translatedFormat('F Y') . ')'];
        }

        // Default: mingguan (7 hari terakhir termasuk hari ini)
        $start = Carbon::today()->subDays(6)->startOfDay();
        $end = Carbon::today()->endOfDay();
        return ['mingguan', $start, $end, '7 Hari Terakhir (' . $start->translatedFormat('d M') . ' – ' . $end->translatedFormat('d M Y') . ')'];
    }

    private function buildSuccessQuery(Carbon $start, Carbon $end, Request $request)
    {
        return Transaction::where('order_type', 'qr')
            ->where('payment_status', 'success')
            ->whereBetween('created_at', [$start, $end]);
    }

    private function getTopProducts(Carbon $start, Carbon $end, ?string $tipe = null, int $limit = 8)
    {
        return TransactionDetail::query()
            ->select(
                'product_id',
                DB::raw('SUM(qty) as total_qty'),
                DB::raw('SUM(subtotal) as total_revenue')
            )
            ->whereHas('transaction', function ($q) use ($start, $end) {
                $q->where('order_type', 'qr')
                    ->where('payment_status', 'success')
                    ->whereBetween('created_at', [$start, $end]);
            })
            ->with(['product' => function ($q) {
                $q->withTrashed();
            }])
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->limit($limit)
            ->get();
    }

    public function index(Request $request)
    {
        [$periode, $start, $end, $periodeLabel] = $this->resolvePeriodRange($request);
        $baseQuery = $this->buildSuccessQuery($start, $end, $request);

        $totalPendapatan = (int) (clone $baseQuery)->sum('total_amount');
        $jumlahTransaksi = (int) (clone $baseQuery)->count();
        $rataRataTransaksi = $jumlahTransaksi > 0 ? (int) round($totalPendapatan / $jumlahTransaksi) : 0;

        $totalProdukTerjual = (int) TransactionDetail::whereHas('transaction', function ($q) use ($start, $end) {
            $q->where('order_type', 'qr')
                ->where('payment_status', 'success')
                ->whereBetween('created_at', [$start, $end]);
        })->sum('qty');

        // Bangun data grafik perkembangan penjualan
        $rawTx = (clone $baseQuery)->select('created_at', 'total_amount')->get();
        $chartLabels = [];
        $chartValues = [];

        if ($periode === 'harian') {
            $buckets = array_fill(0, 24, 0);
            foreach ($rawTx as $tx) {
                $hour = (int) $tx->created_at->format('G');
                $buckets[$hour] += (int) $tx->total_amount;
            }
            for ($h = 0; $h < 24; $h += 2) {
                $chartLabels[] = sprintf('%02d:00', $h);
                $chartValues[] = $buckets[$h] + ($buckets[$h + 1] ?? 0);
            }
        } else {
            $byDate = [];
            foreach ($rawTx as $tx) {
                $key = $tx->created_at->format('Y-m-d');
                $byDate[$key] = ($byDate[$key] ?? 0) + (int) $tx->total_amount;
            }

            $daysDiff = $start->diffInDays($end);
            if ($daysDiff <= 62) {
                foreach (CarbonPeriod::create($start->copy()->startOfDay(), $end->copy()->startOfDay()) as $day) {
                    $key = $day->format('Y-m-d');
                    $chartLabels[] = $day->translatedFormat('d M');
                    $chartValues[] = $byDate[$key] ?? 0;
                }
            } else {
                $byMonth = [];
                foreach ($rawTx as $tx) {
                    $mKey = $tx->created_at->format('Y-m');
                    $byMonth[$mKey] = ($byMonth[$mKey] ?? 0) + (int) $tx->total_amount;
                }
                ksort($byMonth);
                foreach ($byMonth as $mKey => $val) {
                    $chartLabels[] = Carbon::createFromFormat('Y-m', $mKey)->translatedFormat('M Y');
                    $chartValues[] = $val;
                }
            }
        }

        $produkTerlaris = $this->getTopProducts($start, $end, $request->tipe);
        $transaksi = (clone $baseQuery)->latest()->paginate(10)->withQueryString();

        return view('kasir.laporan.index', compact(
            'periode',
            'periodeLabel',
            'start',
            'end',
            'totalPendapatan',
            'jumlahTransaksi',
            'totalProdukTerjual',
            'rataRataTransaksi',
            'chartLabels',
            'chartValues',
            'produkTerlaris',
            'transaksi'
        ));
    }

    public function exportCsv(Request $request)
    {
        [, $start, $end, ] = $this->resolvePeriodRange($request);
        $transaksi = $this->buildSuccessQuery($start, $end, $request)
            ->with(['details.product' => fn ($q) => $q->withTrashed()])
            ->latest()
            ->get();

        $filename = 'laporan_penjualan_kasir_' . date('Ymd_His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename={$filename}",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = ['Waktu', 'No Invoice', 'Sumber', 'Meja', 'Pelanggan', 'Jumlah Item (pcs)', 'Metode Bayar', 'Total (Rp)'];

        $callback = function () use ($transaksi, $columns) {
            $out = fopen('php://output', 'w');
            fputs($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, $columns, ';');

            $typeMap = [
                'qr' => 'QR Self-Order',
                'kasir' => 'Kasir POS',
                'online' => 'Web Online',
                'custom-order' => 'Custom Cake',
            ];

            foreach ($transaksi as $t) {
                $itemCount = $t->order_type === 'custom-order' ? 1 : (int) $t->details->sum('qty');
                fputcsv($out, [
                    $t->created_at->format('Y-m-d H:i'),
                    $t->invoice_number,
                    $typeMap[$t->order_type] ?? $t->order_type,
                    $t->table_number ?? '-',
                    $t->customer_name,
                    $itemCount,
                    $t->payment_method ?? '-',
                    $t->total_amount,
                ], ';');
            }

            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportPdf(Request $request)
    {
        [, $start, $end, $periodeLabel] = $this->resolvePeriodRange($request);
        $baseQuery = $this->buildSuccessQuery($start, $end, $request);

        $transaksi = (clone $baseQuery)->latest()->get();
        $totalPendapatan = (int) $transaksi->sum('total_amount');
        $jumlahTransaksi = $transaksi->count();
        $totalProdukTerjual = (int) TransactionDetail::whereHas('transaction', function ($q) use ($start, $end) {
            $q->where('order_type', 'qr')
                ->where('payment_status', 'success')
                ->whereBetween('created_at', [$start, $end]);
        })->sum('qty');

        $produkTerlaris = $this->getTopProducts($start, $end, $request->tipe, 5);

        $pdf = Pdf::loadView('kasir.laporan.pdf', compact(
            'periodeLabel',
            'transaksi',
            'totalPendapatan',
            'jumlahTransaksi',
            'totalProdukTerjual',
            'produkTerlaris'
        ));

        return $pdf->stream('Laporan_Penjualan_AlFazza_' . date('Ymd') . '.pdf');
    }
}
