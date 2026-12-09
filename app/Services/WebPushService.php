<?php

namespace App\Services;

use App\Models\OrderPushSubscription;
use App\Models\Transaction;
use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Psr\Http\Client\ClientInterface;

class WebPushService
{
    private ?ClientInterface $httpClient;

    public function __construct(?ClientInterface $httpClient = null)
    {
        $this->httpClient = $httpClient;
    }

    public function getPublicKey(): ?string
    {
        $key = trim((string) config('services.webpush.public_key', ''));

        return $key !== '' ? $key : null;
    }

    public function isConfigured(): bool
    {
        return $this->getPublicKey() !== null
            && trim((string) config('services.webpush.private_key', '')) !== '';
    }

    /**
     * Simpan / perbarui subscription Web Push khusus untuk satu pesanan.
     */
    public function saveSubscriptionForOrder(Transaction $transaction, array $subscriptionData): OrderPushSubscription
    {
        $endpoint = trim((string) ($subscriptionData['endpoint'] ?? ''));
        $publicKey = trim((string) ($subscriptionData['keys']['p256dh'] ?? ''));
        $authToken = trim((string) ($subscriptionData['keys']['auth'] ?? ''));
        $encoding = trim((string) ($subscriptionData['contentEncoding'] ?? 'aes128gcm')) ?: 'aes128gcm';

        return OrderPushSubscription::updateOrCreate(
            [
                'transaction_id' => $transaction->id,
                'endpoint_hash' => hash('sha256', $endpoint),
            ],
            [
                'endpoint' => $endpoint,
                'public_key' => $publicKey,
                'auth_token' => $authToken,
                'content_encoding' => $encoding,
            ]
        );
    }

    /**
     * Kirim Web Push saat status pesanan berubah ke: diproses, siap_disajikan, selesai, atau ditolak (dibatalkan).
     * Seluruh proses dibungkus try/catch agar kegagalan push tidak pernah menggagalkan perubahan status pesanan.
     */
    public function notifyOrderStatusChanged(Transaction $transaction, string $newStatus): void
    {
        $supportedStatuses = ['diproses', 'siap_disajikan', 'selesai', 'ditolak'];
        if (!in_array($newStatus, $supportedStatuses, true)) {
            return;
        }

        try {
            if (!$this->isConfigured()) {
                return;
            }

            $subscriptions = OrderPushSubscription::where('transaction_id', $transaction->id)->get();
            if ($subscriptions->isEmpty()) {
                return;
            }

            $shortCode = $transaction->short_code;
            $meja = $transaction->table_number ?? 'Meja-01';

            $messages = [
                'diproses' => [
                    'title' => 'AL-FAZZA • Pesanan Diproses',
                    'body' => "Pesanan Kode {$shortCode} ({$meja}) sekarang sedang diproses.",
                ],
                'siap_disajikan' => [
                    'title' => 'AL-FAZZA • Pesanan Siap Disajikan!',
                    'body' => "Pesanan Kode {$shortCode} ({$meja}) sudah siap disajikan.",
                ],
                'selesai' => [
                    'title' => 'AL-FAZZA • Pesanan Selesai',
                    'body' => "Pesanan Kode {$shortCode} ({$meja}) telah selesai. Selamat menikmati!",
                ],
                'ditolak' => [
                    'title' => 'AL-FAZZA • Pesanan Dibatalkan',
                    'body' => "Mohon maaf, pesanan Kode {$shortCode} ({$meja}) dibatalkan oleh kasir.",
                ],
            ];

            $copy = $messages[$newStatus];
            $relativeStatusUrl = route('order.status', [
                'invoice' => $transaction->invoice_number,
                'token' => $transaction->token,
            ], false);

            $payload = json_encode([
                'title' => $copy['title'],
                'body' => $copy['body'],
                'icon' => '/assets/img/logo.png',
                'badge' => '/assets/img/logo.png',
                'tag' => 'alfazza-order-' . $transaction->invoice_number,
                'status' => $newStatus,
                'short_code' => $shortCode,
                'url' => $relativeStatusUrl,
            ], JSON_UNESCAPED_UNICODE);

            if ($payload === false) {
                return;
            }

            $subject = trim((string) config('services.webpush.subject', 'mailto:admin@alfazzabakery.com'));
            if ($subject === '') {
                $subject = 'mailto:admin@alfazzabakery.com';
            }

            $auth = [
                'VAPID' => [
                    'subject' => $subject,
                    'publicKey' => (string) config('services.webpush.public_key'),
                    'privateKey' => (string) config('services.webpush.private_key'),
                ],
            ];

            $client = $this->httpClient ?? new GuzzleClient([
                'timeout' => 4,
                'connect_timeout' => 3,
                'http_errors' => false,
            ]);

            $webPush = new WebPush(
                $auth,
                ['TTL' => 300, 'urgency' => 'high'],
                $client,
                null,
                null,
                null,
                Log::channel()
            );

            $subMap = [];
            foreach ($subscriptions as $subModel) {
                $sub = Subscription::create([
                    'endpoint' => $subModel->endpoint,
                    'publicKey' => $subModel->public_key,
                    'authToken' => $subModel->auth_token,
                    'contentEncoding' => $subModel->content_encoding ?: 'aes128gcm',
                ]);
                $subMap[$subModel->endpoint] = $subModel;
                $webPush->queueNotification($sub, $payload);
            }

            foreach ($webPush->flush() as $report) {
                if ($report->isSubscriptionExpired()) {
                    $expiredEndpoint = $report->getEndpoint();
                    if (isset($subMap[$expiredEndpoint])) {
                        $subMap[$expiredEndpoint]->delete();
                    }
                } elseif (!$report->isSuccess()) {
                    Log::warning('Pengiriman Web Push tidak berhasil.', [
                        'invoice' => $transaction->invoice_number,
                        'reason' => $report->getReason(),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('WebPush exception (diabaikan agar status pesanan tetap aman): ' . $e->getMessage(), [
                'invoice' => $transaction->invoice_number,
                'status' => $newStatus,
            ]);
        }
    }

    /**
     * Kirim notifikasi Web Push untuk setiap pembaruan Riwayat Perjalanan Pesanan (online / kurir).
     */
    public function notifyTrackingUpdate(Transaction $transaction, string $title, string $body, string $status = 'update'): void
    {
        try {
            if (!$this->isConfigured()) {
                return;
            }

            $subscriptions = OrderPushSubscription::where('transaction_id', $transaction->id)->get();
            if ($subscriptions->isEmpty()) {
                return;
            }

            $relativeTrackUrl = route('tracking.index', [
                'invoice' => $transaction->invoice_number,
            ], false);

            $payload = json_encode([
                'title' => 'AL-FAZZA • ' . $title,
                'body' => $body,
                'icon' => '/assets/img/logo.png',
                'badge' => '/assets/img/logo.png',
                'tag' => 'alfazza-track-' . $transaction->invoice_number . '-' . $status,
                'status' => $status,
                'url' => $relativeTrackUrl,
            ], JSON_UNESCAPED_UNICODE);

            if ($payload === false) {
                return;
            }

            $subject = trim((string) config('services.webpush.subject', 'mailto:admin@alfazzabakery.com'));
            if ($subject === '') {
                $subject = 'mailto:admin@alfazzabakery.com';
            }

            $auth = [
                'VAPID' => [
                    'subject' => $subject,
                    'publicKey' => $this->getPublicKey(),
                    'privateKey' => trim((string) config('services.webpush.private_key', '')),
                ],
            ];

            $clientOptions = app()->environment('local') ? ['verify' => false] : [];
            $httpClient = $this->httpClient ?? new GuzzleClient($clientOptions);
            $webPush = new WebPush($auth, ['TTL' => 300], 10, $clientOptions, $httpClient);
            $webPush->setReuseVAPIDHeaders(true);

            $subMap = [];
            foreach ($subscriptions as $sub) {
                $subMap[$sub->endpoint] = $sub;
                $webPush->queueNotification(
                    Subscription::create([
                        'endpoint' => $sub->endpoint,
                        'publicKey' => $sub->public_key,
                        'authToken' => $sub->auth_token,
                        'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
                    ]),
                    $payload
                );
            }

            foreach ($webPush->flush() as $report) {
                if ($report->isSubscriptionExpired()) {
                    $expiredEndpoint = $report->getEndpoint();
                    if (isset($subMap[$expiredEndpoint])) {
                        $subMap[$expiredEndpoint]->delete();
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('WebPush tracking exception: ' . $e->getMessage());
        }
    }
}
