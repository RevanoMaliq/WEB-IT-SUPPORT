<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Issue;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketTest extends TestCase
{
    private function payload(array $over = []): array
    {
        return array_merge([
            'reporter' => 'Sari', 'reporter_department' => 'Desain', 'reporter_contact' => '0812-3456-7890',
            'location_id' => $this->location('RKT')->id, 'category' => 'printer', 'priority' => 'tinggi',
            'title' => 'Printer tidak bisa cetak', 'problem' => 'Muncul error paper jam terus menerus.',
        ], $over);
    }

    public function test_employee_can_submit_and_track_ticket_without_login(): void
    {
        Storage::fake('local');
        $this->get(route('tickets.create'))->assertOk()->assertSee('Lapor Masalah IT');
        $res = $this->post(route('tickets.store'), $this->payload(['attachments' => [UploadedFile::fake()->image('error.jpg')]]));
        $issue = Issue::first();
        $res->assertRedirect(route('tickets.show', $issue->code));
        $this->assertSame('tiket', $issue->source);
        $this->assertSame('open', $issue->status);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $issue->tracking_pin);
        $this->assertCount(1, $issue->attachments);
        $this->assertArrayNotHasKey('tracking_pin', $issue->toArray());
        $this->assertStringNotContainsString($issue->tracking_pin, json_encode(AuditLog::all()->toArray()));

        // halaman konfirmasi menampilkan PIN satu kali
        $this->get(route('tickets.show', $issue->code))->assertOk()->assertSee($issue->tracking_pin)->assertSee('Printer tidak bisa cetak');
        $this->get(route('tickets.show', $issue->code))->assertOk()->assertDontSee('PIN untuk cek status');
    }

    public function test_tracking_requires_correct_pin(): void
    {
        $this->post(route('tickets.store'), $this->payload());
        $issue = Issue::first();
        $this->flushSession();

        $this->get(route('tickets.show', $issue->code))->assertRedirect(route('tickets.create', ['kode' => $issue->code]));
        $this->post(route('tickets.lookup'), ['kode' => $issue->code, 'pin' => '000000'])->assertSessionHasErrors('kode');
        $this->post(route('tickets.lookup'), ['kode' => strtolower($issue->code), 'pin' => $issue->tracking_pin])->assertRedirect(route('tickets.show', $issue->code));
        $this->get(route('tickets.show', $issue->code))->assertOk();
    }

    public function test_it_handles_ticket_and_reporter_sees_only_public_notes(): void
    {
        $this->post(route('tickets.store'), $this->payload());
        $issue = Issue::first();
        $code = $issue->code;

        $this->actingAs($this->staff);
        $this->get(route('issues.index', ['status' => 'tiket']))->assertSee('Printer tidak bisa cetak');
        $this->get(route('dashboard'))->assertSee('1 tiket baru');
        $this->get(route('issues.show', $issue))->assertSee('Tiket dari Karyawan')->assertSee('Sari');
        $this->post(route('issues.updates.store', $issue), ['note' => 'Teknisi menuju lokasi', 'is_public' => '1', 'status' => 'in_progress']);
        $this->post(route('issues.updates.store', $issue), ['note' => 'Catatan rahasia IT', 'is_public' => '0']);
        $issue->update(['solution' => 'Roller dibersihkan']);
        $this->post(route('issues.updates.store', $issue), ['note' => 'Sudah normal', 'is_public' => '1', 'status' => 'resolved']);
        $this->post('/logout');

        $this->flushSession();
        $this->withSession(['ticket_access.'.$code => true]);
        $this->get(route('tickets.show', $code))->assertOk()->assertSee('Teknisi menuju lokasi')->assertSee('Roller dibersihkan')->assertDontSee('Catatan rahasia IT');

        // pelapor membalas -> tiket dibuka lagi
        $this->post(route('tickets.reply', $code), ['note' => 'Macet lagi setelah 1 jam'])->assertRedirect();
        $this->assertSame('open', $issue->fresh()->status);
        $this->assertTrue($issue->updates()->where('from_reporter', true)->where('note', 'Macet lagi setelah 1 jam')->exists());
    }

    public function test_validation_spam_and_rate_limit(): void
    {
        $this->post(route('tickets.store'), [])->assertSessionHasErrors(['reporter', 'reporter_contact', 'location_id', 'category', 'problem'])->assertSessionDoesntHaveErrors(['reporter_department', 'title']);
        $this->post(route('tickets.store'), $this->payload(['website' => 'http://spam']))->assertStatus(422);
        $this->post(route('tickets.store'), $this->payload(['attachments' => [UploadedFile::fake()->create('x.exe', 10)]]))->assertSessionHasErrors('attachments.0');
        $this->assertSame(0, Issue::count());
        for ($i = 0; $i < 12; $i++) {
            $this->post(route('tickets.store'), $this->payload());
        }
        $this->post(route('tickets.store'), $this->payload())->assertStatus(429);
    }

    public function test_messages_are_indonesian(): void
    {
        $this->post(route('tickets.store'), [])->assertSessionHasErrors(['reporter' => 'nama wajib diisi.']);
    }

    public function test_concurrent_codes_do_not_collide(): void
    {
        $a = Issue::createWithCode(['reported_at' => today(), 'location_id' => $this->location()->id, 'title' => 'A', 'problem' => 'x']);
        $b = Issue::createWithCode(['code' => $a->code, 'reported_at' => today(), 'location_id' => $this->location()->id, 'title' => 'B', 'problem' => 'x'] + []);
        $this->assertNotSame($a->code, $b->code);
    }
}
