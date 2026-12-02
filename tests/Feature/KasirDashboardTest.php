<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KasirDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function kasir(): User
    {
        return User::factory()->create([
            'email' => 'kasiralfazza@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'kasir',
        ]);
    }

    private function trx(array $attrs): Transaction
    {
        static $i = 0;
        $i++;
        return Transaction::create(array_merge([
            'invoice_number' => 'INV-TEST-' . $i,
            'customer_name' => 'Pelanggan ' . $i,
            'order_type' => 'kasir',
            'total_amount' => 10000,
            'payment_status' => 'success',
            'order_status' => 'selesai',
            'payment_method' => 'QRIS',
        ], $attrs));
    }

    public function test_login_page_is_available(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_kasir_login_redirects_to_dashboard(): void
    {
        $this->kasir();

        $this->post('/login', ['email' => 'kasiralfazza@gmail.com', 'password' => 'password123'])
            ->assertRedirect(route('kasir.dashboard'));

        $this->assertAuthenticated();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->kasir();

        $this->from('/login')
            ->post('/login', ['email' => 'kasiralfazza@gmail.com', 'password' => 'salah'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_login_still_redirects_to_admin_dashboard(): void
    {
        User::factory()->create([
            'email' => 'admin@test.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $this->post('/login', ['email' => 'admin@test.com', 'password' => 'password123'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_guest_is_redirected_to_login_for_kasir_routes(): void
    {
        foreach (['/kasir/dashboard', '/kasir/riwayat', '/kasir/pos', '/kasir'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_non_kasir_cannot_access_kasir_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/kasir/dashboard')->assertForbidden();
    }

    public function test_logged_in_kasir_visiting_login_goes_to_dashboard(): void
    {
        $this->actingAs($this->kasir())->get('/login')->assertRedirect('/kasir/dashboard');
    }

    public function test_dashboard_shows_real_statistics(): void
    {
        $kasir = $this->kasir();

        $this->trx(['invoice_number' => 'QR-DONE-1', 'order_type' => 'qr', 'table_number' => 'Meja-01', 'total_amount' => 20000, 'order_status' => 'selesai', 'payment_status' => 'success']);
        $this->trx(['invoice_number' => 'QR-PROC-1', 'order_type' => 'qr', 'table_number' => 'Meja-01', 'total_amount' => 30000, 'order_status' => 'diproses', 'payment_status' => 'success']);
        $this->trx(['invoice_number' => 'QR-PEND-1', 'order_type' => 'qr', 'table_number' => 'Meja-01', 'total_amount' => 5000, 'order_status' => 'baru', 'payment_status' => 'pending']);
        $this->trx(['invoice_number' => 'QR-FAIL-1', 'order_type' => 'qr', 'table_number' => 'Meja-01', 'total_amount' => 7000, 'payment_status' => 'failed']);

        // Online & Custom Cake hanya untuk Dashboard Admin (tidak boleh masuk ke ringkasan/tabel Kasir)
        $this->trx(['invoice_number' => 'ALF-ONLINE-1', 'order_type' => 'online', 'total_amount' => 99000, 'order_status' => 'diproses', 'payment_status' => 'success']);
        $this->trx(['invoice_number' => 'CST-CAKE-1', 'order_type' => 'custom-order', 'total_amount' => 300000, 'order_status' => 'diproses', 'payment_status' => 'success']);

        $response = $this->actingAs($kasir)->get('/kasir/dashboard');

        $response->assertOk();
        $response->assertSee('Dashboard Kasir');
        $response->assertViewHas('jumlahPesanan', 3);
        $response->assertViewHas('pesananDiproses', 2);
        $response->assertViewHas('pesananSelesai', 1);
        $response->assertViewHas('totalTransaksiHariIni', 50000);
        $response->assertSee('Rp 50.000');
        $response->assertDontSee('ALF-ONLINE-1');
        $response->assertDontSee('CST-CAKE-1');

        // Navigasi
        $response->assertSee(route('kasir.dashboard'));
        $response->assertSee(route('kasir.qr.index'));
        $response->assertSee(route('kasir.riwayat'));
        $response->assertDontSee('Transaksi Baru');
        $response->assertSee('Pesanan QR');
        $response->assertSee('Riwayat Pesanan');
    }

    public function test_riwayat_lists_only_qr_orders_and_excludes_online_and_custom_cake(): void
    {
        $kasir = $this->kasir();
        $this->trx(['invoice_number' => 'QR-AAA', 'order_type' => 'qr', 'table_number' => 'Meja-01', 'order_status' => 'selesai', 'payment_status' => 'success']);
        $this->trx(['invoice_number' => 'QR-BBB', 'order_type' => 'qr', 'table_number' => 'Meja-01', 'order_status' => 'diproses', 'payment_status' => 'pending']);
        $this->trx(['invoice_number' => 'POS-CCC', 'order_type' => 'kasir']);
        $this->trx(['invoice_number' => 'ALF-ONLINE', 'order_type' => 'online', 'order_status' => 'diproses']);
        $this->trx(['invoice_number' => 'CST-CUSTOM', 'order_type' => 'custom-order', 'order_status' => 'diproses']);

        $this->actingAs($kasir)->get('/kasir/riwayat')
            ->assertOk()
            ->assertSee('QR-AAA')
            ->assertSee('QR-BBB')
            ->assertDontSee('POS-CCC')
            ->assertDontSee('ALF-ONLINE')
            ->assertDontSee('CST-CUSTOM');

        $this->actingAs($kasir)->get('/kasir/riwayat?status=diproses')
            ->assertOk()
            ->assertSee('QR-BBB')
            ->assertDontSee('QR-AAA');

        $this->actingAs($kasir)->get('/kasir/riwayat?search=AAA')
            ->assertOk()
            ->assertSee('QR-AAA')
            ->assertDontSee('QR-BBB');
    }

    public function test_logout_ends_session(): void
    {
        $this->actingAs($this->kasir())->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
        $this->get('/kasir/dashboard')->assertRedirect('/login');
    }
}
