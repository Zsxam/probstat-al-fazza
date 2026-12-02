<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Status pesanan yang dianggap masih berjalan (belum selesai).
     */
    private const STATUS_DIPROSES = ['baru', 'dikonfirmasi', 'diproses', 'siap_disajikan'];

    public function index()
    {
        $today = Carbon::today();

        // Hanya transaksi di area kasir (QR & POS kasir); Online & Custom Cake dikelola di Dashboard Admin
        $kasirScope = Transaction::whereIn('order_type', ['qr', 'kasir']);

        // Jumlah pesanan kasir/QR yang masuk hari ini (tidak termasuk gagal atau ditolak)
        $jumlahPesanan = (clone $kasirScope)
            ->whereDate('created_at', $today)
            ->where('payment_status', '!=', 'failed')
            ->where('order_status', '!=', 'ditolak')
            ->count();

        // Pesanan QR yang sedang berjalan/diproses
        $pesananDiproses = Transaction::where('order_type', 'qr')
            ->where('payment_status', '!=', 'failed')
            ->whereIn('order_status', self::STATUS_DIPROSES)
            ->count();

        // Pesanan kasir/QR lunas yang selesai hari ini
        $pesananSelesai = (clone $kasirScope)
            ->whereDate('created_at', $today)
            ->where('payment_status', 'success')
            ->where('order_status', 'selesai')
            ->count();

        // Total nilai transaksi kasir/QR yang sudah terverifikasi (lunas) hari ini
        $transaksiHariIni = (clone $kasirScope)
            ->whereDate('created_at', $today)
            ->where('payment_status', 'success');

        $totalTransaksiHariIni = (clone $transaksiHariIni)->sum('total_amount');
        $jumlahTransaksiLunas  = (clone $transaksiHariIni)->count();

        // Pesanan QR baru yang menunggu konfirmasi kasir
        $pesananQrBaru = Transaction::where('order_type', 'qr')
            ->where('order_status', 'baru')
            ->count();

        // Daftar pesanan terbaru khusus Pesanan QR (Online & Custom Cake hanya di Admin)
        $pesananTerbaru = Transaction::where('order_type', 'qr')
            ->latest()
            ->take(5)
            ->get();

        return view('kasir.dashboard', compact(
            'jumlahPesanan',
            'pesananDiproses',
            'pesananSelesai',
            'totalTransaksiHariIni',
            'jumlahTransaksiLunas',
            'pesananQrBaru',
            'pesananTerbaru'
        ));
    }

    public function riwayat(Request $request)
    {
        // Riwayat Pesanan di panel kasir khusus 1 tipe saja: Pesanan QR
        $query = Transaction::where('order_type', 'qr');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', '%' . $search . '%')
                    ->orWhere('table_number', 'like', '%' . $search . '%')
                    ->orWhere('customer_name', 'like', '%' . $search . '%');
            });
        }

        switch ($request->status) {
            case 'diproses':
                $query->where('payment_status', '!=', 'failed')
                    ->whereIn('order_status', self::STATUS_DIPROSES);
                break;
            case 'selesai':
                $query->where('payment_status', 'success')
                    ->where('order_status', 'selesai');
                break;
            case 'pending':
                $query->where('payment_status', 'pending');
                break;
            case 'ditolak':
                $query->where('order_status', 'ditolak');
                break;
            case 'gagal':
                $query->where('payment_status', 'failed');
                break;
        }

        if ($request->filled('tanggal')) {
            $query->whereDate('created_at', $request->tanggal);
        }

        $transaksi = $query->latest()->paginate(10)->withQueryString();

        return view('kasir.riwayat', compact('transaksi'));
    }
}
