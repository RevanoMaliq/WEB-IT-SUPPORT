<?php

namespace App\Http\Controllers;

use App\Models\KbArticle;
use App\Models\KbArticleVersion;
use App\Models\KbCategory;
use App\Services\AttachmentService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Mews\Purifier\Facades\Purifier;

class KbArticleController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('can:manage', except: ['index', 'show', 'version', 'image', 'print'])];
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $articles = KbArticle::visibleTo($user)->with(['category', 'editor'])
            ->search($request->query('q'))
            ->when($request->query('category'), fn ($q, $c) => $q->where('category_id', $c))
            ->when($request->query('tag'), fn ($q, $t) => $q->where('tags', 'like', "%$t%"))
            ->when($request->query('status') && $user->canManage(), fn ($q) => $q->where('status', $request->query('status')))
            ->orderByDesc('is_pinned')->latest('updated_at')
            ->paginate(20)->withQueryString();

        $categories = KbCategory::withCount(['articles' => fn ($q) => $q->visibleTo($user)])->orderBy('sort_order')->orderBy('name')->get();

        return view('kb.index', compact('articles', 'categories'));
    }

    public function show(Request $request, KbArticle $article)
    {
        abort_if($article->status !== 'published' && ! $request->user()->canManage(), 404);
        $article->load(['category', 'attachments.uploader', 'creator', 'editor']);
        $versions = $article->versions()->with('user')->get(['id', 'kb_article_id', 'version', 'title', 'change_note', 'user_id', 'created_at']);
        $related = KbArticle::visibleTo($request->user())->where('category_id', $article->category_id)->where('id', '!=', $article->id)->latest('updated_at')->limit(5)->get();

        return view('kb.show', compact('article', 'versions', 'related'));
    }

    public function print(Request $request, KbArticle $article)
    {
        abort_if($article->status !== 'published' && ! $request->user()->canManage(), 404);

        return view('kb.print', ['article' => $article->load(['category', 'editor'])]);
    }

    public function create(Request $request)
    {
        return view('kb.form', ['article' => new KbArticle(['status' => 'published', 'category_id' => $request->query('category')]), 'categories' => KbCategory::options()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $article = DB::transaction(function () use ($data) {
            $article = KbArticle::create(collect($data)->except('change_note')->all() + ['version' => 1]);
            $this->snapshot($article, $data['change_note'] ?? 'Versi awal');

            return $article;
        });
        AttachmentService::storeMany($article, $request->file('attachments'));

        return redirect()->route('kb.show', $article)->with('success', 'Artikel berhasil disimpan.');
    }

    public function edit(KbArticle $article)
    {
        return view('kb.form', ['article' => $article, 'categories' => KbCategory::options()]);
    }

    public function update(Request $request, KbArticle $article)
    {
        $data = $this->validated($request);
        $contentChanged = $article->title !== $data['title'] || $article->body !== $data['body'] || $article->summary !== $data['summary'];

        DB::transaction(function () use ($article, $data, $contentChanged) {
            $fill = collect($data)->except('change_note')->all();
            if ($article->title !== $data['title']) {
                $fill['slug'] = KbArticle::uniqueSlug($data['title'], $article->id);
            }
            if ($contentChanged) {
                $fill['version'] = $article->version + 1;
            }
            $article->update($fill);
            if ($contentChanged) {
                $this->snapshot($article, $data['change_note'] ?? null);
            }
        });
        AttachmentService::storeMany($article, $request->file('attachments'));

        return redirect()->route('kb.show', $article)->with('success', 'Artikel diperbarui'.($contentChanged ? ' (versi '.$article->version.').' : '.'));
    }

    public function destroy(KbArticle $article)
    {
        $article->delete();

        return redirect()->route('kb.index')->with('success', 'Artikel dipindahkan ke Sampah.');
    }

    public function version(Request $request, KbArticle $article, KbArticleVersion $version)
    {
        abort_unless($version->kb_article_id === $article->id, 404);
        abort_if($article->status !== 'published' && ! $request->user()->canManage(), 404);

        return view('kb.version', ['article' => $article, 'v' => $version->load('user')]);
    }

    public function restoreVersion(KbArticle $article, KbArticleVersion $version)
    {
        abort_unless($version->kb_article_id === $article->id, 404);
        DB::transaction(function () use ($article, $version) {
            $article->update(['title' => $version->title, 'summary' => $version->summary, 'body' => $version->body, 'version' => $article->version + 1]);
            $this->snapshot($article, 'Dipulihkan dari versi '.$version->version);
        });

        return redirect()->route('kb.show', $article)->with('success', 'Artikel dipulihkan dari versi '.$version->version.'.');
    }

    /** Upload gambar/screenshot dari editor (Trix). */
    public function uploadImage(Request $request)
    {
        $request->validate(['file' => ['required', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120']]);
        $path = AttachmentService::storeImage($request->file('file'), 'kb-images');

        return response()->json(['url' => route('kb.images.show', basename($path))]);
    }

    public function image(string $filename)
    {
        $path = 'kb-images/'.$filename;
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, max-age=86400']);
    }

    private function snapshot(KbArticle $article, ?string $note): void
    {
        $article->versions()->create([
            'version' => $article->version, 'title' => $article->title, 'summary' => $article->summary,
            'body' => $article->body, 'change_note' => $note, 'user_id' => auth()->id(),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:kb_categories,id'],
            'title' => ['required', 'string', 'max:200'],
            'summary' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string', 'max:2000000'],
            'tags' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(array_keys(config('smileit.kb_statuses')))],
            'is_pinned' => ['nullable', 'boolean'],
            'change_note' => ['nullable', 'string', 'max:255'],
        ] + AttachmentService::rules(), [], ['category_id' => 'kategori', 'title' => 'judul', 'body' => 'isi artikel']);
        unset($data['attachments']);
        $data['body'] = Purifier::clean($data['body'], 'richtext');
        $data['summary'] = $data['summary'] ?? null;
        $data['is_pinned'] = $request->boolean('is_pinned');
        $data['tags'] = collect(explode(',', (string) ($data['tags'] ?? '')))->map(fn ($t) => trim($t))->filter()->unique()->implode(', ') ?: null;

        return $data;
    }
}
