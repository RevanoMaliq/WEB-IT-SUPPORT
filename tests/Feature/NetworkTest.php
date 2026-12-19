<?php

namespace Tests\Feature;

use App\Models\IpAddress;
use App\Models\NetworkDocument;
use App\Models\NetworkLink;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NetworkTest extends TestCase
{
    public function test_ip_crud_and_uniqueness_per_location(): void
    {
        $loc = $this->location();
        $data = ['location_id' => $loc->id, 'ip_address' => '192.168.1.10', 'type' => 'static', 'hostname' => 'nas-01', 'mac_address' => '00:11:22:33:44:55', 'gateway' => '192.168.1.1'];
        $this->actingAs($this->staff)->post(route('network.ips.store'), $data)->assertRedirect(route('network.ips.index'));
        $this->post(route('network.ips.store'), $data)->assertSessionHasErrors('ip_address');
        $this->post(route('network.ips.store'), ['location_id' => $this->location('RKT')->id] + $data)->assertSessionHasNoErrors();
        $this->assertSame(2, IpAddress::count());
        $ip = IpAddress::first();
        $this->get(route('network.ips.edit', $ip))->assertOk();
        $this->put(route('network.ips.update', $ip), array_merge($data, ['hostname' => 'nas-utama']))->assertRedirect();
        $this->get(route('network.ips.index', ['q' => 'nas-utama']))->assertSee('192.168.1.10');
        $this->delete(route('network.ips.destroy', $ip));
        $this->assertSoftDeleted($ip);
        $this->post(route('network.ips.store'), $data)->assertSessionHasNoErrors(); // boleh dipakai lagi setelah dihapus
    }

    public function test_links_and_documents(): void
    {
        Storage::fake('local');
        $this->actingAs($this->staff)->post(route('network.links.store'), [
            'name' => 'VPN Ngagel - Rungkut', 'type' => 'vpn', 'from_location_id' => $this->location()->id, 'to_location_id' => $this->location('RKT')->id,
            'protocol' => 'L2TP/IPsec', 'endpoint' => '203.0.113.5', 'status' => 'aktif',
        ])->assertRedirect();
        $link = NetworkLink::first();
        $this->get(route('network.links.show', $link))->assertOk()->assertSee('203.0.113.5');
        $this->actingAs($this->manager)->get(route('network.links.show', $link))->assertOk()->assertDontSee('203.0.113.5');

        $this->actingAs($this->staff)->post(route('network.documents.store'), [
            'title' => 'Backup CCR Ngagel', 'type' => 'backup', 'location_id' => $this->location()->id, 'content' => '<div>backup <script>x</script></div>',
            'attachments' => [UploadedFile::fake()->create('ccr.rsc', 5, 'text/plain'), UploadedFile::fake()->create('ccr.backup', 5, 'application/octet-stream')],
        ])->assertRedirect();
        $doc = NetworkDocument::first();
        $this->assertStringNotContainsString('<script', $doc->content);
        $this->assertCount(2, $doc->attachments);
        $this->get(route('attachments.show', $doc->attachments->first()))->assertOk();
        $this->delete(route('attachments.destroy', $doc->attachments->first()))->assertRedirect();
        $this->assertCount(1, $doc->fresh()->attachments);
    }
}
