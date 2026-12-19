<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Symfony\Component\Process\Process;
use ZipArchive;

/**
 * Backup lintas platform (Windows/Laragon & Linux): database + lampiran + .env dalam satu file ZIP.
 * Jadwalkan harian lewat Task Scheduler (Windows) atau cron (Linux).
 */
class BackupCommand extends Command
{
    protected $signature = 'smileit:backup {--path= : Folder tujuan (default BACKUP_PATH atau storage/backups)}';

    protected $description = 'Backup database, file lampiran, dan .env Smile IT Center ke file ZIP';

    public function handle(): int
    {
        $dir = rtrim($this->option('path') ?: config('smileit.backup_path'), '\\/');
        File::ensureDirectoryExists($dir);
        $stamp = now()->format('Ymd-His');
        $sqlFile = $dir.DIRECTORY_SEPARATOR."database-$stamp.sql";
        $zipFile = $dir.DIRECTORY_SEPARATOR."smileit-backup-$stamp.zip";
        $db = config('database.connections.'.config('database.default'));

        // 1. Dump database (password lewat environment, tidak tampil di daftar proses)
        $process = new Process([
            config('smileit.mysqldump'), '--host='.$db['host'], '--port='.$db['port'], '--user='.$db['username'],
            '--single-transaction', '--routines', '--no-tablespaces', '--default-character-set=utf8mb4', '--result-file='.$sqlFile, $db['database'],
        ], null, ['MYSQL_PWD' => (string) $db['password']]);
        $process->setTimeout(900)->run();
        if (! $process->isSuccessful() || ! file_exists($sqlFile) || filesize($sqlFile) === 0) {
            @unlink($sqlFile);
            $this->error('mysqldump gagal: '.trim($process->getErrorOutput() ?: $process->getOutput()));
            $this->line('Atur MYSQLDUMP_PATH di .env ke lokasi mysqldump (Laragon: C:\\laragon\\bin\\mysql\\<versi>\\bin\\mysqldump.exe).');

            return self::FAILURE;
        }

        // 2. ZIP: database + storage/app/private + .env
        $zip = new ZipArchive;
        if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->error("Tidak dapat membuat $zipFile");

            return self::FAILURE;
        }
        $zip->addFile($sqlFile, 'database.sql');
        if (file_exists(base_path('.env'))) {
            $zip->addFile(base_path('.env'), 'env.backup');
        }
        $private = storage_path('app/private');
        if (is_dir($private)) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($private, RecursiveDirectoryIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if ($file->isFile()) {
                    $zip->addFile($file->getPathname(), 'storage-private/'.str_replace('\\', '/', substr($file->getPathname(), strlen($private) + 1)));
                }
            }
        }
        $zip->close();
        @unlink($sqlFile);

        // 3. Hapus backup lama
        $keep = config('smileit.backup_keep_days');
        foreach (glob($dir.DIRECTORY_SEPARATOR.'smileit-backup-*.zip') as $old) {
            if (filemtime($old) < now()->subDays($keep)->getTimestamp()) {
                @unlink($old);
            }
        }

        $this->info('Backup selesai: '.$zipFile.' ('.human_kb((int) (filesize($zipFile) / 1024)).')');
        $this->warn('File ini berisi .env (APP_KEY & VAULT_KEY). Simpan di lokasi aman dan salin ke perangkat lain.');

        return self::SUCCESS;
    }
}
