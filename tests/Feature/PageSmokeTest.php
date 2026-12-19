<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\AuditLog;
use App\Models\DeviceCategory;
use App\Models\IpAddress;
use App\Models\Issue;
use App\Models\KbArticle;
use App\Models\KbCategory;
use App\Models\Maintenance;
use App\Models\NetworkDocument;
use App\Models\NetworkLink;
use App\Models\VaultEntry;
use Database\Seeders\KnowledgeBaseSeeder;
use Tests\TestCase;

/** Memastikan seluruh halaman tampil tanpa error untuk setiap role. */
class PageSmokeTest extends TestCase
{
    public function test_every_page_renders_for_each_role(): void
    {
        $this->actingAs($this->admin);
        $this->seed(KnowledgeBaseSeeder::class);
        $device = $this->makeDevice(['ip_address' => '192.168.1.5', 'specifications' => 'i5', 'warranty_until' => today()->subDay(), 'purchase_price' => 1000]);
        $issue = Issue::create(['reported_at' => today(), 'location_id' => $device->location_id, 'device_id' => $device->id, 'title' => 'PC mati', 'problem' => 'Tidak menyala', 'solution' => 'Ganti PSU', 'priority' => 'kritis', 'handled_by' => $this->staff->id]);
        $issue->updates()->create(['user_id' => $this->staff->id, 'note' => 'Dicek', 'status_from' => 'open', 'status_to' => 'in_progress']);
        $ip = IpAddress::create(['location_id' => $device->location_id, 'device_id' => $device->id, 'ip_address' => '192.168.1.5', 'type' => 'static']);
        $link = NetworkLink::create(['name' => 'VPN NGL-RKT', 'type' => 'vpn', 'from_location_id' => $device->location_id, 'to_location_id' => $this->location('RKT')->id, 'router_device_id' => $device->id]);
        $doc = NetworkDocument::create(['title' => 'Topologi', 'type' => 'topologi', 'content' => '<div>topo</div>']);
        $vault = new VaultEntry(['name' => 'WiFi Kantor', 'category' => 'wifi', 'access_level' => 'staff']);
        $vault->setSecret('x');
        $vault->setSecretNotes('y');
        $vault->save();
        $maint = Maintenance::create(['title' => 'Cek server', 'type' => 'preventif', 'location_id' => $device->location_id, 'device_id' => $device->id, 'scheduled_date' => today()->subDay(), 'checklist' => [['label' => 'A', 'done' => true, 'note' => 'ok']], 'technician_id' => $this->staff->id]);
        $act = Activity::create(['date' => today(), 'user_id' => $this->staff->id, 'location_id' => $device->location_id, 'category' => 'support', 'title' => 'Bantu user', 'status' => 'berlanjut', 'follow_up' => 'Cek lagi', 'issue_id' => $issue->id, 'start_time' => '08:00', 'end_time' => '09:30']);
        $article = KbArticle::first();
        $version = $article->versions()->first();
        $log = AuditLog::whereNotNull('new_values')->first();

        $common = [
            route('dashboard'), route('dashboard', ['location' => $device->location_id]), route('search', ['q' => 'PC']),
            route('profile.edit'),
            route('devices.index'), route('devices.index', ['q' => 'x', 'condition' => 'baik']), route('devices.show', $device),
            route('issues.index'), route('issues.index', ['status' => 'semua']), route('issues.show', $issue),
            route('network.ips.index'), route('network.links.index'), route('network.links.show', $link),
            route('network.documents.index'), route('network.documents.show', $doc),
            route('maintenances.index'), route('maintenances.index', ['status' => 'terlambat']), route('maintenances.show', $maint),
            route('kb.index'), route('kb.index', ['category' => $article->category_id]), route('kb.show', $article), route('kb.versions.show', [$article, $version]), route('kb.print', $article),
            route('activities.index'), route('reports.index'),
        ];
        $editor = [
            route('devices.create'), route('devices.edit', $device), route('issues.create'), route('issues.create', ['device' => $device->id]), route('issues.edit', $issue),
            route('network.ips.create'), route('network.ips.edit', $ip), route('network.links.create'), route('network.links.edit', $link),
            route('network.documents.create'), route('network.documents.edit', $doc),
            route('vault.index'), route('vault.create'), route('vault.edit', $vault),
            route('maintenances.create'), route('maintenances.create', ['device' => $device->id]), route('maintenances.edit', $maint),
            route('kb.create'), route('kb.edit', $article), route('activities.create'), route('activities.create', ['issue' => $issue->id]),
            route('settings.locations.index'), route('settings.device-categories.index'), route('settings.kb-categories.index'),
            route('settings.kb-categories.create'), route('settings.kb-categories.edit', KbCategory::first()),
        ];
        $adminOnly = [
            route('activities.edit', $act), route('settings.locations.create'), route('settings.locations.edit', $this->location()),
            route('settings.device-categories.create'), route('settings.device-categories.edit', DeviceCategory::first()),
            route('settings.users.index'), route('settings.users.create'), route('settings.users.edit', $this->staff), route('settings.users.edit', $this->admin),
            route('settings.audit.index'), route('settings.audit.show', $log), route('settings.trash.index'), route('settings.trash.index', ['type' => 'vault']),
            route('vault.access-log'),
        ];

        foreach ([$this->admin, $this->staff, $this->manager] as $user) {
            $pages = $common;
            if ($user->canManage()) {
                $pages = array_merge($pages, $editor);
            }
            if ($user->isAdmin()) {
                $pages = array_merge($pages, $adminOnly);
            }
            foreach ($pages as $url) {
                $res = $this->actingAs($user)->get($url);
                $this->assertSame(200, $res->status(), "[{$user->role}] {$url} → {$res->status()} ".substr((string) ($res->exception?->getMessage()), 0, 300));
            }
        }
    }
}
