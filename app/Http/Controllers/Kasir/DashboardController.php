<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Status pesanan yang dianggap masih berjalan (belum selesai).
     */
    private const STATUS_DIPROSES = ['baru', 'dikonfirmasi', 'diproses', 'siap_disajikan'];

    public function index()
    {
        $today = Carbon::today();

        // Khusus transaksi Pesanan QR di area kasir (Online & Custom Cake dikelola di Dashboard Admin)
        $kasirScope = Transaction::where('order_type', 'qr');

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
}
