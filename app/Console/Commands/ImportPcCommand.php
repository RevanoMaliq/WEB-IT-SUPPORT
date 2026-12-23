<?php

namespace App\Console\Commands;

use App\Models\Device;
use App\Models\DeviceCategory;
use App\Models\Location;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Impor daftar PC dari database/data/daftar-pc.json ke Inventaris IT. Aman dijalankan ulang. */
class ImportPcCommand extends Command
{
    protected $signature = 'smileit:impor-pc
        {--simpan : Simpan ke database (tanpa opsi ini hanya pratinjau)}
        {--batal : Pindahkan semua perangkat hasil impor ini ke Sampah}
        {--file= : Lokasi file data, bawaannya database/data/daftar-pc.json}';

    protected $description = 'Impor daftar PC ke Inventaris IT (pratinjau dulu, tambahkan --simpan untuk menyimpan)';

    private array $nextNumber = [];

    public function handle(): int
    {
        if ($this->option('simpan') && $this->option('batal')) {
            $this->error('Pilih salah satu: --simpan atau --batal.');

            return self::FAILURE;
        }

        $file = $this->option('file') ?: database_path('data/daftar-pc.json');
        if (! is_file($file)) {
            $this->error("File data tidak ditemukan: $file");

            return self::FAILURE;
        }
        $data = json_decode(file_get_contents($file), true);
        if (! is_array($data) || empty($data['sumber']) || empty($data['perangkat'])) {
            $this->error("Isi file data tidak valid: $file");

            return self::FAILURE;
        }

        // Agar "dibuat oleh" dan log audit terisi
        $admin = User::where('role', 'admin')->orderBy('id')->first();
        if ($admin) {
            auth()->setUser($admin);
        }

        return $this->option('batal') ? $this->cancel($data['sumber']) : $this->import($data, $admin);
    }

    private function cancel(string $source): int
    {
        $devices = Device::where('notes', 'like', "%[$source:%")->get();
        DB::transaction(fn () => $devices->each->delete());
        $this->info($devices->count().' perangkat hasil impor dipindahkan ke Sampah.');

        return self::SUCCESS;
    }

    private function import(array $data, ?User $admin): int
    {
        $rows = collect($data['perangkat']);
        $locations = Location::whereIn('code', $rows->pluck('lokasi')->unique())->get()->keyBy('code');
        $categories = DeviceCategory::whereIn('code', $rows->pluck('kategori')->unique())->get()->keyBy('code');
        $missing = $rows->pluck('lokasi')->unique()->diff($locations->keys())
            ->merge($rows->pluck('kategori')->unique()->diff($categories->keys()));
        if ($missing->isNotEmpty()) {
            $this->error('Kode lokasi/kategori belum ada di Pengaturan: '.$missing->implode(', ').'. Tidak ada yang disimpan.');

            return self::FAILURE;
        }

        $new = [];
        $skipped = [];
        foreach ($rows as $r) {
            $location = $locations[$r['lokasi']];
            $marker = "[{$data['sumber']}: {$r['lembar']} no. {$r['no']}]";
            $same = Device::where('notes', 'like', "%$marker%")->first()
                ?? Device::where('location_id', $location->id)->where('name', $r['nama'])->first();
            if ($same) {
                $skipped[] = "{$r['nama']}: sudah ada ({$same->asset_code})";

                continue;
            }

            $spec = array_filter($r['spesifikasi']);
            $new[] = [
                'asset_code' => $this->assetCode($r['lokasi'], $r['kategori']),
                'name' => $r['nama'],
                'category_id' => $categories[$r['kategori']]->id,
                'location_id' => $location->id,
                'specifications' => implode("\n", array_map(fn ($k, $v) => "$k: $v", array_keys($spec), $spec)) ?: null,
                'assigned_to' => $r['pengguna'],
                'condition' => 'baik',
                'status' => 'aktif',
                'notes' => $marker.($spec ? '' : "\nSpesifikasi belum diisi di Excel."),
            ];
        }

        if ($new) {
            $this->table(['Kode aset', 'Nama', 'Pengguna'], array_map(fn ($d) => [$d['asset_code'], $d['name'], $d['assigned_to'] ?? '-'], $new));
        }
        if ($skipped) {
            $this->line('Dilewati ('.count($skipped).'):');
            foreach ($skipped as $s) {
                $this->line("  $s");
            }
        }

        if (! $new) {
            $this->info('Tidak ada perangkat baru untuk diimpor.');

            return self::SUCCESS;
        }
        if (! $this->option('simpan')) {
            $this->warn(count($new).' perangkat siap diimpor. INI PRATINJAU, belum ada yang disimpan. Tambahkan --simpan untuk menyimpan.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($new, $locations, $admin) {
            foreach ($new as $d) {
                $device = Device::create($d);
                $device->histories()->create([
                    'date' => today(), 'type' => 'pembelian', 'user_id' => $admin?->id,
                    'description' => 'Perangkat didaftarkan di '.$locations->firstWhere('id', $d['location_id'])->name
                        .($d['assigned_to'] ? ', pengguna: '.$d['assigned_to'] : '').' (impor Excel).',
                ]);
            }
        });
        $this->info(count($new).' perangkat BERHASIL disimpan. Cek di menu Inventaris IT.');

        return self::SUCCESS;
    }

    /** Nomor urut melanjutkan kode terakhir, termasuk yang ada di Sampah karena kode aset harus unik. */
    private function assetCode(string $location, string $category): string
    {
        $prefix = "$location-$category-";
        $this->nextNumber[$prefix] ??= Device::withTrashed()->where('asset_code', 'like', $prefix.'%')->pluck('asset_code')
            ->map(fn ($c) => (int) substr($c, strlen($prefix)))->max() ?? 0;

        return $prefix.str_pad((string) ++$this->nextNumber[$prefix], 3, '0', STR_PAD_LEFT);
    }
}
