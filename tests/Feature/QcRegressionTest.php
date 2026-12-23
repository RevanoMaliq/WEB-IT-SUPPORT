<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\IpAddress;
use App\Models\Issue;
use App\Models\Maintenance;
use App\Models\VaultEntry;
use App\Services\ReportService;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Bug yang ditemukan saat QC Desember 2026. */
class QcRegressionTest extends TestCase
{
    private function issue(array $attrs = []): Issue
    {
        return Issue::createWithCode(array_merge([
            'reported_at' => today(), 'location_id' => $this->location()->id, 'category' => 'hardware',
            'title' => 'Tes', 'problem' => 'Tes', 'priority' => 'sedang', 'status' => 'open',
        ], $attrs));
    }

    public function test_array_and_invalid_date_in_url_do_not_crash_pages(): void
    {
        $this->actingAs($this->admin);
        foreach (['devices.index', 'issues.index', 'network.ips.index', 'vault.index', 'maintenances.index', 'kb.index', 'activities.index', 'reports.index', 'search', 'settings.audit.index'] as $route) {
            $this->get(route($route).'?q[]=x&status[]=x&location[]=1&category[]=1&type[]=1&user[]=1')->assertOk();
        }
        foreach (['issues.index', 'activities.index', 'settings.audit.index'] as $route) {
            $this->get(route($route, ['from' => 'abc', 'to' => '2026-13-45']))->assertOk();
        }
    }

    public function test_completing_maintenance_twice_records_history_once(): void
    {
        $device = $this->makeDevice();
        $m = Maintenance::create(['title' => 'Servis', 'type' => 'preventif', 'location_id' => $device->location_id, 'device_id' => $device->id, 'scheduled_date' => today(), 'status' => 'dijadwalkan']);
        $this->actingAs($this->staff);
        $this->post(route('maintenances.complete', $m))->assertSessionHas('success');
        $this->post(route('maintenances.complete', $m))->assertSessionHas('warning');
        $this->assertSame(1, $device->histories()->where('type', 'maintenance')->count());
    }

    public function test_edit_form_keeps_deleted_device_and_inactive_staff(): void
    {
        $device = $this->makeDevice();
        $issue = $this->issue(['device_id' => $device->id, 'handled_by' => $this->staff->id]);
        $activity = Activity::create(['date' => today(), 'user_id' => $this->staff->id, 'category' => 'support', 'title' => 'Tes', 'status' => 'selesai']);
        $device->delete();
        $this->staff->update(['is_active' => false]);

        $this->actingAs($this->admin);
        $this->get(route('issues.edit', $issue))->assertOk()->assertSee($device->asset_code.' — '.$device->name.' (terhapus)')->assertSee('Staff IT (nonaktif)');
        $this->get(route('activities.edit', $activity))->assertOk()->assertSee('Staff IT (nonaktif)');
        $this->get(route('issues.create'))->assertOk()->assertDontSee('(terhapus)')->assertDontSee('(nonaktif)');
    }

    public function test_deleted_device_and_issue_open_read_only(): void
    {
        $device = $this->makeDevice();
        $issue = $this->issue(['device_id' => $device->id]);
        $device->delete();
        $issue->delete();
        $this->actingAs($this->staff);
        $this->get(route('devices.show', $device))->assertOk()->assertSee('ada di Sampah')->assertDontSee(route('devices.edit', $device));
        $this->get(route('issues.show', $issue))->assertOk()->assertSee('ada di Sampah')->assertDontSee(route('issues.edit', $issue));
        $this->get(route('devices.edit', $device))->assertNotFound();
    }

    public function test_vault_password_keeps_surrounding_spaces(): void
    {
        $this->actingAs($this->staff)->post(route('vault.store'), ['name' => 'Router', 'category' => 'mikrotik', 'secret' => ' rahasia ', 'access_level' => 'staff'])->assertSessionHasNoErrors();
        $this->assertSame(' rahasia ', VaultEntry::firstOrFail()->revealSecret());
    }

    public function test_work_finished_next_month_is_not_counted_twice_in_reports(): void
    {
        $this->issue(['reported_at' => '2026-10-30', 'status' => 'resolved', 'solution' => 'ok', 'resolved_at' => '2026-11-02 09:00:00']);
        Maintenance::create(['title' => 'Servis', 'type' => 'korektif', 'location_id' => $this->location()->id, 'scheduled_date' => '2026-10-30', 'performed_date' => '2026-11-02', 'status' => 'selesai', 'cost' => 100000]);
        $report = fn ($from, $to) => app(ReportService::class)->build(Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay())['summary'];

        $oct = $report('2026-10-01', '2026-10-31');
        $nov = $report('2026-11-01', '2026-11-30');
        $this->assertSame([1, 0, 0, 0.0], [$oct['issues_new'], $oct['issues_resolved'], $oct['maint_done'], $oct['maint_cost']]);
        $this->assertSame([0, 1, 1, 100000.0], [$nov['issues_new'], $nov['issues_resolved'], $nov['maint_done'], $nov['maint_cost']]);
    }

    public function test_restoring_ip_that_is_registered_again_is_refused(): void
    {
        $data = ['location_id' => $this->location()->id, 'ip_address' => '192.168.1.9', 'type' => 'static'];
        $old = IpAddress::create($data);
        $old->delete();
        IpAddress::create($data);
        $this->actingAs($this->admin)->post(route('settings.trash.restore', ['ip', $old->id]))->assertSessionHas('error');
        $this->assertSoftDeleted($old);
    }
}
