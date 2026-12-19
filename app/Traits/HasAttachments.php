<?php

namespace App\Traits;

use App\Models\Attachment;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasAttachments
{
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->latest();
    }

    /** Boleh diganti per model untuk membatasi lampiran sensitif. */
    public function attachmentsVisibleTo(User $user): bool
    {
        return true;
    }
}
