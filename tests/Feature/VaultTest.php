<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\VaultAccessLog;
use App\Models\VaultEntry;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VaultTest extends TestCase
{
    private const SECRET = 'Sup3r-R4hasia!MikroTik';

    private function createEntry(string $level = 'staff'): VaultEntry
    {
        $this->actingAs($this->admin)->post(route('vault.store'), [
            'name' => 'MikroTik Ngagel', 'category' => 'mikrotik', 'location_id' => $this->location()->id,
            'username' => 'admin', 'access_url' => '192.168.88.1', 'secret' => self::SECRET, 'secret_notes' => 'PIN 9988',
            'pic' => 'Admin IT', 'access_level' => $level,
        ])->assertRedirect(route('vault.index'));

        return VaultEntry::latest('id')->first();
    }

    public function test_secret_is_encrypted_at_rest_and_never_logged(): void
    {
        $entry = $this->createEntry();
        $raw = DB::table('vault_entries')->where('id', $entry->id)->first();
        $this->assertStringNotContainsString(self::SECRET, $raw->secret);
        $this->assertStringNotContainsString('9988', (string) $raw->secret_notes);
        $this->assertSame(self::SECRET, $entry->revealSecret());
        $this->assertArrayNotHasKey('secret', $entry->toArray());

        $allLogs = json_encode(AuditLog::all()->toArray());
        $this->assertStringNotContainsString(self::SECRET, $allLogs);
        $this->assertStringNotContainsString('9988', $allLogs);

        // halaman daftar tidak menampilkan password
        $this->get(route('vault.index'))->assertOk()->assertDontSee(self::SECRET)->assertSee('MikroTik Ngagel');
        $this->get(route('vault.edit', $entry))->assertOk()->assertDontSee(self::SECRET);

        // log aplikasi tidak memuat password
        $logFile = storage_path('logs/laravel.log');
        if (file_exists($logFile)) {
            $this->assertStringNotContainsString(self::SECRET, file_get_contents($logFile));
        }
    }

    public function test_reveal_requires_reauthentication(): void
    {
        $entry = $this->createEntry();
        $this->actingAs($this->staff);
        $this->postJson(route('vault.reveal', $entry))->assertStatus(423);
        $this->postJson(route('vault.unlock'), ['password' => 'salah'])->assertStatus(422);
        $this->assertDatabaseHas('audit_logs', ['event' => 'vault_unlock_failed']);

        $this->postJson(route('vault.unlock'), ['password' => 'password'])->assertOk()->assertJsonStructure(['unlocked_until']);
        $this->postJson(route('vault.reveal', $entry))->assertOk()->assertJson(['value' => self::SECRET])->assertHeader('Cache-Control', 'no-store, private');
        $this->postJson(route('vault.reveal', $entry), ['action' => 'copy'])->assertOk();
        $this->postJson(route('vault.reveal', $entry), ['field' => 'notes'])->assertOk()->assertJson(['value' => 'PIN 9988']);

        $this->assertSame(['reveal', 'copy', 'reveal_notes'], VaultAccessLog::orderBy('id')->pluck('action')->all());
        $this->assertSame($this->staff->id, VaultAccessLog::first()->user_id);

        $this->postJson(route('vault.lock'))->assertOk();
        $this->postJson(route('vault.reveal', $entry))->assertStatus(423);
    }

    public function test_unlock_expires(): void
    {
        $entry = $this->createEntry();
        $this->actingAs($this->staff)->postJson(route('vault.unlock'), ['password' => 'password'])->assertOk();
        $this->travel(config('smileit.vault.unlock_minutes') + 1)->minutes();
        $this->postJson(route('vault.reveal', $entry))->assertStatus(423);
    }

    public function test_admin_only_entries_hidden_from_staff(): void
    {
        $entry = $this->createEntry('admin');
        $this->flushSession();
        $this->actingAs($this->staff);
        $this->get(route('vault.index'))->assertDontSee('MikroTik Ngagel');
        $this->postJson(route('vault.unlock'), ['password' => 'password']);
        $this->postJson(route('vault.reveal', $entry))->assertForbidden();
        $this->get(route('vault.edit', $entry))->assertForbidden();
        $this->delete(route('vault.destroy', $entry))->assertForbidden();
        // staff tidak bisa membuat entri level admin
        $this->post(route('vault.store'), ['name' => 'X', 'category' => 'server', 'secret' => 'abc', 'access_level' => 'admin'])->assertSessionHasErrors('access_level');
    }

    public function test_update_keeps_password_when_blank_and_changes_when_filled(): void
    {
        $entry = $this->createEntry();
        $base = ['name' => 'MikroTik Ngagel 2', 'category' => 'mikrotik', 'access_level' => 'staff'];
        $this->actingAs($this->admin)->put(route('vault.update', $entry), $base + ['secret' => ''])->assertRedirect();
        $this->assertSame(self::SECRET, $entry->fresh()->revealSecret());
        $this->put(route('vault.update', $entry), $base + ['secret' => 'PasswordBaru#1'])->assertRedirect();
        $this->assertSame('PasswordBaru#1', $entry->fresh()->revealSecret());
        $this->put(route('vault.update', $entry), $base + ['clear_secret_notes' => '1'])->assertRedirect();
        $this->assertNull($entry->fresh()->revealSecretNotes());
        $this->assertStringNotContainsString('PasswordBaru#1', json_encode(AuditLog::all()->toArray()));
    }

    public function test_secret_not_flashed_on_validation_error(): void
    {
        $this->actingAs($this->admin)->from(route('vault.create'))->post(route('vault.store'), ['secret' => 'JanganDiFlash'])->assertSessionHasErrors('name');
        $this->assertStringNotContainsString('JanganDiFlash', json_encode(session()->getOldInput()));
    }
}
