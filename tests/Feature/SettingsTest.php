<?php

namespace Tests\Feature;

use App\Models\DeviceCategory;
use App\Models\KbCategory;
use App\Models\Location;
use App\Models\User;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    public function test_master_data_crud(): void
    {
        $this->actingAs($this->admin);
        $this->post(route('settings.locations.store'), ['code' => 'gdg', 'name' => 'Gudang', 'type' => 'subcabang', 'parent_id' => $this->location()->id, 'is_active' => '1'])->assertRedirect();
        $loc = Location::where('code', 'GDG')->first();
        $this->assertNotNull($loc);
        $this->put(route('settings.locations.update', $loc), ['code' => 'GDG', 'name' => 'Gudang Baru', 'type' => 'subcabang', 'is_active' => '0'])->assertRedirect();
        $this->assertFalse($loc->fresh()->is_active);
        $this->delete(route('settings.locations.destroy', $loc))->assertRedirect();
        $this->assertSoftDeleted($loc);

        $this->makeDevice();
        $this->delete(route('settings.locations.destroy', $this->location()))->assertSessionHas('error');

        $this->post(route('settings.device-categories.store'), ['code' => 'prj', 'name' => 'Proyektor'])->assertRedirect();
        $this->assertDatabaseHas('device_categories', ['code' => 'PRJ']);
        $this->post(route('settings.device-categories.store'), ['code' => 'PRJ', 'name' => 'Dup'])->assertSessionHasErrors('code');

        $this->post(route('settings.kb-categories.store'), ['name' => 'Email', 'sort_order' => 20])->assertRedirect();
        $this->assertDatabaseHas('kb_categories', ['slug' => 'email']);
        $this->post(route('settings.kb-categories.store'), ['name' => 'Email'])->assertSessionHasErrors('slug');
    }

    public function test_user_management(): void
    {
        $this->actingAs($this->admin);
        $this->post(route('settings.users.store'), [
            'name' => 'IT Baru', 'email' => 'baru@test.local', 'role' => 'staff', 'password' => 'Awal12345', 'password_confirmation' => 'Awal12345',
            'is_active' => '1', 'must_change_password' => '1',
        ])->assertRedirect();
        $u = User::where('email', 'baru@test.local')->first();
        $this->assertTrue($u->must_change_password);
        $this->assertNotSame('Awal12345', $u->password);

        // admin tidak bisa menurunkan/menonaktifkan diri sendiri
        $this->put(route('settings.users.update', $this->admin), ['name' => 'Admin IT', 'email' => 'admin@test.local', 'role' => 'staff', 'is_active' => '0'])->assertRedirect();
        $this->assertSame('admin', $this->admin->fresh()->role);
        $this->assertTrue($this->admin->fresh()->is_active);
        $this->delete(route('settings.users.destroy', $this->admin))->assertSessionHas('error');

        $this->delete(route('settings.users.destroy', $u))->assertRedirect();
        $this->assertSoftDeleted($u);
        $this->post(route('login.store'), ['email' => 'baru@test.local', 'password' => 'Awal12345']);

        $log = \App\Models\AuditLog::where('auditable_type', User::class)->where('event', 'created')->where('auditable_id', $u->id)->first();
        $this->assertSame('[disembunyikan]', $log->new_values['password']);
        $this->get(route('settings.audit.index'))->assertOk()->assertSee('IT Baru');
        $this->get(route('settings.audit.show', $log))->assertOk();
    }
}
