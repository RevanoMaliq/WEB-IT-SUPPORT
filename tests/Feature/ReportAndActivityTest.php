<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Issue;
use App\Models\VaultEntry;
use Tests\TestCase;

class ReportAndActivityTest extends TestCase
{
    public function test_activity_crud_and_follow_up_rule(): void
    {
        $this->actingAs($this->staff)->post(route('activities.store'), [
            'date' => today()->toDateString(), 'user_id' => $this->admin->id, 'category' => 'support', 'title' => 'Reset password email',
            'start_time' => '09:00', 'end_time' => '09:45', 'status' => 'selesai', 'location_id' => $this->location()->id,
        ])->assertRedirect(route('activities.index'));
        $a = Activity::first();
        $this->assertSame($this->staff->id, $a->user_id, 'Staff selalu tercatat atas nama sendiri');
        $this->assertSame(45, $a->durationMinutes());

        $this->post(route('activities.store'), ['date' => today()->toDateString(), 'user_id' => $this->staff->id, 'category' => 'support', 'title' => 'X', 'status' => 'berlanjut'])
            ->assertSessionHasErrors('follow_up');
        $this->post(route('activities.store'), ['date' => today()->toDateString(), 'user_id' => $this->staff->id, 'category' => 'support', 'title' => 'X', 'status' => 'selesai', 'start_time' => '10:00', 'end_time' => '09:00'])
            ->assertSessionHasErrors('end_time');

        $this->put(route('activities.update', $a), $a->only(['user_id', 'category', 'status']) + ['date' => today()->toDateString(), 'title' => 'Reset password email kantor'])->assertRedirect();
        $this->get(route('activities.index'))->assertSee('Reset password email kantor');
    }

    public function test_reports_and_exports(): void
    {
        Activity::create(['date' => today(), 'user_id' => $this->staff->id, 'category' => 'troubleshooting', 'title' => 'Perbaiki LAN', 'status' => 'berlanjut', 'follow_up' => 'Ganti kabel', 'start_time' => '08:00', 'end_time' => '10:00']);
        Issue::create(['reported_at' => today(), 'location_id' => $this->location()->id, 'title' => 'LAN putus', 'problem' => 'x', 'solution' => 'crimping ulang', 'status' => 'resolved']);
        $v = new VaultEntry(['name' => 'Server', 'category' => 'server', 'access_level' => 'staff']);
        $v->setSecret('JanganMasukLaporan');
        $v->save();

        $this->actingAs($this->manager);
        $this->get(route('reports.index'))->assertOk()->assertSee('Perbaiki LAN')->assertSee('LAN putus')->assertSee('2 jam');

        $pdf = $this->get(route('reports.pdf', ['from' => today()->startOfMonth()->toDateString(), 'to' => today()->toDateString()]));
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $xls = $this->get(route('reports.excel', ['location' => $this->location()->id]));
        $xls->assertOk();
        $this->assertStringContainsString('.xlsx', $xls->headers->get('content-disposition'));
        $file = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($file, $xls->streamedContent());
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($file) === true);
        $all = '';
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $all .= $zip->getFromIndex($i);
        }
        $this->assertStringContainsString('LAN putus', $all);
        $this->assertStringNotContainsString('JanganMasukLaporan', $all);
        $this->assertDatabaseHas('audit_logs', ['event' => 'export', 'user_id' => $this->manager->id]);

        $this->get(route('reports.index', ['from' => '2026-12-10', 'to' => '2026-12-01']))->assertSessionHasErrors('to');
    }
}
