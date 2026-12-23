<?php

namespace Tests\Feature;

use App\Models\Device;
use Tests\TestCase;

class ImportPcTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $spec = ['Processor' => 'Intel Core i5', 'RAM' => '8 GB'];
        $this->file = tempnam(sys_get_temp_dir(), 'pc');
        file_put_contents($this->file, json_encode(['sumber' => 'Impor Tes', 'perangkat' => [
            ['lembar' => 'A', 'no' => 1, 'nama' => 'KASIR TES', 'kategori' => 'PC', 'lokasi' => 'NGL', 'pengguna' => 'Budi', 'spesifikasi' => $spec],
            ['lembar' => 'A', 'no' => 2, 'nama' => 'SERVER TES', 'kategori' => 'SRV', 'lokasi' => 'RKT', 'pengguna' => null, 'spesifikasi' => ['RAM' => '']],
        ]]));
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
        parent::tearDown();
    }

    public function test_preview_does_not_save(): void
    {
        $this->artisan('smileit:impor-pc', ['--file' => $this->file])->expectsOutputToContain('PRATINJAU')->assertSuccessful();
        $this->assertSame(0, Device::count());
    }

    public function test_save_is_safe_to_repeat(): void
    {
        $this->artisan('smileit:impor-pc', ['--file' => $this->file, '--simpan' => true])->assertSuccessful();
        $pc = Device::where('name', 'KASIR TES')->firstOrFail();
        $this->assertSame('NGL-PC-001', $pc->asset_code);
        $this->assertSame('Budi', $pc->assigned_to);
        $this->assertSame("Processor: Intel Core i5\nRAM: 8 GB", $pc->specifications);
        $this->assertSame(1, $pc->histories()->count());

        // Perubahan pengguna setelah impor tidak boleh tertimpa atau terduplikasi
        $pc->update(['name' => 'KASIR GANTI NAMA', 'assigned_to' => 'Siti']);
        $this->artisan('smileit:impor-pc', ['--file' => $this->file, '--simpan' => true])->assertSuccessful();
        $this->assertSame(2, Device::count());
        $this->assertSame('Siti', $pc->fresh()->assigned_to);
    }

    public function test_device_entered_by_hand_is_not_duplicated(): void
    {
        $this->makeDevice(['name' => 'KASIR TES']);
        $this->artisan('smileit:impor-pc', ['--file' => $this->file, '--simpan' => true])->assertSuccessful();
        $this->assertSame(1, Device::where('name', 'KASIR TES')->count());
    }

    public function test_cancel_only_trashes_imported_devices(): void
    {
        $manual = $this->makeDevice(['name' => 'PC MANUAL']);
        $this->artisan('smileit:impor-pc', ['--file' => $this->file, '--simpan' => true])->assertSuccessful();
        $this->artisan('smileit:impor-pc', ['--file' => $this->file, '--batal' => true])->assertSuccessful();
        $this->assertSame([$manual->id], Device::pluck('id')->all());
    }

    public function test_missing_file_fails(): void
    {
        $this->artisan('smileit:impor-pc', ['--file' => '/tidak/ada.json'])->assertFailed();
    }
}
