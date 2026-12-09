<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_kasir_pos_page_renders_cash_only_and_no_digital_payment_elements(): void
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
        $response->assertSee('Pesanan non QR');
        $response->assertSee('Detail Pembayaran Tunai');
        $response->assertSee('Uang Diterima');
        $response->assertSee('Kembalian:');

        $response->assertDontSee('QRIS (Midtrans)');
        $response->assertDontSee('Transfer Bank / E-Wallet (Midtrans)');
        $response->assertDontSee('snap.js');
    }

    public function test_kasir_proses_rejects_digital_payment_method(): void
    {
        $kasir = $this->createKasirUser();

        $response = $this->actingAs($kasir)->postJson(route('kasir.proses'), [
            'cart_data' => json_encode([['id' => 1, 'qty' => 1]]),
            'payment_method' => 'QRIS',
            'amount_paid' => 20000,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['payment_method']);
    }

    public function test_kasir_proses_rejects_empty_cart_as_json(): void
    {
        $kasir = $this->createKasirUser();

        $response = $this->actingAs($kasir)->postJson(route('kasir.proses'), [
            'cart_data' => json_encode([]),
            'payment_method' => 'Cash',
            'amount_paid' => 10000,
        ]);

        $response->assertStatus(422);
        $response->assertJsonStructure(['error']);
    }

    public function test_kasir_proses_rejects_insufficient_cash(): void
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

        $response = $this->actingAs($kasir)->postJson(route('kasir.proses'), [
            'cart_data' => json_encode([['id' => $product->id, 'qty' => 2]]),
            'payment_method' => 'Cash',
            'amount_paid' => 20000,
        ]);

        $response->assertStatus(422);
        $response->assertJsonStructure(['error']);
    }

    public function test_kasir_proses_persists_cash_transaction_calculates_change_and_decrements_stock(): void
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

        $response = $this->actingAs($kasir)->postJson(route('kasir.proses'), [
            'cart_data' => json_encode([['id' => $product->id, 'qty' => 2]]),
            'payment_method' => 'Cash',
            'amount_paid' => 50000,
            'customer_name' => 'Budi',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $tx = Transaction::firstOrFail();
        $this->assertEquals('kasir', $tx->order_type);
        $this->assertEquals('Cash', $tx->payment_method);
        $this->assertEquals('success', $tx->payment_status);
        $this->assertEquals(27000, $tx->total_amount);
        $this->assertEquals(50000, $tx->amount_paid);
        $this->assertEquals(23000, $tx->change_amount);
        $this->assertEquals(8, $product->fresh()->stok);
    }
}
