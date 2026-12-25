<?php

namespace Tests\Feature;

use App\Models\Issue;
use Tests\TestCase;

/** Tampilan baru: data yang dulu ada di dashboard, menu, dan form lapor harus tetap lengkap. */
class TampilanTest extends TestCase
{
    private function issue(array $attrs = []): Issue
    {
        return Issue::createWithCode(array_merge([
            'reported_at' => today(), 'location_id' => $this->location()->id, 'title' => 'Printer macet', 'problem' => 'Kertas tersangkut', 'category' => 'printer', 'priority' => 'sedang', 'status' => 'open',
        ], $attrs));
    }

    public function test_dashboard_headline_follows_the_most_urgent_thing(): void
    {
        $this->actingAs($this->staff)->get(route('dashboard'))->assertOk()->assertSee('Tidak ada masalah aktif');
        $this->issue();
        $this->get(route('dashboard'))->assertSee('1 masalah aktif, tidak ada yang mendesak');
        $this->issue(['title' => 'Server mati', 'priority' => 'kritis', 'status' => 'in_progress']);
        $this->get(route('dashboard'))->assertSee('1 masalah mendesak menunggu')->assertSee('Printer macet')->assertSee('Server mati');
    }

    public function test_dashboard_map_links_every_device_and_respects_location_filter(): void
    {
        $ngagel = $this->makeDevice(['name' => 'PC Ngagel', 'condition' => 'rusak']);
        $rungkut = $this->makeDevice(['name' => 'PC Rungkut', 'location_id' => $this->location('RKT')->id]);
        $this->issue(['title' => 'Masalah Ngagel', 'device_id' => $ngagel->id]);

        $this->actingAs($this->staff)->get(route('dashboard'))->assertOk()
            ->assertSee(route('devices.show', $ngagel), false)->assertSee(route('devices.show', $rungkut), false)->assertSee('Masalah Ngagel');
        $this->get(route('dashboard', ['location' => $this->location('RKT')->id]))->assertOk()->assertDontSee('Masalah Ngagel')->assertSee('Tampilkan semua lokasi');
    }

    public function test_management_does_not_get_links_to_pages_they_cannot_open(): void
    {
        $this->makeDevice();
        $this->actingAs($this->manager)->get(route('dashboard'))->assertOk()
            ->assertDontSee('Password Vault')->assertDontSee('Audit Log')->assertDontSee('Catat permasalahan')
            ->assertDontSee(str_replace('/', '\/', route('issues.create')), false);
    }

    public function test_ticket_form_keeps_all_fields_and_opens_the_step_with_the_error(): void
    {
        $page = $this->get(route('tickets.create'))->assertOk()->assertSee('lapor(1, 3)', false);
        foreach (['category', 'location_id', 'priority', 'problem', 'title', 'attachments[]', 'reporter', 'reporter_contact', 'reporter_department', 'website'] as $field) {
            $page->assertSee('name="'.$field.'"', false);
        }

        $data = ['category' => 'printer', 'location_id' => $this->location()->id, 'priority' => 'tinggi', 'problem' => 'Printer tidak mau mencetak', 'reporter' => 'Sari', 'reporter_contact' => '123'];
        $this->from(route('tickets.create'))->followingRedirects()->post(route('tickets.store'), $data)
            ->assertOk()->assertSee('lapor(3, 3)', false)->assertSee('Printer tidak mau mencetak')->assertSee('value="printer" required checked', false);
        $this->from(route('tickets.create'))->followingRedirects()->post(route('tickets.store'), ['problem' => 'pendek'] + $data)
            ->assertOk()->assertSee('lapor(2, 3)', false);
    }
}
