<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\File;

class ProductService
{
    public function storeProduct(array $data, $imageFile = null)
    {
        $gambarPath = '';
        
        if ($imageFile) {
            $namaFile = time() . '-' . $imageFile->getClientOriginalName();
            $kategoriFolder = strtolower($data['kategori']); 
            $targetDirektori = 'assets/img/' . $kategoriFolder;
            
            $imageFile->move(public_path($targetDirektori), $namaFile);
            $gambarPath = $targetDirektori . '/' . $namaFile;
        }

        return Product::create([
            'nama' => $data['nama'],
            'tipe' => $data['tipe'],
            'kategori' => strtolower($data['kategori']),
            'harga' => $data['harga'],
            'stok' => $data['stok'] ?? 0,
            'is_available' => isset($data['is_available']) ? (bool) $data['is_available'] : true,
            'deskripsi' => $data['deskripsi'],
            'bahan' => $data['bahan'] ?? '-',
            'saran_penyimpanan' => $data['saran_penyimpanan'] ?? null,
            'gambar' => $gambarPath,
            'rating' => 4.9, // Default rating
        ]);
    }

    public function updateProduct(Product $product, array $data, $imageFile = null)
    {
        $gambarPath = $product->gambar; 

        if ($imageFile) {
            if ($product->gambar && File::exists(public_path($product->gambar))) {
                File::delete(public_path($product->gambar));
            }

            $namaFile = time() . '-' . $imageFile->getClientOriginalName();
            $kategoriFolder = strtolower($data['kategori']); 
            $targetDirektori = 'assets/img/' . $kategoriFolder;
            
            $imageFile->move(public_path($targetDirektori), $namaFile);
            $gambarPath = $targetDirektori . '/' . $namaFile;
        }

        $updatePayload = [
            'nama' => $data['nama'],
            'tipe' => $data['tipe'],
            'kategori' => strtolower($data['kategori']),
            'harga' => $data['harga'],
            'deskripsi' => $data['deskripsi'],
            'bahan' => $data['bahan'] ?? $product->bahan ?? '-',
            'saran_penyimpanan' => $data['saran_penyimpanan'] ?? null,
            'gambar' => $gambarPath,
        ];

        if (array_key_exists('stok', $data)) {
            $updatePayload['stok'] = $data['stok'];
        }

        if (array_key_exists('is_available', $data)) {
            $updatePayload['is_available'] = (bool) $data['is_available'];
        }

        $product->update($updatePayload);

        return $product;
    }

    public function deleteProduct(Product $product)
    {
        // Karena menggunakan SoftDeletes, file gambar fisik tidak dihapus agar foto produk di riwayat invoice lama (pelanggan) tidak rusak.
        $product->delete();
    }
}
