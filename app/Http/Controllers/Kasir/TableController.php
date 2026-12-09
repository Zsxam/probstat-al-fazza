<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TableController extends Controller
{
    public function index(Request $request)
    {
        // Pastikan minimal Meja-01 terdaftar jika tabel masih kosong
        if (DiningTable::count() === 0) {
            DiningTable::create([
                'nomor_meja' => 'Meja-01',
                'slug' => 'meja-01',
                'kapasitas' => 4,
                'lokasi' => 'Area Utama',
                'status' => 'tersedia',
                'tipe_pesanan' => 'qr',
                'catatan' => null,
            ]);
        }

        $query = DiningTable::withCount(['activeOrders as active_orders_count']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nomor_meja', 'like', '%' . $search . '%')
                    ->orWhere('lokasi', 'like', '%' . $search . '%')
                    ->orWhere('catatan', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'digunakan') {
                $query->where(function ($q) {
                    $q->where('status', 'terisi')
                        ->orWhereHas('activeOrders');
                });
            } elseif ($request->status === 'tersedia') {
                $query->where('status', 'tersedia')
                    ->whereDoesntHave('activeOrders');
            } elseif ($request->status === 'nonaktif') {
                $query->where('status', 'nonaktif');
            }
        }

        $tables = $query->orderBy('nomor_meja', 'asc')->get();

        $allTables = DiningTable::withCount(['activeOrders as active_orders_count'])->get();
        $totalMeja = $allTables->count();
        $mejaNonaktif = $allTables->where('status', 'nonaktif')->count();
        $mejaDigunakan = $allTables->filter(fn ($t) => $t->status !== 'nonaktif' && ($t->status === 'terisi' || $t->active_orders_count > 0))->count();
        $mejaTersedia = $totalMeja - $mejaNonaktif - $mejaDigunakan;

        return view('kasir.meja.index', compact(
            'tables',
            'totalMeja',
            'mejaTersedia',
            'mejaDigunakan',
            'mejaNonaktif'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nomor_meja' => 'required|string|max:50|unique:dining_tables,nomor_meja',
            'kapasitas' => 'required|integer|min:1|max:50',
            'lokasi' => 'nullable|string|max:100',
            'status' => 'required|string|in:tersedia,terisi,nonaktif',
            'tipe_pesanan' => 'nullable|string|in:qr,non_qr',
            'catatan' => 'nullable|string|max:255',
        ], [
            'nomor_meja.required' => 'Nomor atau nama meja wajib diisi.',
            'nomor_meja.unique' => 'Nomor meja tersebut sudah terdaftar.',
            'kapasitas.required' => 'Kapasitas kursi wajib diisi.',
        ]);

        $slug = Str::slug($validated['nomor_meja']);
        if ($slug === '' || $slug === 'status') {
            return redirect()->back()->withInput()->with('error', 'Nama meja menghasilkan URL yang tidak valid. Gunakan nama seperti Meja-02.');
        }

        if (DiningTable::where('slug', $slug)->exists()) {
            return redirect()->back()->withInput()->with('error', 'Kode URL meja (' . $slug . ') sudah digunakan meja lain.');
        }

        DiningTable::create([
            'nomor_meja' => trim($validated['nomor_meja']),
            'slug' => $slug,
            'kapasitas' => $validated['kapasitas'],
            'lokasi' => $validated['lokasi'] ?? 'Area Utama',
            'status' => $validated['status'],
            'tipe_pesanan' => $validated['tipe_pesanan'] ?? 'qr',
            'catatan' => $validated['catatan'] ?? null,
        ]);

        return redirect()->route('kasir.meja.index')->with('success', 'Meja "' . $validated['nomor_meja'] . '" beserta QR Code uniknya berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $table = DiningTable::findOrFail($id);

        $validated = $request->validate([
            'nomor_meja' => ['required', 'string', 'max:50', Rule::unique('dining_tables', 'nomor_meja')->ignore($table->id)],
            'kapasitas' => 'required|integer|min:1|max:50',
            'lokasi' => 'nullable|string|max:100',
            'status' => 'required|string|in:tersedia,terisi,nonaktif',
            'tipe_pesanan' => 'nullable|string|in:qr,non_qr',
            'catatan' => 'nullable|string|max:255',
        ]);

        $slug = Str::slug($validated['nomor_meja']);
        if ($slug === '' || $slug === 'status') {
            return redirect()->back()->with('error', 'Nama meja menghasilkan URL yang tidak valid.');
        }

        if (DiningTable::where('slug', $slug)->where('id', '!=', $table->id)->exists()) {
            return redirect()->back()->with('error', 'Kode URL meja (' . $slug . ') sudah digunakan meja lain.');
        }

        $oldNomor = $table->nomor_meja;

        $table->update([
            'nomor_meja' => trim($validated['nomor_meja']),
            'slug' => $slug,
            'kapasitas' => $validated['kapasitas'],
            'lokasi' => $validated['lokasi'] ?? 'Area Utama',
            'status' => $validated['status'],
            'tipe_pesanan' => $validated['tipe_pesanan'] ?? ($table->tipe_pesanan ?: 'qr'),
            'catatan' => $validated['catatan'] ?? null,
        ]);

        // Sinkronkan nama meja pada pesanan QR aktif bila nomor meja diubah
        if ($oldNomor !== $table->nomor_meja) {
            \App\Models\Transaction::where('order_type', 'qr')
                ->where('table_number', $oldNomor)
                ->update(['table_number' => $table->nomor_meja]);
        }

        return redirect()->route('kasir.meja.index')->with('success', 'Data meja "' . $table->nomor_meja . '" berhasil diperbarui.');
    }

    public function toggleOrderType(Request $request, $id)
    {
        $table = DiningTable::findOrFail($id);
        $validated = $request->validate([
            'tipe_pesanan' => 'required|string|in:qr,non_qr',
        ]);

        $table->update([
            'tipe_pesanan' => $validated['tipe_pesanan'],
        ]);

        $label = $validated['tipe_pesanan'] === 'non_qr' ? 'Pesanan non QR' : 'Pesanan QR';

        return redirect()->route('kasir.meja.index')->with('success', 'Label meja "' . $table->nomor_meja . '" diubah menjadi ' . $label . '.');
    }

    public function releaseTable($id)
    {
        $table = DiningTable::findOrFail($id);

        // Selesaikan pesanan QR yang sudah lunas & batalkan pesanan QR belum bayar yang ditinggalkan di meja ini
        $activeQrOrders = $table->activeOrders()->get();
        foreach ($activeQrOrders as $qrOrder) {
            if ($qrOrder->payment_status === 'success') {
                $qrOrder->update(['order_status' => 'selesai']);
                app(\App\Services\WebPushService::class)->notifyOrderStatusChanged($qrOrder, 'selesai');
            } else {
                app(\App\Services\CheckoutService::class)->rejectQrOrder($qrOrder);
            }
        }

        $table->update(['status' => 'tersedia']);

        return redirect()->route('kasir.meja.index')->with('success', 'Meja "' . $table->nomor_meja . '" telah dikosongkan dan siap digunakan kembali.');
    }
}
