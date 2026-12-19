<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $article->title }}</title>
    @vite(['resources/css/app.css'])
    <style>@page { margin: 18mm; } body { background: white; }</style>
</head>
<body class="mx-auto max-w-3xl p-8 font-sans text-gray-900" onload="window.print()">
    <div class="mb-6 border-b-2 border-navy-800 pb-3">
        <div class="text-xs uppercase tracking-wide text-gray-500">Smile IT Center · {{ config('smileit.company') }}</div>
        <h1 class="mt-1 text-2xl font-bold text-navy-900">{{ $article->title }}</h1>
        <div class="text-xs text-gray-500">{{ $article->category->name }} · Versi {{ $article->version }} · Diperbarui {{ tgl($article->updated_at, 'd M Y') }}{{ $article->editor ? ' oleh '.$article->editor->name : '' }}</div>
    </div>
    @if ($article->summary)<p class="mb-4 italic text-gray-600">{{ $article->summary }}</p>@endif
    <div class="prose-content">{!! $article->body !!}</div>
    <div class="mt-10 border-t pt-2 text-[10px] text-gray-400">Dokumen internal — dicetak {{ now()->translatedFormat('d F Y H:i') }}</div>
</body>
</html>
