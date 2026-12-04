<?php

namespace Tests\Feature;

use App\Models\DiningTable;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class KasirOperationalPanelsTest extends TestCase
{
    use RefreshDatabase;

    private function createKasir(): User
    {
        return User::factory()->create(['role' => 'kasir']);
    }

    private function createProduct(array $overrides = []): Product
    {
        return Product::create(array_merge([
            'kategori' => 'roti',
            'nama' => 'Roti Keju',
            'tipe' => 'Roti Manis',
            'harga' => 15000,
            'gambar' => 'assets/img/logo.png',
            'stok' => 15,
            'is_available' => true,
            'deskripsi' => 'Roti lembut isi keju.',
            'bahan' => 'Tepung, Keju',
        ], $overrides));
    }

    public function test_menu_panel_supports_crud_filter_and_availability_sync_with_qr_order(): void
    {
        $kasir = $this->createKasir();
        $makanan = $this->createProduct(['nama' => 'Croissant Butter', 'kategori' => 'pastry']);
        $minuman = $this->createProduct(['nama' => 'Es Kopi Susu Al-Fazza', 'kategori' => 'minuman', 'tipe' => 'Kopi Dingin', 'harga' => 18000]);

        // Index & filter kategori minuman
        $this->actingAs($kasir)->get(route('kasir.menu.index', ['kategori' => 'minuman']))
            ->assertOk()
            ->assertSee('Es Kopi Susu Al-Fazza')
            ->assertDontSee('Croissant Butter');

        // Store produk baru dengan upload foto
        $fakeImg = UploadedFile::fake()->image('latte.jpg', 200, 200);
        $storeRes = $this->actingAs($kasir)->post(route('kasir.menu.store'), [
            'nama' => 'Matcha Latte',
            'kategori' => 'minuman',
            'tipe' => 'Minuman Dingin',
            'harga' => 22000,
            'stok' => 25,
            'is_available' => '1',
            'deskripsi' => 'Matcha Jepang creamy dengan susu segar.',
            'bahan' => 'Matcha, Susu',
            'gambar' => $fakeImg,
        ]);
        $storeRes->assertRedirect(route('kasir.menu.index'));

        $created = Product::where('nama', 'Matcha Latte')->firstOrFail();
        $this->assertTrue($created->is_available);
        if ($created->gambar && File::exists(public_path($created->gambar))) {
            File::delete(public_path($created->gambar));
        }

        // Update produk
        $this->actingAs($kasir)->put(route('kasir.menu.update', $created->id), [
            'nama' => 'Matcha Latte Premium',
            'kategori' => 'minuman',
            'tipe' => 'Minuman Dingin',
            'harga' => 24000,
            'stok' => 20,
            'is_available' => '1',
            'deskripsi' => 'Matcha premium.',
        ])->assertRedirect(route('kasir.menu.index'));

        $this->assertDatabaseHas('products', ['id' => $created->id, 'nama' => 'Matcha Latte Premium', 'harga' => 24000]);

        // Toggle ketersediaan menjadi tidak tersedia -> otomatis disembunyikan dari halaman pemesanan QR
        $this->actingAs($kasir)->patch(route('kasir.menu.toggleAvailability', $minuman->id))->assertRedirect();
        $this->assertFalse($minuman->fresh()->is_available);

        $this->get('/order/meja-01')
            ->assertOk()
            ->assertSee('Croissant Butter')
            ->assertDontSee('Es Kopi Susu Al-Fazza');

        // Delete produk (soft delete)
        $this->actingAs($kasir)->delete(route('kasir.menu.destroy', $created->id))
            ->assertRedirect(route('kasir.menu.index'));
        $this->assertSoftDeleted('products', ['id' => $created->id]);
    }

    public function test_table_management_creates_unique_qr_links_and_tracks_usage_status(): void
    {
        $kasir = $this->createKasir();
        $product = $this->createProduct();

        // Meja-01 tersedia secara bawaan
        $this->actingAs($kasir)->get(route('kasir.meja.index'))
            ->assertOk()
            ->assertSee('Meja-01');

        // Tambah meja baru Meja-VIP-01
        $this->actingAs($kasir)->post(route('kasir.meja.store'), [
            'nomor_meja' => 'Meja-VIP-01',
            'kapasitas' => 6,
            'lokasi' => 'Ruang VIP',
            'status' => 'tersedia',
            'catatan' => 'Dekat jendela',
        ])->assertRedirect(route('kasir.meja.index'));

        $vipTable = DiningTable::where('nomor_meja', 'Meja-VIP-01')->firstOrFail();
        $this->assertEquals('meja-vip-01', $vipTable->slug);

        // Link QR meja baru langsung terhubung ke halaman pemesanan meja tersebut
        $this->get('/order/meja-vip-01')
            ->assertOk()
            ->assertSee('Meja-VIP-01');

        // Buat pesanan pada Meja-VIP-01 -> meja terdeteksi sedang digunakan
        $this->postJson('/order/meja-vip-01', [
            'items' => [['id' => $product->id, 'qty' => 1]],
            'payment_method' => 'Bayar di Kasir',
        ])->assertOk();

        $this->actingAs($kasir)->get(route('kasir.meja.index', ['status' => 'digunakan']))
            ->assertOk()
            ->assertSee('Meja-VIP-01');

        // Ubah status meja menjadi nonaktif -> halaman pemesanan meja diblokir
        $this->actingAs($kasir)->put(route('kasir.meja.update', $vipTable->id), [
            'nomor_meja' => 'Meja-VIP-01',
            'kapasitas' => 6,
            'lokasi' => 'Ruang VIP',
            'status' => 'nonaktif',
        ])->assertRedirect(route('kasir.meja.index'));

        $this->get('/order/meja-vip-01')->assertForbidden();
    }

    public function test_payment_and_history_panels_integrate_without_duplication(): void
    {
        $kasir = $this->createKasir();
        $product = $this->createProduct(['nama' => 'Bolu Keju', 'harga' => 25000, 'stok' => 10]);

        // Buat pesanan QR dari pelanggan (pending)
        $res = $this->postJson('/order/meja-01', [
            'items' => [['id' => $product->id, 'qty' => 2]],
            'payment_method' => 'Bayar di Kasir',
            'customer_name' => 'Rizky',
        ])->assertOk();

        $qrInvoice = $res->json('invoice_number');
        $qrTx = Transaction::where('invoice_number', $qrInvoice)->firstOrFail();

        // Buat transaksi Online & Custom Cake (tidak boleh tampil di panel kasir)
        Transaction::create([
            'invoice_number' => 'ALF-ONLINE-EXCLUDED',
            'customer_name' => 'Pembeli Web',
            'order_type' => 'online',
            'total_amount' => 90000,
            'payment_status' => 'success',
            'order_status' => 'diproses',
            'payment_method' => 'Midtrans',
        ]);
        Transaction::create([
            'invoice_number' => 'CST-CUSTOM-EXCLUDED',
            'customer_name' => 'Pembeli Custom',
            'order_type' => 'custom-order',
            'total_amount' => 250000,
            'payment_status' => 'success',
            'order_status' => 'diproses',
            'payment_method' => 'Midtrans',
        ]);

        // Panel Transaksi & Pembayaran hanya menampilkan Pesanan QR & memisahkan tab pending vs success
        $this->actingAs($kasir)->get(route('kasir.transaksi.index', ['tab' => 'pending']))
            ->assertOk()
            ->assertSee($qrInvoice)
            ->assertDontSee('ALF-ONLINE-EXCLUDED')
            ->assertDontSee('CST-CUSTOM-EXCLUDED');

        $this->actingAs($kasir)->get(route('kasir.transaksi.index', ['tab' => 'success']))
            ->assertOk()
            ->assertDontSee($qrInvoice)
            ->assertDontSee('ALF-ONLINE-EXCLUDED')
            ->assertDontSee('CST-CUSTOM-EXCLUDED');

        // Verifikasi pembayaran dari panel Transaksi & Pembayaran
        $this->actingAs($kasir)->patch(route('kasir.transaksi.verify', $qrTx->id))->assertRedirect();
        $this->assertDatabaseHas('transactions', ['id' => $qrTx->id, 'payment_status' => 'success']);

        // Panel Transaksi & Riwayat (gabungan) menampilkan riwayat Pesanan QR, produk, & detail pesanan tanpa Online/Custom Cake
        $this->actingAs($kasir)->get(route('kasir.transaksi.index', ['tab' => 'success']))
            ->assertOk()
            ->assertSee($qrInvoice)
            ->assertSee('Bolu Keju')
            ->assertDontSee('ALF-ONLINE-EXCLUDED')
            ->assertDontSee('CST-CUSTOM-EXCLUDED');

        $this->actingAs($kasir)->get(route('kasir.transaksi.show', $qrTx->id))
            ->assertOk()
            ->assertSee($qrInvoice)
            ->assertSee('Bolu Keju')
            ->assertSee('50.000')
            ->assertDontSee('Hapus Riwayat');

        // Transaksi lunas tidak boleh bisa dihapus
        $this->actingAs($kasir)->delete(route('kasir.transaksi.destroy', $qrTx->id))
            ->assertRedirect();
        $this->assertDatabaseHas('transactions', ['id' => $qrTx->id]);

        // Buat pesanan QR baru lalu tolak -> tombol Hapus Riwayat tampil di detail & bisa dihapus permanen
        $resRejected = $this->postJson('/order/meja-01', [
            'items' => [['id' => $product->id, 'qty' => 1]],
            'payment_method' => 'Bayar di Kasir',
        ])->assertOk();
        $rejectedTx = Transaction::where('invoice_number', $resRejected->json('invoice_number'))->firstOrFail();

        $this->actingAs($kasir)->patch(route('kasir.transaksi.reject', $rejectedTx->id))->assertRedirect();

        $this->actingAs($kasir)->get(route('kasir.transaksi.show', $rejectedTx->id))
            ->assertOk()
            ->assertSee('Hapus Riwayat');

        $this->actingAs($kasir)->delete(route('kasir.transaksi.destroy', $rejectedTx->id))
            ->assertRedirect(route('kasir.transaksi.index', ['tab' => 'failed']));

        $this->assertDatabaseMissing('transactions', ['id' => $rejectedTx->id]);
        $this->assertDatabaseMissing('transaction_details', ['transaction_id' => $rejectedTx->id]);
    }

    public function test_sales_report_panel_calculates_revenue_top_products_and_exports(): void
    {
        $kasir = $this->createKasir();
        $p1 = $this->createProduct(['nama' => 'Chiffon Pandan', 'harga' => 40000]);
        $p2 = $this->createProduct(['nama' => 'Cookies Coklat', 'harga' => 20000]);

        $tx1 = Transaction::create([
            'invoice_number' => 'QR-RPT-01',
            'table_number' => 'Meja-01',
            'customer_name' => 'Dina',
            'order_type' => 'qr',
            'total_amount' => 100000,
            'payment_status' => 'success',
            'order_status' => 'selesai',
            'payment_method' => 'QRIS (Midtrans)',
        ]);
        TransactionDetail::create(['transaction_id' => $tx1->id, 'product_id' => $p1->id, 'qty' => 2, 'price' => 40000, 'subtotal' => 80000]);
        TransactionDetail::create(['transaction_id' => $tx1->id, 'product_id' => $p2->id, 'qty' => 1, 'price' => 20000, 'subtotal' => 20000]);

        // Transaksi belum lunas & transaksi Online/Custom Cake tidak boleh masuk perhitungan laporan kasir
        Transaction::create([
            'invoice_number' => 'QR-UNPAID-99',
            'table_number' => 'Meja-01',
            'customer_name' => 'Tamu',
            'order_type' => 'qr',
            'total_amount' => 999000,
            'payment_status' => 'pending',
            'order_status' => 'baru',
            'payment_method' => 'Bayar di Kasir',
        ]);
        Transaction::create([
            'invoice_number' => 'ALF-WEB-99',
            'customer_name' => 'Online User',
            'order_type' => 'online',
            'total_amount' => 500000,
            'payment_status' => 'success',
            'order_status' => 'selesai',
            'payment_method' => 'Midtrans',
        ]);
        Transaction::create([
            'invoice_number' => 'CST-CAKE-99',
            'customer_name' => 'Custom User',
            'order_type' => 'custom-order',
            'total_amount' => 300000,
            'payment_status' => 'success',
            'order_status' => 'selesai',
            'payment_method' => 'Midtrans',
        ]);

        foreach (['harian', 'mingguan', 'bulanan'] as $periode) {
            $this->actingAs($kasir)->get(route('kasir.laporan.index', ['periode' => $periode]))
                ->assertOk()
                ->assertViewHas('totalPendapatan', 100000)
                ->assertViewHas('jumlahTransaksi', 1)
                ->assertViewHas('totalProdukTerjual', 3)
                ->assertSee('Chiffon Pandan')
                ->assertDontSee('QR-UNPAID-99')
                ->assertDontSee('ALF-WEB-99')
                ->assertDontSee('CST-CAKE-99');
        }

        // Ekspor CSV & PDF berjalan normal
        $csvRes = $this->actingAs($kasir)->get(route('kasir.laporan.csv', ['periode' => 'harian']));
        $csvRes->assertOk();
        $this->assertStringContainsString('text/csv', $csvRes->headers->get('Content-Type'));

        $pdfRes = $this->actingAs($kasir)->get(route('kasir.laporan.pdf', ['periode' => 'harian']));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', $pdfRes->headers->get('Content-Type'));
    }
}
