<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('code') · Smile IT Center</title>
    @include('partials.theme')
    {{-- CSS ditulis di sini (tanpa Vite) supaya halaman error tetap tampil walau build belum ada --}}
    <style>
        :root{--bg:#f4f6f8;--ink:#14181d;--soft:#566270;--accent:#2450a8;--on:#fff;--btn:#dfe6ed}
        [data-theme=dark]{color-scheme:dark;--bg:#14181d;--ink:#eef2f7;--soft:#9caab8;--accent:#a9c4ff;--on:#14181d;--btn:#2b3442}
        body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:var(--bg);color:var(--ink);font-family:'IBM Plex Sans',system-ui,-apple-system,'Segoe UI',Roboto,sans-serif}
        .box{max-width:440px;margin:24px}
        .code{color:var(--soft);font-size:15px}
        h1{font-size:28px;font-weight:600;line-height:1.2;margin:8px 0 12px} p{color:var(--soft);font-size:15px;line-height:1.6;margin:0 0 24px}
        a{display:inline-block;background:var(--accent);color:var(--on);text-decoration:none;padding:11px 18px;border-radius:6px;font-size:14px;font-weight:600;margin:0 6px 6px 0}
        a.sec{background:var(--btn);color:var(--ink)}
    </style>
</head>
<body>
<div class="box">
    <span class="code">Kode @yield('code')</span>
    <h1>@yield('title')</h1>
    <p>@yield('message')</p>
    <a href="{{ url('/') }}">Ke Dashboard</a>
    <a href="javascript:history.back()" class="sec">Kembali</a>
</div>
</body>
</html>
