@props(['model'])
<div class="text-xs text-gray-500">
    Dibuat {{ tgl($model->created_at, 'd M Y H:i') }}@if ($model->creator ?? null) oleh {{ $model->creator->name }}@endif
    @if ($model->updated_at && $model->updated_at->ne($model->created_at)) · Diubah {{ tgl($model->updated_at, 'd M Y H:i') }}@if ($model->editor ?? null) oleh {{ $model->editor->name }}@endif @endif
</div>
