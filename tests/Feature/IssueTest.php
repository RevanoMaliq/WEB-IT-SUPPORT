<?php

namespace Tests\Feature;

use App\Models\Issue;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IssueTest extends TestCase
{
    public function test_issue_lifecycle(): void
    {
        Storage::fake('local');
        $device = $this->makeDevice();
        $this->actingAs($this->staff)->post(route('issues.store'), [
            'reported_at' => today()->toDateString(), 'location_id' => $this->location()->id, 'device_id' => $device->id,
            'category' => 'printer', 'title' => 'Printer paper jam', 'problem' => 'Kertas selalu macet', 'priority' => 'tinggi', 'status' => 'open',
            'handled_by' => $this->staff->id, 'attachments' => [UploadedFile::fake()->image('jam.png')],
        ])->assertRedirect();
        $issue = Issue::first();
        $this->assertMatchesRegularExpression('/^ISS-\d{4}-0001$/', $issue->code);
        $this->assertCount(1, $issue->attachments);

        // Tidak boleh ditandai selesai sebelum solusi diisi
        $this->post(route('issues.updates.store', $issue), ['note' => 'Coba selesai', 'status' => 'resolved'])->assertSessionHasErrors('note');
        $this->assertSame('open', $issue->fresh()->status);
        $this->put(route('issues.update', $issue), array_merge($issue->only(['location_id', 'device_id', 'category', 'title', 'problem', 'priority', 'status']), [
            'reported_at' => today()->toDateString(), 'status' => 'resolved',
        ]))->assertSessionHasErrors('solution');
        $issue->update(['solution' => 'Bersihkan roller']);
        $this->post(route('issues.updates.store', $issue), ['note' => 'Roller dibersihkan', 'status' => 'resolved'])->assertRedirect();
        $issue->refresh();
        $this->assertSame('resolved', $issue->status);
        $this->assertNotNull($issue->resolved_at);
        $this->assertSame(2, $issue->updates()->count()); // dicatat + catatan selesai

        $this->put(route('issues.update', $issue), array_merge($issue->only(['location_id', 'device_id', 'category', 'title', 'problem', 'priority']), [
            'reported_at' => today()->toDateString(), 'status' => 'in_progress', 'solution' => 'Ganti roller',
        ]))->assertRedirect();
        $this->assertNull($issue->fresh()->resolved_at);

        $this->get(route('issues.show', $issue))->assertOk()->assertSee('Ganti roller')->assertSee('Roller dibersihkan');
        $this->get(route('issues.index', ['q' => 'roller', 'status' => 'semua']))->assertSee('Printer paper jam');
        $this->get(route('issues.index', ['status' => 'resolved']))->assertDontSee('Printer paper jam');

        $second = Issue::create(['reported_at' => today(), 'location_id' => $this->location()->id, 'title' => 'B', 'problem' => 'C']);
        $this->assertStringEndsWith('-0002', $second->code);
    }

    public function test_required_fields(): void
    {
        $this->actingAs($this->staff)->post(route('issues.store'), [])->assertSessionHasErrors(['reported_at', 'location_id', 'title', 'problem', 'priority', 'status', 'category']);
    }
}
