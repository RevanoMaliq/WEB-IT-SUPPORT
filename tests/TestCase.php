<?php

namespace Tests;

use App\Models\Device;
use App\Models\DeviceCategory;
use App\Models\Location;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $staff;
    protected User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
        $this->admin = User::factory()->admin()->create(['name' => 'Admin IT', 'email' => 'admin@test.local']);
        $this->staff = User::factory()->staff()->create(['name' => 'Staff IT', 'email' => 'staff@test.local']);
        $this->manager = User::factory()->management()->create(['name' => 'Manager', 'email' => 'mgr@test.local']);
    }

    protected function location(string $code = 'NGL'): Location
    {
        return Location::where('code', $code)->firstOrFail();
    }

    protected function makeDevice(array $attrs = []): Device
    {
        return Device::create(array_merge([
            'asset_code' => 'NGL-PC-'.str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT),
            'name' => 'PC Admin', 'category_id' => DeviceCategory::where('code', 'PC')->value('id'),
            'location_id' => $this->location()->id, 'condition' => 'baik', 'status' => 'aktif',
        ], $attrs));
    }
}
