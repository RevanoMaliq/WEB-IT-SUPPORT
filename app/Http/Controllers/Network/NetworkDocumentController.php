<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Location;
use App\Models\NetworkDocument;
use App\Services\AttachmentService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use Mews\Purifier\Facades\Purifier;

class NetworkDocumentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('can:manage', except: ['index', 'show'])];
    }

    public function index(Request $request)
    {
        $term = $request->query('q');
        $docs = NetworkDocument::visibleTo($request->user())->with(['location', 'device', 'editor'])->withCount('attachments')
            ->when($term, fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%$term%")->orWhere('content', 'like', "%$term%")))
            ->when($this->locationFilter($request), fn ($q, $l) => $q->where('location_id', $l))
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->latest('updated_at')
            ->paginate($this->perPage($request))->withQueryString();

        return view('network.documents.index', ['docs' => $docs, 'locations' => Location::options()]);
    }

    public function show(Request $request, NetworkDocument $document)
    {
        abort_unless($document->attachmentsVisibleTo($request->user()), 403);

        return view('network.documents.show', ['doc' => $document->load(['location', 'device', 'attachments.uploader', 'creator', 'editor'])]);
    }

    public function create(Request $request)
    {
        return view('network.documents.form', ['doc' => new NetworkDocument([
            'type' => $request->query('type', 'topologi'), 'document_date' => today(), 'device_id' => $request->query('device'),
        ])] + $this->formData());
    }

    public function store(Request $request)
    {
        $doc = NetworkDocument::create($this->validated($request));
        AttachmentService::storeMany($doc, $request->file('attachments'));

        return redirect()->route('network.documents.show', $doc)->with('success', 'Dokumen jaringan berhasil disimpan.');
    }

    public function edit(NetworkDocument $document)
    {
        return view('network.documents.form', ['doc' => $document] + $this->formData());
    }

    public function update(Request $request, NetworkDocument $document)
    {
        $document->update($this->validated($request));
        AttachmentService::storeMany($document, $request->file('attachments'));

        return redirect()->route('network.documents.show', $document)->with('success', 'Dokumen jaringan berhasil diperbarui.');
    }

    public function destroy(NetworkDocument $document)
    {
        $document->delete();

        return redirect()->route('network.documents.index')->with('success', 'Dokumen dipindahkan ke Sampah.');
    }

    private function formData(): array
    {
        return ['locations' => Location::options(), 'devices' => Device::options()];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', Rule::in(array_keys(config('smileit.network_doc_types')))],
            'location_id' => ['nullable', 'exists:locations,id'],
            'device_id' => ['nullable', 'exists:devices,id'],
            'version' => ['nullable', 'string', 'max:30'],
            'document_date' => ['nullable', 'date'],
            'content' => ['nullable', 'string', 'max:500000'],
        ] + AttachmentService::rules(), [], ['title' => 'judul']);
        unset($data['attachments']);
        $data['content'] = isset($data['content']) ? Purifier::clean($data['content'], 'richtext') : null;

        return $data;
    }
}
