<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\VaultEntry;
use App\Services\VaultCipher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Pemeriksaan kesiapan server sebelum/selama produksi. */
class CheckCommand extends Command
{
    protected $signature = 'smileit:check';

    protected $description = 'Periksa kesiapan server Smile IT Center (PHP, database, folder, kunci, batas upload, keamanan)';

    private int $fail = 0;
    private int $warn = 0;

    public function handle(): int
    {
        $this->info('Pemeriksaan Smile IT Center');
        $this->newLine();

        $this->check('PHP >= 8.3', version_compare(PHP_VERSION, '8.3.0', '>='), 'Versi sekarang '.PHP_VERSION);
        foreach (['pdo_mysql', 'mbstring', 'openssl', 'gd', 'zip', 'intl', 'fileinfo', 'xml', 'curl'] as $ext) {
            $this->check("Ekstensi PHP $ext", extension_loaded($ext), 'Aktifkan extension='.$ext.' di php.ini', $ext === 'intl' ? 'warn' : 'fail');
        }

        $dbOk = false;
        try {
            DB::connection()->getPdo();
            $dbOk = true;
            $this->check('Koneksi database', true);
            $this->check('Tabel sudah dimigrasi', DB::getSchemaBuilder()->hasTable('issues') && DB::getSchemaBuilder()->hasColumn('issues', 'source'), 'Jalankan: php artisan migrate --force');
            $this->check('Ada akun Administrator IT aktif', User::where('role', 'admin')->where('is_active', true)->exists(), 'Jalankan: php artisan db:seed --force');
        } catch (Throwable $e) {
            $this->check('Koneksi database', false, $e->getMessage());
        }

        $this->check('APP_KEY terisi', (bool) config('app.key'), 'Jalankan: php artisan key:generate');
        $vaultOk = VaultCipher::isConfigured();
        $this->check('VAULT_KEY terisi', $vaultOk, 'Jalankan: php artisan vault:key');
        if ($vaultOk) {
            try {
                $c = app(VaultCipher::class);
                $ok = $c->decrypt($c->encrypt('tes')) === 'tes';
                $sample = $dbOk && DB::getSchemaBuilder()->hasTable('vault_entries') ? VaultEntry::first() : null;
                if ($sample) {
                    $sample->revealSecret();
                }
                $this->check('VAULT_KEY cocok dengan data vault', $ok);
            } catch (Throwable) {
                $this->check('VAULT_KEY cocok dengan data vault', false, 'Kunci berbeda dengan kunci saat data disimpan! Pulihkan VAULT_KEY dari backup .env');
            }
        }

        $this->check('APP_DEBUG mati di produksi', ! config('app.debug') || app()->environment('local'), 'Set APP_DEBUG=false di .env (mode debug membocorkan detail error)', 'warn');
        $this->check('APP_ENV=production', app()->environment('production'), 'Set APP_ENV=production', 'warn');
        $qrBase = config('smileit.qr_base_url') ?: config('app.url');
        $qrHost = (string) parse_url((string) $qrBase, PHP_URL_HOST);
        $this->check("Alamat QR label bisa dibuka dari HP ($qrBase)", $qrHost !== '' && ! in_array($qrHost, ['localhost', '127.0.0.1', '::1']) && ! str_ends_with($qrHost, '.test') && ! str_ends_with($qrHost, '.local'),
            'Isi APP_URL atau QR_BASE_URL dengan alamat IP server, mis. http://192.168.10.5 (localhost/.test tidak bisa dibuka dari HP)', 'warn');
        $this->check('Pembatasan IP (ALLOWED_IPS) diisi', ! empty(config('smileit.allowed_ips')), 'Isi ALLOWED_IPS dengan subnet LAN & VPN, atau batasi lewat firewall', 'warn');

        foreach ([storage_path('app/private'), storage_path('framework/sessions'), storage_path('framework/views'), storage_path('logs'), base_path('bootstrap/cache')] as $dir) {
            if (! is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $this->check('Folder dapat ditulis: '.str_replace(base_path().DIRECTORY_SEPARATOR, '', $dir), is_writable($dir), 'Beri izin tulis untuk user web server');
        }
        try {
            Storage::disk('local')->put('.write-test', 'ok');
            Storage::disk('local')->delete('.write-test');
            $this->check('Penyimpanan lampiran berfungsi', true);
        } catch (Throwable $e) {
            $this->check('Penyimpanan lampiran berfungsi', false, $e->getMessage());
        }

        $this->check('Aset tampilan (public/build) ada', file_exists(public_path('build/manifest.json')), 'Salin folder public/build atau jalankan npm run build');

        $up = ini_get('upload_max_filesize');
        $post = ini_get('post_max_size');
        $this->check("Batas upload PHP memadai (upload_max_filesize=$up, post_max_size=$post)", ini_bytes($up) >= 20 * 1024 ** 2 && ini_bytes($post) >= 25 * 1024 ** 2,
            'Disarankan upload_max_filesize=20M dan post_max_size=100M di php.ini (batas efektif sekarang '.human_kb(upload_limit_kb()).')', 'warn');

        $this->newLine();
        if ($this->fail) {
            $this->error("{$this->fail} masalah wajib diperbaiki, {$this->warn} peringatan.");

            return self::FAILURE;
        }
        $this->info($this->warn ? "Siap dipakai dengan {$this->warn} peringatan." : 'Semua pemeriksaan lulus.');

        return self::SUCCESS;
    }

    private function check(string $label, bool $ok, string $hint = '', string $level = 'fail'): void
    {
        if ($ok) {
            $this->line("  <fg=green>[OK]</>    $label");

            return;
        }
        if ($level === 'warn') {
            $this->warn++;
            $this->line("  <fg=yellow>[CEK]</>   $label".($hint ? " — $hint" : ''));
        } else {
            $this->fail++;
            $this->line("  <fg=red>[GAGAL]</> $label".($hint ? " — $hint" : ''));
        }
    }
}
