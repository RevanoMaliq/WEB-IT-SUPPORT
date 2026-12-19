<?php

namespace App\Services;

use Illuminate\Encryption\Encrypter;
use RuntimeException;

/**
 * Enkripsi khusus Password Vault memakai AES-256-GCM dengan kunci terpisah dari APP_KEY (VAULT_KEY).
 * Dengan begitu kebocoran/rotasi APP_KEY tidak otomatis membuka isi vault.
 */
class VaultCipher
{
    private ?Encrypter $encrypter = null;

    public function encrypt(string $plain): string
    {
        return $this->encrypter()->encryptString($plain);
    }

    public function decrypt(string $payload): string
    {
        return $this->encrypter()->decryptString($payload);
    }

    public static function isConfigured(): bool
    {
        return (bool) config('smileit.vault.key');
    }

    public static function generateKey(): string
    {
        return 'base64:'.base64_encode(Encrypter::generateKey('aes-256-gcm'));
    }

    private function encrypter(): Encrypter
    {
        if ($this->encrypter) {
            return $this->encrypter;
        }
        $key = (string) config('smileit.vault.key');
        if ($key === '') {
            throw new RuntimeException('VAULT_KEY belum diatur. Jalankan: php artisan vault:key');
        }
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7));
        }

        return $this->encrypter = new Encrypter($key, 'aes-256-gcm');
    }
}
