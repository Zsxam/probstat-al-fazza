<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class QrSelfOrderingTest extends TestCase
{
    use RefreshDatabase;

    private function createProduct(array $overrides = []): Product
    {
        return Product::create(array_merge([
            'kategori' => 'Roti',
            'nama' => 'Cheese Cake',
            'tipe' => 'reguler',
            'harga' => 15000,
            'gambar' => 'assets/img/logo.png',
            'stok' => 10,
        ], $overrides));
    }

    private function createKasir(): User
    {
        return User::factory()->create(['role' => 'kasir']);
    }

    public function test_public_meja_01_page_renders_required_customer_ui_without_login(): void
    {
        $product = $this->createProduct(['nama' => 'Roti Coklat Spesial', 'harga' => 18000, 'stok' => 12]);

        $response = $this->get('/order/meja-01');

        $response->assertOk();
        $response->assertSee('AL-FAZZA BAKERY');
        $response->assertSee('Meja-01');
        $response->assertSee('Roti Coklat Spesial');
        $response->assertSee('18.000');
        $response->assertSee('Sisa: 12 pcs');
        $response->assertSee('Keranjang Pesanan');
        $response->assertSee('Kirim Pesanan');
        $response->assertSee('Bayar di Kasir');

        // Pastikan elemen kasir & pembayaran tunai manual sudah dihilangkan
        $response->assertDontSee('Kasir:');
        $response->assertDontSee('Keluar');
        $response->assertDontSee('Pesanan Saat Ini');
        $response->assertDontSee('PROSES PEMBAYARAN');
        $response->assertDontSee('Uang Diterima');
        $response->assertDontSee('Kembalian');
    }

    public function test_customer_can_place_qr_order_bayar_di_kasir_and_view_status(): void
    {
        $p1 = $this->createProduct(['nama' => 'Cheese Cake', 'harga' => 15000, 'stok' => 10]);
        $p2 = $this->createProduct(['nama' => 'Bolu Lemon', 'harga' => 25000, 'stok' => 5]);

        // Kirim pesanan dengan harga palsu di payload untuk memastikan backend memvalidasi harga asli DB
        $response = $this->postJson('/order/meja-01', [
            'items' => [
                ['id' => $p1->id, 'qty' => 2, 'harga' => 100],
                ['id' => $p2->id, 'qty' => 1, 'harga' => 100],
            ],
            'payment_method' => 'Bayar di Kasir',
            'customer_name' => 'Andi',
            'notes' => 'Disajikan hangat',
        ]);

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('table_number', 'Meja-01');

        $invoice = $response->json('invoice_number');
        $redirectUrl = $response->json('redirect_url');

        $this->assertStringStartsWith('QR-', $invoice);

        // Pastikan total dihitung dari harga DB (2*15000 + 1*25000 = 55000), status baru, dan pembayaran BELUM lunas
        $this->assertDatabaseHas('transactions', [
            'invoice_number' => $invoice,
            'table_number' => 'Meja-01',
            'customer_name' => 'Andi',
            'order_type' => 'qr',
            'total_amount' => 55000,
            'order_status' => 'baru',
            'payment_status' => 'pending',
            'payment_method' => 'Bayar di Kasir',
        ]);

        // Stok berkurang sesuai pesanan
        $this->assertDatabaseHas('products', ['id' => $p1->id, 'stok' => 8]);
        $this->assertDatabaseHas('products', ['id' => $p2->id, 'stok' => 4]);

        // Halaman status pesanan pelanggan (Bayar di Kasir) menampilkan kode pendek, kotak kuning baru, tanggal Indonesia, auto-poll 10 detik, dan tahapan proses pesanan
        $trx = Transaction::where('invoice_number', $invoice)->firstOrFail();
        $statusResponse = $this->get($redirectUrl);
        $statusResponse->assertOk();
        $statusResponse->assertSee('Pesanan Berhasil Dikirim!');
        $statusResponse->assertSee('Kode: ' . $trx->short_code);
        $statusResponse->assertSee($invoice);
        $statusResponse->assertSee('Meja-01');
        $statusResponse->assertSee('Menunggu Pembayaran');
        $statusResponse->assertSee('Status Proses Pesanan');
        $statusResponse->assertSee('Dikonfirmasi');
        $statusResponse->assertSee('Diproses');
        $statusResponse->assertSee('Siap Disajikan');
        $statusResponse->assertSee('Selesai');
        $statusResponse->assertSee('55.000');
        $statusResponse->assertSee($trx->formatted_date);
        $statusResponse->assertSee('2000', false);
        $statusResponse->assertSee('Bayar <strong>Rp 55.000</strong> di kasir dengan menyebutkan kode <strong class="tracking-wide">' . $trx->short_code . '</strong>.', false);
        $statusResponse->assertDontSee('Menunggu Konfirmasi Kasir');
        $statusResponse->assertDontSee('Menunggu Verifikasi');

        // Token salah harus ditolak
        $this->get('/order/status/' . $invoice . '?token=salah')->assertForbidden();
    }

    public function test_qr_order_rejects_insufficient_stock(): void
    {
        $product = $this->createProduct(['nama' => 'Croissant', 'harga' => 20000, 'stok' => 2]);

        $response = $this->postJson('/order/meja-01', [
            'items' => [
                ['id' => $product->id, 'qty' => 5],
            ],
            'payment_method' => 'Bayar di Kasir',
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stok' => 2]);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_customer_can_place_digital_payment_qr_order_and_remains_pending_until_verified(): void
    {
        $product = $this->createProduct(['harga' => 30000, 'stok' => 6]);

        $snapMock = Mockery::mock('alias:Midtrans\Snap');
        $snapMock->shouldReceive('getSnapToken')
            ->once()
            ->andReturn('qr-digital-snap-token');

        $response = $this->postJson('/order/meja-01', [
            'items' => [['id' => $product->id, 'qty' => 2]],
            'payment_method' => 'QRIS (Midtrans)',
        ]);

        $response->assertOk();
        $response->assertJsonPath('snap_token', 'qr-digital-snap-token');

        $invoice = $response->json('invoice_number');
        $this->assertDatabaseHas('transactions', [
            'invoice_number' => $invoice,
            'table_number' => 'Meja-01',
            'order_type' => 'qr',
            'total_amount' => 60000,
            'order_status' => 'baru',
            'payment_status' => 'pending',
            'snap_token' => 'qr-digital-snap-token',
        ]);
    }

    public function test_kasir_can_manage_full_qr_order_lifecycle_and_verify_payment(): void
    {
        $kasir = $this->createKasir();
        $product = $this->createProduct(['nama' => 'Chiffon Keju', 'harga' => 40000, 'stok' => 10]);

        // 1. Pelanggan kirim pesanan Bayar di Kasir dari Meja 01 -> pembayaran = menunggu (pending), pesanan = menunggu (baru)
        $orderRes = $this->postJson('/order/meja-01', [
            'items' => [['id' => $product->id, 'qty' => 2]],
            'payment_method' => 'Bayar di Kasir',
            'customer_name' => 'Sari',
        ])->assertOk();

        $invoice = $orderRes->json('invoice_number');
        $trx = Transaction::where('invoice_number', $invoice)->firstOrFail();

        // 2. Muncul di Dashboard Kasir & Pesanan QR (bisa dicari memakai kode pendek!)
        $this->actingAs($kasir)->get(route('kasir.dashboard'))
            ->assertOk()
            ->assertSee($invoice)
            ->assertSee($trx->short_code)
            ->assertViewHas('pesananQrBaru', 1)
            ->assertViewHas('totalTransaksiHariIni', 0);

        $this->actingAs($kasir)->get(route('kasir.qr.index', ['search' => $trx->short_code]))
            ->assertOk()
            ->assertSee($invoice)
            ->assertSee('Kode: ' . $trx->short_code)
            ->assertSee('Terima Pembayaran')
            ->assertSee('Meja-01')
            ->assertSee('Chiffon Keju')
            ->assertSee('80.000');

        // 3. Validasi server: pesanan belum lunas TIDAK BOLEH diproses / dikonfirmasi
        $this->actingAs($kasir)->patch(route('kasir.qr.confirm', $trx->id))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->actingAs($kasir)->patchJson(route('kasir.qr.updateStatus', $trx->id), [
            'order_status' => 'diproses',
        ])->assertStatus(422);

        $this->assertDatabaseHas('transactions', [
            'id' => $trx->id,
            'order_status' => 'baru',
            'payment_status' => 'pending',
        ]);

        // 4. Kasir klik "Terima Pembayaran" sekali -> langsung lunas & pesanan = diproses
        $this->actingAs($kasir)->patch(route('kasir.qr.acceptPayment', $trx->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transactions', [
            'id' => $trx->id,
            'payment_status' => 'success',
            'order_status' => 'diproses',
            'amount_paid' => 80000,
            'user_id' => $kasir->id,
        ]);

        // Halaman pelanggan: Dikonfirmasi tercentang (fa-check) setelah lunas, Diproses aktif, kotak kuning hilang
        $paidStatusPage = $this->get(route('order.status', ['invoice' => $invoice, 'token' => $trx->token]));
        $paidStatusPage->assertOk()
            ->assertSee('Lunas')
            ->assertSee('fa-check', false)
            ->assertDontSee('menyebutkan kode');

        // Klik dua kali "Terima Pembayaran" tidak boleh memproses ulang atau merusak tahapan
        $this->actingAs($kasir)->patch(route('kasir.qr.acceptPayment', $trx->id))
            ->assertRedirect()
            ->assertSessionHas('info');

        // 5. Selanjutnya kasir ubah bertahap: siap_disajikan -> selesai (klik dua kali diabaikan dengan aman)
        $this->actingAs($kasir)->patch(route('kasir.qr.updateStatus', $trx->id), [
            'order_status' => 'siap_disajikan',
        ])->assertRedirect()->assertSessionHas('success');

        // Klik dua kali status yang sama tidak memproses ulang
        $this->actingAs($kasir)->patch(route('kasir.qr.updateStatus', $trx->id), [
            'order_status' => 'siap_disajikan',
        ])->assertRedirect()->assertSessionHas('info');

        $this->actingAs($kasir)->patch(route('kasir.qr.updateStatus', $trx->id), [
            'order_status' => 'selesai',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('transactions', [
            'id' => $trx->id,
            'order_status' => 'selesai',
            'payment_status' => 'success',
        ]);

        // Endpoint cek status real-time untuk halaman pelanggan mengembalikan pesan tahap proses terbaru
        $this->getJson(route('order.status.check', ['invoice' => $invoice, 'token' => $trx->token]))
            ->assertOk()
            ->assertJson([
                'order_status' => 'selesai',
                'payment_status' => 'success',
                'message' => 'Pesanan Anda telah Selesai',
            ]);

        // 6. Setelah selesai & lunas: pindah ke Riwayat Transaksi dan masuk Total Transaksi Hari Ini
        $this->actingAs($kasir)->get(route('kasir.qr.index'))
            ->assertOk()
            ->assertViewHas('pesananQr', fn ($list) => !$list->contains('invoice_number', $invoice));

        $this->actingAs($kasir)->get(route('kasir.transaksi.index'))
            ->assertOk()
            ->assertSee($invoice);

        $this->actingAs($kasir)->get(route('kasir.dashboard'))
            ->assertOk()
            ->assertViewHas('pesananSelesai', 1)
            ->assertViewHas('totalTransaksiHariIni', 80000);
    }

    public function test_kasir_rejecting_qr_order_restores_stock_and_moves_to_history(): void
    {
        $kasir = $this->createKasir();
        $product = $this->createProduct(['nama' => 'Roti Meses', 'harga' => 12000, 'stok' => 10]);

        $orderRes = $this->postJson('/order/meja-01', [
            'items' => [['id' => $product->id, 'qty' => 4]],
            'payment_method' => 'Bayar di Kasir',
        ])->assertOk();

        $invoice = $orderRes->json('invoice_number');
        $trx = Transaction::where('invoice_number', $invoice)->firstOrFail();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stok' => 6]);

        // Kasir membatalkan pesanan belum dibayar
        $this->actingAs($kasir)->patch(route('kasir.qr.reject', $trx->id))->assertRedirect();

        $this->assertDatabaseHas('transactions', [
            'id' => $trx->id,
            'order_status' => 'ditolak',
            'payment_status' => 'failed',
        ]);

        // Stok kembali satu kali menjadi 10
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stok' => 10]);

        // Klik batalkan kedua kali TIDAK BOLEH mengembalikan stok lagi (tetap 10, bukan 14)
        $this->actingAs($kasir)->patch(route('kasir.qr.reject', $trx->id))->assertRedirect();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stok' => 10]);

        // Jika ada data lama tanpa pemotongan stok, pembatalan tidak menambah stok palsu
        $legacyUnpaid = Transaction::create([
            'invoice_number' => 'QR-20261204-002919-MRK',
            'table_number' => 'Meja-01',
            'customer_name' => 'Data Lama',
            'order_type' => 'qr',
            'total_amount' => 12000,
            'payment_status' => 'pending',
            'order_status' => 'baru',
            'payment_method' => 'Bayar di Kasir',
            'token' => 'legacytoken1234567890123456789012',
        ]);
        \App\Models\TransactionDetail::create([
            'transaction_id' => $legacyUnpaid->id,
            'product_id' => $product->id,
            'qty' => 3,
            'price' => 12000,
            'subtotal' => 36000,
        ]);
        $this->actingAs($kasir)->patch(route('kasir.qr.reject', $legacyUnpaid->id))->assertRedirect();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stok' => 10]);

        // Muncul di panel Riwayat Pesanan & Transaksi dan tidak lagi di daftar Pesanan QR aktif
        $this->actingAs($kasir)->get(route('kasir.qr.index'))
            ->assertOk()
            ->assertViewHas('pesananQr', fn ($list) => !$list->contains('invoice_number', $invoice));

        $this->actingAs($kasir)->get(route('kasir.transaksi.index', ['tab' => 'failed']))
            ->assertOk()
            ->assertSee($invoice)
            ->assertSee('Ditolak');
    }

    public function test_legacy_data_short_code_search_and_indonesian_date_format(): void
    {
        $kasir = $this->createKasir();
        $legacy = Transaction::forceCreate([
            'invoice_number' => 'QR-20261204-004119-MRK',
            'table_number' => 'Meja-01',
            'customer_name' => 'Budi',
            'order_type' => 'qr',
            'total_amount' => 45000,
            'payment_status' => 'pending',
            'order_status' => 'baru',
            'payment_method' => 'Bayar di Kasir',
            'token' => 'legacytoken9999999999999999999999',
            'created_at' => \Carbon\Carbon::create(2026, 12, 4, 0, 41, 19),
            'updated_at' => \Carbon\Carbon::create(2026, 12, 4, 0, 41, 19),
        ]);

        $this->assertSame('MRK-41', $legacy->short_code);
        $this->assertSame('4 Des 2026, 00.41', $legacy->formatted_date);

        // Kasir bisa mencari data lama memakai kode pendek MRK-41
        $this->actingAs($kasir)->get(route('kasir.qr.index', ['search' => 'MRK-41']))
            ->assertOk()
            ->assertSee('QR-20261204-004119-MRK')
            ->assertSee('4 Des 2026, 00.41');
    }

    public function test_dynamic_table_qr_url_renders_matching_table_header(): void
    {
        $p = $this->createProduct(['nama' => 'Bolu Pandan', 'harga' => 30000, 'stok' => 5]);

        $this->get('/order/meja-02')
            ->assertOk()
            ->assertSee('Meja-02')
            ->assertSee('AL-FAZZA BAKERY')
            ->assertDontSee('POS Al-Fazza');

        $res = $this->postJson('/order/meja-02', [
            'items' => [['id' => $p->id, 'qty' => 1]],
            'payment_method' => 'Bayar di Kasir',
        ])->assertOk();

        $res->assertJsonPath('table_number', 'Meja-02');
    }
}
