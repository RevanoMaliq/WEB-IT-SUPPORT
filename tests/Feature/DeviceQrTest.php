<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Issue;
use App\Services\QrCode;
use Tests\TestCase;

class DeviceQrTest extends TestCase
{
    private function payload(Device $device, array $over = []): array
    {
        return array_merge([
            'perangkat' => $device->qr_token, 'reporter' => 'Budi', 'reporter_contact' => '0812 3456 7890',
            'category' => 'hardware', 'priority' => 'tinggi', 'problem' => "Monitor mati total\nsudah coba cabut colok kabel.",
        ], $over);
    }

    public function test_every_device_gets_unique_random_token_and_url(): void
    {
        $a = $this->makeDevice(['ip_address' => '192.168.10.77']);
        $b = $this->makeDevice();
        $this->assertMatchesRegularExpression('/^[a-z2-9]{10}$/', $a->qr_token);
        $this->assertNotSame($a->qr_token, $b->qr_token);

        config(['smileit.qr_base_url' => 'http://192.168.10.5/']);
        $this->assertSame('http://192.168.10.5/lapor/p/'.$a->qr_token, $a->reportUrl());
        config(['smileit.qr_base_url' => null, 'app.url' => 'http://10.0.0.2']);
        $this->assertSame('http://10.0.0.2/lapor/p/'.$a->qr_token, $a->fresh()->reportUrl());

        $svg = QrCode::svg($a->reportUrl());
        $this->assertStringStartsWith('<svg', $svg);
        $this->assertStringContainsString('width="100%"', $svg);
    }

    public function test_scan_opens_prefilled_form_without_login_and_hides_sensitive_data(): void
    {
        $device = $this->makeDevice(['name' => 'PC Kasir Depan', 'room' => 'Front Office', 'ip_address' => '192.168.10.77', 'serial_number' => 'SN-RAHASIA']);
        $this->get('/lapor/p/'.$device->qr_token)
            ->assertOk()
            ->assertSee('PC Kasir Depan')->assertSee($device->asset_code)->assertSee('Front Office')
            ->assertSee('name="perangkat"', false)
            ->assertDontSee('name="location_id"', false)
            ->assertDontSee('192.168.10.77')->assertDontSee('SN-RAHASIA');
    }

    public function test_unknown_or_deleted_device_falls_back_to_normal_form(): void
    {
        $this->get('/lapor/p/tidakada99')->assertRedirect(route('tickets.create'));
        $device = $this->makeDevice();
        $device->delete();
        $this->get('/lapor/p/'.$device->qr_token)->assertRedirect(route('tickets.create'))->assertSessionHas('error');
        $this->get('/lapor/p/ABC!')->assertNotFound();
    }

    public function test_ticket_from_qr_links_device_and_location(): void
    {
        $device = $this->makeDevice(['location_id' => $this->location('RKT')->id]);
        // lokasi yang dikirim diabaikan: selalu mengikuti perangkat
        $this->post(route('tickets.store'), $this->payload($device, ['location_id' => $this->location('NGL')->id]))->assertRedirect();

        $issue = Issue::latest('id')->firstOrFail();
        $this->assertSame($device->id, $issue->device_id);
        $this->assertSame($this->location('RKT')->id, $issue->location_id);
        $this->assertSame('tiket', $issue->source);
        $this->assertSame('081234567890', $issue->reporter_contact);
        $this->assertSame('Monitor mati total', $issue->title); // judul otomatis dari baris pertama
        $this->assertNull($issue->reporter_department);
        $this->assertStringContainsString($device->asset_code, $issue->updates()->first()->note);

        // terlihat di riwayat perangkat & di sisi IT dengan link WhatsApp
        $this->actingAs($this->staff);
        $this->get(route('devices.show', $device))->assertSee('Monitor mati total');
        $this->get(route('issues.show', $issue))->assertSee('https://wa.me/6281234567890', false);
    }

    public function test_name_and_valid_phone_are_required(): void
    {
        $device = $this->makeDevice();
        $this->post(route('tickets.store'), $this->payload($device, ['reporter' => '', 'reporter_contact' => '']))
            ->assertSessionHasErrors(['reporter', 'reporter_contact']);
        $this->post(route('tickets.store'), $this->payload($device, ['reporter_contact' => 'hubungi saya']))
            ->assertSessionHasErrors(['reporter_contact' => 'No. HP/WA tidak valid. Tulis angka saja, contoh 081234567890.']);
        $this->post(route('tickets.store'), $this->payload($device, ['reporter_contact' => '+62 812-3456-7890']))->assertSessionHasNoErrors();
        $this->assertSame(1, Issue::count());
    }

    public function test_invalid_token_in_form_requires_location(): void
    {
        $device = $this->makeDevice();
        $this->post(route('tickets.store'), $this->payload($device, ['perangkat' => 'salahtoken1']))->assertSessionHasErrors('location_id');
    }

    public function test_label_page_access_and_content(): void
    {
        $aktif = $this->makeDevice(['name' => 'PC Desain 1']);
        $afkir = $this->makeDevice(['name' => 'PC Lama', 'status' => 'nonaktif']);

        $this->get(route('devices.labels'))->assertRedirect(route('login'));
        $this->actingAs($this->manager)->get(route('devices.labels'))->assertForbidden();

        config(['smileit.qr_base_url' => 'http://192.168.10.5']);
        $this->actingAs($this->staff)->get(route('devices.labels'))
            ->assertOk()->assertSee('PC Desain 1')->assertDontSee('PC Lama')
            ->assertSee('<svg', false)->assertDontSee('data-test="bad-base"', false);
        $this->get(route('devices.labels', ['ids' => [$afkir->id], 'ukuran' => 'besar']))
            ->assertOk()->assertSee('PC Lama')->assertDontSee('PC Desain 1')->assertSee('size-besar');

        config(['smileit.qr_base_url' => 'http://smile-it-center.test']);
        $this->get(route('devices.labels'))->assertSee('data-test="bad-base"', false);

        $this->get(route('devices.show', $aktif))->assertSee('QR Lapor Kendala')->assertSee('/lapor/p/'.$aktif->qr_token);
        $this->actingAs($this->manager)->get(route('devices.show', $aktif))->assertDontSee('QR Lapor Kendala');
    }
}
