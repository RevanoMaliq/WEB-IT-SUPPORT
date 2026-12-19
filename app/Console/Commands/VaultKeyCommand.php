<?php

namespace App\Console\Commands;

use App\Services\VaultCipher;
use Illuminate\Console\Command;

class VaultKeyCommand extends Command
{
    protected $signature = 'vault:key {--show : Hanya tampilkan kunci tanpa menulis ke .env} {--force : Timpa kunci yang sudah ada}';

    protected $description = 'Membuat kunci enkripsi Password Vault (VAULT_KEY) dan menyimpannya di .env';

    public function handle(): int
    {
        $key = VaultCipher::generateKey();

        if ($this->option('show')) {
            $this->line($key);

            return self::SUCCESS;
        }

        $envPath = base_path('.env');
        if (! file_exists($envPath)) {
            $this->error('.env tidak ditemukan.');

            return self::FAILURE;
        }
        $env = file_get_contents($envPath);

        if (preg_match('/^VAULT_KEY=(.+)$/m', $env) && ! $this->option('force')) {
            $this->warn('VAULT_KEY sudah ada. Mengganti kunci akan membuat password tersimpan TIDAK BISA dibuka. Gunakan --force bila yakin (vault kosong).');

            return self::FAILURE;
        }

        $env = preg_match('/^VAULT_KEY=.*$/m', $env)
            ? preg_replace('/^VAULT_KEY=.*$/m', 'VAULT_KEY='.$key, $env)
            : rtrim($env).PHP_EOL.'VAULT_KEY='.$key.PHP_EOL;
        file_put_contents($envPath, $env);

        $this->info('VAULT_KEY berhasil dibuat. SIMPAN SALINAN KUNCI INI DI TEMPAT AMAN (offline) — tanpa kunci ini isi vault tidak bisa dipulihkan.');

        return self::SUCCESS;
    }
}
