<?php

namespace Tests\Feature;

use App\Models\KbArticle;
use App\Models\KbCategory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KnowledgeBaseTest extends TestCase
{
    public function test_article_is_sanitized_and_versioned(): void
    {
        $cat = KbCategory::where('slug', 'jaringan')->first();
        $this->actingAs($this->staff)->post(route('kb.store'), [
            'category_id' => $cat->id, 'title' => 'Setting VPN L2TP', 'summary' => 'Panduan VPN',
            'body' => '<div>Langkah <strong>1</strong><script>alert(1)</script><img src="x" onerror="alert(2)"><a href="javascript:alert(3)">x</a></div>',
            'tags' => 'vpn, mikrotik ,vpn', 'status' => 'published',
        ])->assertRedirect();
        $a = KbArticle::first();
        $this->assertStringNotContainsString('<script', $a->body);
        $this->assertStringNotContainsString('onerror', $a->body);
        $this->assertStringNotContainsString('javascript:', $a->body);
        $this->assertSame('vpn, mikrotik', $a->tags);
        $this->assertSame(1, $a->versions()->count());

        $this->put(route('kb.update', $a), ['category_id' => $cat->id, 'title' => 'Setting VPN L2TP/IPsec', 'body' => '<div>Versi dua</div>', 'status' => 'published', 'change_note' => 'Update'])->assertRedirect();
        $a->refresh();
        $this->assertSame(2, $a->version);
        $this->assertSame('setting-vpn-l2tpipsec', $a->slug);
        $this->assertSame(2, $a->versions()->count());

        // update metadata saja tidak membuat versi baru
        $this->put(route('kb.update', $a), ['category_id' => $cat->id, 'title' => $a->title, 'body' => $a->body, 'summary' => null, 'status' => 'published', 'is_pinned' => '1']);
        $this->assertSame(2, $a->fresh()->version);

        $v1 = $a->versions()->where('version', 1)->first();
        $this->get(route('kb.versions.show', [$a, $v1]))->assertOk()->assertSee('Langkah');
        $this->post(route('kb.versions.restore', [$a, $v1]))->assertRedirect();
        $this->assertSame(3, $a->fresh()->version);
        $this->assertSame('Setting VPN L2TP', $a->fresh()->title);

        $this->get(route('kb.index', ['q' => 'Langkah']))->assertSee('Setting VPN L2TP');
        $this->get(route('kb.show', $a->fresh()))->assertOk();
        $this->get(route('kb.print', $a->fresh()))->assertOk();
    }

    public function test_draft_hidden_from_management(): void
    {
        $a = KbArticle::create(['category_id' => KbCategory::first()->id, 'title' => 'Draft rahasia', 'body' => 'x', 'status' => 'draft']);
        $this->actingAs($this->manager)->get(route('kb.index'))->assertDontSee('Draft rahasia');
        $this->get(route('kb.show', $a))->assertNotFound();
        $this->actingAs($this->staff)->get(route('kb.show', $a))->assertOk();
    }

    public function test_image_upload_for_editor(): void
    {
        Storage::fake('local');
        $res = $this->actingAs($this->staff)->postJson(route('kb.images.store'), ['file' => UploadedFile::fake()->image('ss.png')])->assertOk();
        $url = $res->json('url');
        $this->get(parse_url($url, PHP_URL_PATH))->assertOk();
        $this->postJson(route('kb.images.store'), ['file' => UploadedFile::fake()->create('x.php', 1)])->assertStatus(422);
        $this->actingAs($this->manager)->postJson(route('kb.images.store'), ['file' => UploadedFile::fake()->image('ss.png')])->assertForbidden();
    }

    public function test_seeded_handbook_exists(): void
    {
        $this->seed(\Database\Seeders\KnowledgeBaseSeeder::class);
        $this->actingAs($this->manager)->get(route('kb.index'))->assertSee('Handbook IT Support');
    }
}
