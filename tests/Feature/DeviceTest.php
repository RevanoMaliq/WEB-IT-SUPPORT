<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Device;
use App\Models\DeviceCategory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeviceTest extends TestCase
{
    private function payload(array $over = []): array
    {
        return array_merge([
            'name' => 'MikroTik CCR1009', 'category_id' => DeviceCategory::where('code', 'MTK')->value('id'),
            'location_id' => $this->location('RKT')->id, 'condition' => 'baik', 'status' => 'aktif',
            'brand' => 'MikroTik', 'ip_address' => '192.168.88.1', 'mac_address' => 'aa-bb-cc-dd-ee-ff',
            'specifications' => "8 port\nRouterOS 7", 'purchase_price' => 5000000,
        ], $over);
    }

    public function test_staff_can_create_device_with_photo_and_attachment(): void
    {
        Storage::fake('local');
        $res = $this->actingAs($this->staff)->post(route('devices.store'), $this->payload([
            'photo' => UploadedFile::fake()->image('foto.jpg'),
            'attachments' => [UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf')],
        ]));
        $res->assertSessionHasNoErrors();
        $device = Device::first();
        $res->assertRedirect(route('devices.show', $device));
        $this->assertSame('RKT-MTK-001', $device->asset_code);
        $this->assertSame('AA:BB:CC:DD:EE:FF', $device->mac_address);
        $this->assertNotNull($device->photo_path);
        Storage::disk('local')->assertExists($device->photo_path);
        $this->assertCount(1, $device->attachments);
        $this->assertCount(1, $device->histories);
        $this->assertSame($this->staff->id, $device->created_by);
        $this->assertDatabaseHas('audit_logs', ['event' => 'created', 'auditable_type' => Device::class, 'auditable_id' => $device->id]);

        $this->get(route('devices.show', $device))->assertOk()->assertSee('RKT-MTK-001');
        $this->get(route('devices.photo', $device))->assertOk();
        $this->get(route('attachments.show', $device->attachments->first()))->assertOk();

        // kode aset berikutnya berurutan
        $this->post(route('devices.store'), $this->payload(['name' => 'MikroTik 2', 'ip_address' => null, 'mac_address' => null]));
        $this->assertDatabaseHas('devices', ['asset_code' => 'RKT-MTK-002']);
    }

    public function test_validation_errors(): void
    {
        $this->actingAs($this->staff)->post(route('devices.store'), ['name' => '', 'ip_address' => '999.1.1.1', 'mac_address' => 'zz'])
            ->assertSessionHasErrors(['name', 'category_id', 'location_id', 'ip_address', 'mac_address', 'condition']);
        $d = $this->makeDevice(['asset_code' => 'DUP-1']);
        $this->post(route('devices.store'), $this->payload(['asset_code' => 'DUP-1']))->assertSessionHasErrors('asset_code');
        $this->post(route('devices.store'), $this->payload(['attachments' => [UploadedFile::fake()->create('virus.exe', 10)]]))->assertSessionHasErrors('attachments.0');
    }

    public function test_update_records_history_and_audit(): void
    {
        $d = $this->makeDevice(['assigned_to' => 'Budi']);
        $this->actingAs($this->staff)->put(route('devices.update', $d), array_merge($d->only(['asset_code', 'name', 'category_id', 'condition', 'status']), [
            'location_id' => $this->location('MSI')->id, 'assigned_to' => 'Sari', 'condition' => 'rusak',
        ]))->assertRedirect(route('devices.show', $d));
        $types = $d->histories()->pluck('type')->all();
        $this->assertContains('mutasi', $types);
        $this->assertContains('kondisi', $types);
        $log = AuditLog::where('event', 'updated')->where('auditable_id', $d->id)->where('auditable_type', Device::class)->first();
        $this->assertSame('Budi', $log->old_values['assigned_to']);
        $this->assertSame('Sari', $log->new_values['assigned_to']);
    }

    public function test_search_and_filters(): void
    {
        $this->makeDevice(['name' => 'Printer Epson L3110', 'serial_number' => 'SN-XYZ']);
        $this->makeDevice(['name' => 'Server HP', 'location_id' => $this->location('SMK')->id]);
        $this->actingAs($this->manager);
        $this->get(route('devices.index', ['q' => 'SN-XYZ']))->assertSee('Printer Epson')->assertDontSee('Server HP');
        $this->get(route('devices.index', ['location' => $this->location('SMK')->id]))->assertSee('Server HP')->assertDontSee('Printer Epson');
        $this->get(route('search', ['q' => 'Epson']))->assertOk()->assertSee('Printer Epson');
    }

    public function test_soft_delete_and_restore_from_trash(): void
    {
        $d = $this->makeDevice();
        $this->actingAs($this->staff)->delete(route('devices.destroy', $d))->assertRedirect(route('devices.index'));
        $this->assertSoftDeleted($d);
        $this->actingAs($this->admin)->get(route('settings.trash.index', ['type' => 'perangkat']))->assertSee($d->asset_code);
        $this->post(route('settings.trash.restore', ['perangkat', $d->id]))->assertRedirect();
        $this->assertNotSoftDeleted($d);
        $this->assertDatabaseHas('audit_logs', ['event' => 'restored', 'auditable_id' => $d->id]);
    }

    public function test_history_add_and_remove(): void
    {
        $d = $this->makeDevice();
        $this->actingAs($this->staff)->post(route('devices.history.store', $d), ['date' => today()->toDateString(), 'type' => 'upgrade', 'description' => 'Upgrade RAM 16GB']);
        $h = $d->histories()->where('type', 'upgrade')->first();
        $this->assertNotNull($h);
        $this->delete(route('devices.history.destroy', [$d, $h]));
        $this->assertDatabaseMissing('device_histories', ['id' => $h->id]);
    }
}
