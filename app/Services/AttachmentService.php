<?php

namespace App\Services;

use App\Models\Attachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Menyimpan lampiran ke disk privat (storage/app/private), tidak bisa diakses langsung lewat URL. */
class AttachmentService
{
    public static function rules(): array
    {
        return [
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'max:'.upload_limit_kb(), 'extensions:'.config('smileit.upload.mimes')],
        ];
    }

    /** @param  UploadedFile[]|null  $files */
    public static function storeMany(Model $model, ?array $files): void
    {
        foreach ($files ?? [] as $file) {
            if ($file instanceof UploadedFile && $file->isValid()) {
                self::store($model, $file);
            }
        }
    }

    public static function store(Model $model, UploadedFile $file, ?string $caption = null): Attachment
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $path = $file->storeAs('attachments/'.now()->format('Y/m'), Str::uuid().'.'.$ext, 'local');

        $att = $model->attachments()->create([
            'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'path' => $path,
            // MIME dideteksi dari isi file (bukan dari browser) agar tidak bisa dipalsukan
            'mime' => $file->getMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize(),
            'caption' => $caption,
            'uploaded_by' => auth()->id(),
        ]);
        AuditLogger::log('created', 'Lampiran: '.$att->original_name, $model);

        return $att;
    }

    public static function storeImage(UploadedFile $file, string $dir): string
    {
        $ext = strtolower($file->extension() ?: 'jpg');

        return $file->storeAs($dir, Str::uuid().'.'.$ext, 'local');
    }

    public static function deleteFile(?string $path): void
    {
        if ($path && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }
}
