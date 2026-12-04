<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

class GenerateVapidKeysCommand extends Command
{
    protected $signature = 'webpush:vapid {--force : Timpa kunci VAPID yang sudah ada di .env}';

    protected $description = 'Generate pasangan kunci VAPID (public & private) dan simpan ke file .env';

    public function handle(): int
    {
        $envPath = base_path('.env');
        if (!file_exists($envPath)) {
            $this->error('File .env tidak ditemukan.');
            return self::FAILURE;
        }

        $envContent = (string) file_get_contents($envPath);
        $hasPublic = preg_match('/^VAPID_PUBLIC_KEY=\S+/m', $envContent) === 1;
        $hasPrivate = preg_match('/^VAPID_PRIVATE_KEY=\S+/m', $envContent) === 1;

        if ($hasPublic && $hasPrivate && !$this->option('force')) {
            $this->info('Kunci VAPID sudah terpasang di .env (gunakan --force untuk mengganti).');
            return self::SUCCESS;
        }

        $keys = VAPID::createVapidKeys();
        $entries = [
            'VAPID_SUBJECT' => 'mailto:admin@alfazzabakery.com',
            'VAPID_PUBLIC_KEY' => $keys['publicKey'],
            'VAPID_PRIVATE_KEY' => $keys['privateKey'],
        ];

        foreach ($entries as $key => $value) {
            if (preg_match('/^' . preg_quote($key, '/') . '=.*$/m', $envContent)) {
                if ($key === 'VAPID_SUBJECT' && preg_match('/^VAPID_SUBJECT=\S+/m', $envContent) && !$this->option('force')) {
                    continue;
                }
                $envContent = (string) preg_replace(
                    '/^' . preg_quote($key, '/') . '=.*$/m',
                    $key . '=' . $value,
                    $envContent
                );
            } else {
                $envContent = rtrim($envContent, "\r\n") . PHP_EOL . $key . '=' . $value . PHP_EOL;
            }
        }

        file_put_contents($envPath, $envContent);

        $this->info('Pasangan kunci VAPID berhasil dibuat dan disimpan ke .env (kunci privat tetap aman di server).');

        return self::SUCCESS;
    }
}
