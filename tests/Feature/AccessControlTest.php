<?php

namespace Tests\Feature;

use App\Models\Issue;
use App\Models\NetworkDocument;
use App\Models\VaultEntry;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    public function test_management_can_read_but_not_modify(): void
    {
        $device = $this->makeDevice();
        $this->actingAs($this->manager);
        foreach (['dashboard', 'devices.index', 'issues.index', 'network.ips.index', 'network.links.index', 'network.documents.index',
            'maintenances.index', 'kb.index', 'activities.index', 'reports.index'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('devices.show', $device))->assertOk()->assertDontSee('Edit</a>', false);
        $this->get(route('devices.create'))->assertForbidden();
        $this->post(route('devices.store'), [])->assertForbidden();
        $this->put(route('devices.update', $device), [])->assertForbidden();
        $this->delete(route('devices.destroy', $device))->assertForbidden();
        $this->post(route('issues.store'), [])->assertForbidden();
        $this->post(route('activities.store'), [])->assertForbidden();
        $this->get(route('settings.locations.index'))->assertForbidden();
    }

    public function test_management_has_no_vault_access(): void
    {
        $entry = new VaultEntry(['name' => 'Server', 'category' => 'server', 'access_level' => 'staff']);
        $entry->setSecret('rahasia');
        $entry->save();
        $this->actingAs($this->manager);
        $this->get(route('vault.index'))->assertForbidden();
        $this->post(route('vault.reveal', $entry))->assertForbidden();
        $this->post(route('vault.unlock'), ['password' => 'password'])->assertForbidden();
        $this->get(route('dashboard'))->assertDontSee('Password Vault');
    }

    public function test_management_cannot_see_sensitive_network_documents(): void
    {
        $backup = NetworkDocument::create(['title' => 'Backup Router', 'type' => 'backup']);
        $topo = NetworkDocument::create(['title' => 'Topologi Ngagel', 'type' => 'topologi']);
        $att = $backup->attachments()->create(['original_name' => 'r.rsc', 'path' => 'attachments/x.rsc', 'mime' => 'text/plain', 'size' => 1]);

        $this->actingAs($this->manager);
        $this->get(route('network.documents.index'))->assertSee('Topologi Ngagel')->assertDontSee('Backup Router');
        $this->get(route('network.documents.show', $backup))->assertForbidden();
        $this->get(route('network.documents.show', $topo))->assertOk();
        $this->get(route('attachments.show', $att))->assertForbidden();
    }

    public function test_staff_cannot_access_admin_area(): void
    {
        $this->actingAs($this->staff);
        $this->get(route('settings.users.index'))->assertForbidden();
        $this->get(route('settings.audit.index'))->assertForbidden();
        $this->get(route('settings.trash.index'))->assertForbidden();
        $this->get(route('vault.access-log'))->assertForbidden();
        $this->get(route('settings.locations.index'))->assertOk();
        $this->get(route('settings.locations.create'))->assertForbidden();
        $this->get(route('settings.kb-categories.create'))->assertOk();
    }

    public function test_admin_can_access_everything(): void
    {
        $this->actingAs($this->admin);
        foreach (['settings.users.index', 'settings.users.create', 'settings.audit.index', 'settings.trash.index', 'settings.locations.create',
            'settings.device-categories.index', 'settings.device-categories.create', 'settings.kb-categories.index', 'vault.index', 'vault.create', 'vault.access-log'] as $r) {
            $this->get(route($r))->assertOk();
        }
    }

    public function test_staff_cannot_edit_other_users_activity(): void
    {
        $other = \App\Models\User::factory()->staff()->create();
        $act = \App\Models\Activity::create(['date' => today(), 'user_id' => $other->id, 'category' => 'support', 'title' => 'X', 'status' => 'selesai']);
        $this->actingAs($this->staff)->get(route('activities.edit', $act))->assertForbidden();
        $this->actingAs($this->admin)->get(route('activities.edit', $act))->assertOk();
    }

    public function test_attachment_requires_login(): void
    {
        $issue = Issue::create(['reported_at' => today(), 'location_id' => $this->location()->id, 'title' => 'X', 'problem' => 'Y']);
        $att = $issue->attachments()->create(['original_name' => 'a.txt', 'path' => 'attachments/a.txt', 'mime' => 'text/plain', 'size' => 1]);
        $this->get(route('attachments.show', $att))->assertRedirect(route('login'));
    }
}
