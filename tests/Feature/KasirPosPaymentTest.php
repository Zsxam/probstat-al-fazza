<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class KasirPosPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function createKasirUser(): User
    {
        return User::factory()->create([
            'role' => 'kasir',
        ]);
    }

    public function test_kasir_pos_page_does_not_render_cash_payment_elements(): void
    {
        $kasir = $this->createKasirUser();

        Product::create([
            'kategori' => 'Roti',
            'nama' => 'Cheese Cake',
            'tipe' => 'reguler',
            'harga' => 13500,
            'gambar' => 'assets/img/logo.png',
            'stok' => 10,
        ]);

        $response = $this->actingAs($kasir)->get(route('kasir.pos'));

        $response->assertStatus(200);
        $response->assertSee('Detail Pembayaran');
        $response->assertSee('Total Tagihan:');
        $response->assertSee('Metode Pembayaran');
        $response->assertSee('QRIS (Midtrans)');
        $response->assertSee('Transfer Bank / E-Wallet (Midtrans)');
        $response->assertSee('Payment Gateway Midtrans');
        $response->assertSee('snap-container');
        $response->assertSee('snap.js');
        $response->assertSee('Batal');
        $response->assertSee('Bayar & Simpan', false);

        $response->assertDontSee('Tunai (Cash)');
        $response->assertDontSee('Uang Diterima');
        $response->assertDontSee('Kembalian');
        $response->assertDontSee('cash-input-group');
        $response->assertDontSee('modal-paid');
        $response->assertDontSee('modal-change');
        $response->assertDontSee('input-paid');
        $response->assertDontSee('input-change');
        $response->assertDontSee('toggleCashInput');
        $response->assertDontSee('calculateChange');
    }

    public function test_kasir_proses_rejects_cash_payment_method(): void
    {
        $kasir = $this->createKasirUser();

        $response = $this->actingAs($kasir)->postJson(route('kasir.proses'), [
            'cart_data' => json_encode([['id' => 1, 'qty' => 1]]),
            'payment_method' => 'Cash',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['payment_method']);
    }

    public function test_kasir_proses_rejects_empty_cart_as_json(): void
    {
        $kasir = $this->createKasirUser();

        $response = $this->actingAs($kasir)->postJson(route('kasir.proses'), [
            'cart_data' => json_encode([]),
            'payment_method' => 'Transfer',
        ]);

        $response->assertStatus(422);
        $response->assertJsonStructure(['error']);
    }

    public function test_kasir_proses_accepts_non_cash_without_amount_paid_or_change_amount(): void
    {
        $kasir = $this->createKasirUser();

        $transaction = Transaction::create([
            'invoice_number' => 'POS-TEST-001',
            'user_id' => $kasir->id,
            'customer_name' => 'Pelanggan Toko',
            'order_type' => 'kasir',
            'total_amount' => 27000,
            'payment_status' => 'pending',
            'order_status' => 'selesai',
            'payment_method' => 'Transfer',
            'amount_paid' => 0,
            'change_amount' => 0,
            'snap_token' => 'mock-snap-token',
            'token' => 'mock-token',
        ]);

        $cartItems = [['id' => 1, 'qty' => 2]];

        $mockService = Mockery::mock(CheckoutService::class);
        $mockService->shouldReceive('processCheckout')
            ->once()
            ->with(
                $cartItems,
                ['user_id' => $kasir->id, 'customer_name' => 'Pelanggan Toko'],
                'kasir',
                'Transfer',
                0,
                0,
                'pending'
            )
            ->andReturn([
                'success' => true,
                'transaction' => $transaction,
                'snap_token' => 'mock-snap-token',
                'invoice' => $transaction->invoice_number,
                'token' => $transaction->token,
            ]);

        $this->app->instance(CheckoutService::class, $mockService);

        $response = $this->actingAs($kasir)->postJson(route('kasir.proses'), [
            'cart_data' => json_encode($cartItems),
            'payment_method' => 'Transfer',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'snap_token' => 'mock-snap-token',
            'transaction_id' => $transaction->id,
        ]);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_kasir_proses_persists_transaction_details_and_decrements_stock(): void
    {
        $kasir = $this->createKasirUser();

        $product = Product::create([
            'kategori' => 'Roti',
            'nama' => 'Cheese Cake',
            'tipe' => 'reguler',
            'harga' => 13500,
            'gambar' => 'assets/img/logo.png',
            'stok' => 10,
        ]);

        $snapMock = Mockery::mock('alias:Midtrans\Snap');
        $snapMock->shouldReceive('getSnapToken')
            ->once()
            ->andReturn('real-service-snap-token');

        $response = $this->actingAs($kasir)->postJson(route('kasir.proses'), [
            'cart_data' => json_encode([
                ['id' => $product->id, 'qty' => 3],
            ]),
            'payment_method' => 'QRIS',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('snap_token', 'real-service-snap-token');

        $transactionId = $response->json('transaction_id');

        $this->assertDatabaseHas('transactions', [
            'id' => $transactionId,
            'user_id' => $kasir->id,
            'order_type' => 'kasir',
            'total_amount' => 40500,
            'payment_method' => 'QRIS',
            'payment_status' => 'pending',
            'order_status' => 'selesai',
            'snap_token' => 'real-service-snap-token',
        ]);

        $this->assertDatabaseHas('transaction_details', [
            'transaction_id' => $transactionId,
            'product_id' => $product->id,
            'qty' => 3,
            'price' => 13500,
            'subtotal' => 40500,
        ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stok' => 7,
        ]);

        $this->assertDatabaseHas('inventory_logs', [
            'product_id' => $product->id,
            'tipe' => 'keluar',
            'jumlah' => 3,
        ]);
    }
}
