<?php

namespace Tests\Feature;

use App\Models\OrderPushSubscription;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Services\WebPushService;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Minishlink\WebPush\VAPID;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Tests\TestCase;

class WebPushNotificationTest extends TestCase
{
    use RefreshDatabase;

    private array $vapidKeys;

    protected function setUp(): void
    {
        parent::setUp();

        $this->vapidKeys = VAPID::createVapidKeys();
        config([
            'services.webpush.subject' => 'mailto:test@alfazzabakery.com',
            'services.webpush.public_key' => $this->vapidKeys['publicKey'],
            'services.webpush.private_key' => $this->vapidKeys['privateKey'],
        ]);
    }

    private function createSampleBrowserKeys(): array
    {
        // Browser ECDH P-256 public key memiliki format identik (65 byte uncompressed Base64URL)
        $ephemeral = VAPID::createVapidKeys();

        return [
            'p256dh' => $ephemeral['publicKey'],
            'auth' => rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '='),
        ];
    }

    private function createOrder(string $customer = 'Andi'): Transaction
    {
        $product = Product::create([
            'kategori' => 'Roti',
            'nama' => 'Roti Coklat',
            'tipe' => 'reguler',
            'harga' => 20000,
            'gambar' => 'assets/img/logo.png',
            'stok' => 20,
        ]);

        $res = $this->postJson('/order/meja-01', [
            'items' => [['id' => $product->id, 'qty' => 2]],
            'payment_method' => 'Bayar di Kasir',
            'customer_name' => $customer,
        ])->assertOk();

        return Transaction::where('invoice_number', $res->json('invoice_number'))->firstOrFail();
    }

    public function test_status_page_renders_opt_in_button_and_keeps_private_vapid_key_secret(): void
    {
        $tx = $this->createOrder();

        $res = $this->get(route('order.status', ['invoice' => $tx->invoice_number, 'token' => $tx->token]));
        $res->assertOk()
            ->assertSee('Aktifkan Notifikasi')
            ->assertSee('btn-enable-push', false)
            ->assertSee($this->vapidKeys['publicKey'], false)
            ->assertDontSee($this->vapidKeys['privateKey'], false);

        $this->assertFileExists(public_path('sw-order-push.js'));
        $swContent = (string) file_get_contents(public_path('sw-order-push.js'));
        $this->assertStringContainsString("addEventListener('push'", $swContent);
        $this->assertStringContainsString("addEventListener('notificationclick'", $swContent);
    }

    public function test_subscription_is_stored_per_order_and_protected_by_token(): void
    {
        $txA = $this->createOrder('Pelanggan A');
        $txB = $this->createOrder('Pelanggan B');
        $keys = $this->createSampleBrowserKeys();

        $payload = [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/sample-device-endpoint-1',
            'keys' => $keys,
            'contentEncoding' => 'aes128gcm',
        ];

        // Token salah harus ditolak
        $this->postJson(route('order.status.push.subscribe', ['invoice' => $txA->invoice_number, 'token' => 'salah']), $payload)
            ->assertForbidden();

        // Simpan untuk Pesanan A (klik ulang hanya update, tidak duplikat)
        $this->postJson(route('order.status.push.subscribe', ['invoice' => $txA->invoice_number, 'token' => $txA->token]), $payload)
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->postJson(route('order.status.push.subscribe', ['invoice' => $txA->invoice_number, 'token' => $txA->token]), $payload)
            ->assertOk();

        // Browser yang sama subscribe juga pada Pesanan B -> tersimpan terpisah per pesanan
        $this->postJson(route('order.status.push.subscribe', ['invoice' => $txB->invoice_number, 'token' => $txB->token]), $payload)
            ->assertOk();

        $this->assertSame(1, OrderPushSubscription::where('transaction_id', $txA->id)->count());
        $this->assertSame(1, OrderPushSubscription::where('transaction_id', $txB->id)->count());
        $this->assertDatabaseCount('order_push_subscriptions', 2);
    }

    public function test_sends_vapid_push_for_diproses_siap_disajikan_selesai_and_dibatalkan(): void
    {
        $sentRequests = [];
        $mockHttpClient = new class($sentRequests) implements ClientInterface {
            public array $captured;
            public function __construct(array &$captured)
            {
                $this->captured = &$captured;
            }
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->captured[] = $request;
                return new Response(201);
            }
        };

        $this->app->bind(WebPushService::class, fn () => new WebPushService($mockHttpClient));

        $kasir = User::factory()->create(['role' => 'kasir']);
        $tx1 = $this->createOrder('Budi');
        $tx2 = $this->createOrder('Siti');

        $this->postJson(route('order.status.push.subscribe', ['invoice' => $tx1->invoice_number, 'token' => $tx1->token]), [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/endpoint-tx1',
            'keys' => $this->createSampleBrowserKeys(),
        ])->assertOk();

        $this->postJson(route('order.status.push.subscribe', ['invoice' => $tx2->invoice_number, 'token' => $tx2->token]), [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/endpoint-tx2',
            'keys' => $this->createSampleBrowserKeys(),
        ])->assertOk();

        // 1. Terima Pembayaran pada tx1 -> status jadi diproses -> kirim 1 push khusus ke endpoint-tx1
        $this->actingAs($kasir)->patch(route('kasir.qr.acceptPayment', $tx1->id))->assertRedirect();
        $this->assertCount(1, $sentRequests);
        $this->assertSame('https://fcm.googleapis.com/fcm/send/endpoint-tx1', (string) $sentRequests[0]->getUri());
        $this->assertStringStartsWith('vapid ', $sentRequests[0]->getHeaderLine('Authorization'));

        // 2. Ubah status tx1 -> siap_disajikan -> kirim push ke-2
        $this->actingAs($kasir)->patch(route('kasir.qr.updateStatus', $tx1->id), [
            'order_status' => 'siap_disajikan',
        ])->assertRedirect();
        $this->assertCount(2, $sentRequests);

        // 3. Ubah status tx1 -> selesai -> kirim push ke-3
        $this->actingAs($kasir)->patch(route('kasir.qr.updateStatus', $tx1->id), [
            'order_status' => 'selesai',
        ])->assertRedirect();
        $this->assertCount(3, $sentRequests);

        // 4. Batalkan pesanan belum lunas tx2 -> status jadi ditolak (dibatalkan) -> kirim push ke endpoint-tx2
        $this->actingAs($kasir)->patch(route('kasir.qr.reject', $tx2->id))->assertRedirect();
        $this->assertCount(4, $sentRequests);
        $this->assertSame('https://fcm.googleapis.com/fcm/send/endpoint-tx2', (string) $sentRequests[3]->getUri());
    }

    public function test_push_failure_or_expired_subscription_never_breaks_order_status_change(): void
    {
        $failingClient = new class implements ClientInterface {
            private int $callCount = 0;
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->callCount++;
                if ($this->callCount === 1) {
                    // Simulasikan subscription sudah kedaluwarsa (410 Gone)
                    return new Response(410, [], 'Subscription expired');
                }
                // Simulasikan kegagalan jaringan PSR-18 pada panggilan berikutnya
                throw new class('Network unreachable') extends \RuntimeException implements ClientExceptionInterface {};
            }
        };

        $this->app->bind(WebPushService::class, fn () => new WebPushService($failingClient));

        $kasir = User::factory()->create(['role' => 'kasir']);
        $tx = $this->createOrder('Rina');

        $this->postJson(route('order.status.push.subscribe', ['invoice' => $tx->invoice_number, 'token' => $tx->token]), [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/expired-endpoint',
            'keys' => $this->createSampleBrowserKeys(),
        ])->assertOk();
        $this->postJson(route('order.status.push.subscribe', ['invoice' => $tx->invoice_number, 'token' => $tx->token]), [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/failing-network-endpoint',
            'keys' => $this->createSampleBrowserKeys(),
        ])->assertOk();

        // Meskipun 410 & network error terjadi saat kirim push, perubahan status ke Lunas & Diproses TETAP BERHASIL!
        $this->actingAs($kasir)->patch(route('kasir.qr.acceptPayment', $tx->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transactions', [
            'id' => $tx->id,
            'payment_status' => 'success',
            'order_status' => 'diproses',
        ]);

        // Endpoint yang 410 otomatis dibersihkan, yang gagal jaringan tetap ada
        $this->assertDatabaseMissing('order_push_subscriptions', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/expired-endpoint',
        ]);
        $this->assertDatabaseHas('order_push_subscriptions', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/failing-network-endpoint',
        ]);

        // Lanjut ke siap_disajikan meskipun push kembali gagal jaringan -> status pesanan tetap berubah normal!
        $this->actingAs($kasir)->patch(route('kasir.qr.updateStatus', $tx->id), [
            'order_status' => 'siap_disajikan',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('transactions', [
            'id' => $tx->id,
            'order_status' => 'siap_disajikan',
        ]);
    }
}
