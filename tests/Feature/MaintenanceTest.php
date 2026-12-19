<?php

namespace Tests\Feature;

use App\Models\Maintenance;
use Tests\TestCase;

class MaintenanceTest extends TestCase
{
    public function test_completing_maintenance_updates_device_and_schedules_next(): void
    {
        $device = $this->makeDevice(['condition' => 'perlu_perhatian']);
        $this->actingAs($this->staff)->post(route('maintenances.store'), [
            'title' => 'Maintenance PC bulanan', 'type' => 'preventif', 'location_id' => $device->location_id, 'device_id' => $device->id,
            'scheduled_date' => today()->toDateString(), 'performed_date' => today()->toDateString(), 'status' => 'selesai',
            'checklist' => [['label' => 'Bersihkan debu', 'done' => '1', 'note' => 'ok'], ['label' => 'Update Windows', 'done' => '0'], ['label' => '', 'done' => '0']],
            'actions' => 'Bersihkan & thermal paste', 'condition_after' => 'baik', 'cost' => 75000,
            'next_schedule_date' => today()->addMonth()->toDateString(), 'technician_id' => $this->staff->id,
        ])->assertRedirect();

        $m = Maintenance::orderBy('id')->first();
        $this->assertCount(2, $m->checklist);
        $this->assertSame('1/2', $m->checklistProgress());
        $this->assertSame('baik', $device->fresh()->condition);
        $this->assertTrue($device->histories()->where('type', 'maintenance')->exists());
        $next = Maintenance::where('status', 'dijadwalkan')->first();
        $this->assertNotNull($next);
        $this->assertSame(today()->addMonth()->toDateString(), $next->scheduled_date->toDateString());
        $this->assertSame('Bersihkan debu', $next->checklist[0]['label']);
        $this->assertFalse($next->checklist[0]['done']);

        $this->get(route('maintenances.show', $m))->assertOk()->assertSee('Bersihkan debu');
        $this->post(route('maintenances.complete', $next))->assertRedirect();
        $this->assertSame('selesai', $next->fresh()->status);
    }

    public function test_done_requires_performed_date_and_overdue_filter(): void
    {
        $this->actingAs($this->staff)->post(route('maintenances.store'), [
            'title' => 'X', 'type' => 'preventif', 'location_id' => $this->location()->id, 'scheduled_date' => today()->toDateString(), 'status' => 'selesai',
        ])->assertSessionHasErrors('performed_date');

        Maintenance::create(['title' => 'Telat cek CCTV', 'type' => 'inspeksi', 'location_id' => $this->location()->id, 'scheduled_date' => today()->subDays(3), 'status' => 'dijadwalkan']);
        $this->get(route('maintenances.index', ['status' => 'terlambat']))->assertSee('Telat cek CCTV');
        $this->get(route('dashboard'))->assertSee('1 terlambat');
    }
}
