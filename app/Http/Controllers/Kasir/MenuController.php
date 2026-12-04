<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public const DEFAULT_CATEGORIES = [
        'roti' => 'Roti (Makanan)',
        'bolu' => 'Bolu (Makanan)',
        'pastry' => 'Pastry (Makanan)',
        'cookies' => 'Cookies (Makanan)',
        'makanan' => 'Makanan Lainnya',
        'minuman' => 'Minuman',
    ];

    protected ProductService $productService;

    public function __construct(ProductService $productService)
    {
        $this->productService = $productService;
    }

    public function index(Request $request)
    {
        $totalProduk = Product::count();
        $totalMinuman = Product::where('kategori', 'minuman')->count();
        $totalMakanan = $totalProduk - $totalMinuman;
        $totalTersedia = Product::where('is_available', true)->where('stok', '>', 0)->count();
        $totalTidakTersedia = $totalProduk - $totalTersedia;

        $query = Product::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', '%' . $search . '%')
                    ->orWhere('tipe', 'like', '%' . $search . '%')
                    ->orWhere('deskripsi', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('kategori')) {
            if ($request->kategori === 'semua_makanan') {
                $query->where('kategori', '!=', 'minuman');
            } else {
                $query->where('kategori', strtolower($request->kategori));
            }
        }

        if ($request->filled('ketersediaan')) {
            if ($request->ketersediaan === 'tersedia') {
                $query->where('is_available', true)->where('stok', '>', 0);
            } elseif ($request->ketersediaan === 'habis') {
                $query->where(function ($q) {
                    $q->where('is_available', false)->orWhere('stok', '<=', 0);
                });
            }
        }

        $products = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();
        $categories = self::DEFAULT_CATEGORIES;

        return view('kasir.menu.index', compact(
            'products',
            'categories',
            'totalProduk',
            'totalMakanan',
            'totalMinuman',
            'totalTersedia',
            'totalTidakTersedia'
        ));
    }

    public function create()
    {
        $categories = self::DEFAULT_CATEGORIES;
        $product = null;

        return view('kasir.menu.form', compact('categories', 'product'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'kategori' => 'required|string|in:' . implode(',', array_keys(self::DEFAULT_CATEGORIES)),
            'tipe' => 'required|string|max:255',
            'harga' => 'required|numeric|min:0',
            'stok' => 'required|integer|min:0',
            'is_available' => 'nullable|boolean',
            'deskripsi' => 'required|string|max:500',
            'bahan' => 'nullable|string|max:500',
            'saran_penyimpanan' => 'nullable|string|max:500',
            'gambar' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ], [
            'nama.required' => 'Nama menu wajib diisi.',
            'kategori.required' => 'Kategori menu wajib dipilih.',
            'harga.required' => 'Harga menu wajib diisi.',
            'stok.required' => 'Stok awal wajib diisi.',
            'deskripsi.required' => 'Deskripsi menu wajib diisi.',
            'gambar.required' => 'Foto menu wajib diunggah.',
            'gambar.image' => 'File harus berupa gambar (JPG, JPEG, PNG).',
        ]);

        $validated['is_available'] = $request->boolean('is_available', true);
        $validated['bahan'] = trim((string) ($validated['bahan'] ?? '')) !== '' ? $validated['bahan'] : '-';

        $this->productService->storeProduct($validated, $request->file('gambar'));

        return redirect()->route('kasir.menu.index')->with('success', 'Menu "' . $validated['nama'] . '" berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $product = Product::findOrFail($id);
        $categories = self::DEFAULT_CATEGORIES;

        return view('kasir.menu.form', compact('categories', 'product'));
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'kategori' => 'required|string|in:' . implode(',', array_keys(self::DEFAULT_CATEGORIES)),
            'tipe' => 'required|string|max:255',
            'harga' => 'required|numeric|min:0',
            'stok' => 'required|integer|min:0',
            'is_available' => 'nullable|boolean',
            'deskripsi' => 'required|string|max:500',
            'bahan' => 'nullable|string|max:500',
            'saran_penyimpanan' => 'nullable|string|max:500',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $validated['is_available'] = $request->boolean('is_available');
        $validated['bahan'] = trim((string) ($validated['bahan'] ?? '')) !== '' ? $validated['bahan'] : ($product->bahan ?: '-');

        $this->productService->updateProduct($product, $validated, $request->file('gambar'));

        return redirect()->route('kasir.menu.index')->with('success', 'Menu "' . $product->nama . '" berhasil diperbarui.');
    }

    public function toggleAvailability($id)
    {
        $product = Product::findOrFail($id);
        $product->update([
            'is_available' => !$product->is_available,
        ]);

        $statusText = $product->is_available ? 'Tersedia' : 'Tidak Tersedia';

        return redirect()->back()->with('success', 'Ketersediaan menu "' . $product->nama . '" diubah menjadi ' . $statusText . '.');
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        $nama = $product->nama;
        $this->productService->deleteProduct($product);

        return redirect()->route('kasir.menu.index')->with('success', 'Menu "' . $nama . '" berhasil dihapus.');
    }
}
