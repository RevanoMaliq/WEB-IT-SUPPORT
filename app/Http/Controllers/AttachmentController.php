<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends Controller
{
    public function show(Request $request, Attachment $attachment)
    {
        $owner = $attachment->attachable;
        abort_unless($owner && $owner->attachmentsVisibleTo($request->user()), 403);
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        // Hanya tipe aman yang boleh ditampilkan langsung di browser (cegah XSS lewat SVG/HTML)
        $inline = $request->boolean('inline') && $attachment->isInlineSafe();
        $headers = ['Content-Type' => $inline ? $attachment->mime : 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff'];

        return $inline
            ? Storage::disk('local')->response($attachment->path, $attachment->original_name, $headers)
            : Storage::disk('local')->download($attachment->path, $attachment->original_name, $headers);
    }

    public function destroy(Attachment $attachment)
    {
        $owner = $attachment->attachable;
        $attachment->delete(); // soft delete; file tetap ada sampai dibersihkan
        AuditLogger::log('deleted', 'Lampiran: '.$attachment->original_name, $owner);

        return back()->with('success', 'Lampiran dihapus.');
    }
}
