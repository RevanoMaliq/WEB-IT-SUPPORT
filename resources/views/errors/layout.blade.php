<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('code') · Smile IT Center</title>
    <style>
        body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f1f4fa;font-family:system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;color:#172648}
        .box{max-width:440px;margin:24px;background:#fff;border-radius:16px;padding:36px;box-shadow:0 1px 3px rgba(15,27,53,.12);text-align:center}
        .code{display:inline-block;background:#172648;color:#fff;border-radius:10px;padding:6px 14px;font-weight:700;font-size:14px;letter-spacing:.05em}
        h1{font-size:20px;margin:18px 0 8px} p{color:#4b5563;font-size:14px;line-height:1.6;margin:0 0 22px}
        a{display:inline-block;background:#4553e3;color:#fff;text-decoration:none;padding:10px 18px;border-radius:8px;font-size:14px;font-weight:600;margin:4px}
        a.sec{background:#fff;color:#172648;border:1px solid #d1d5db}
    </style>
</head>
<body>
<div class="box">
    <span class="code">@yield('code')</span>
    <h1>@yield('title')</h1>
    <p>@yield('message')</p>
    <a href="{{ url('/') }}">Ke Dashboard</a>
    <a href="javascript:history.back()" class="sec">Kembali</a>
</div>
</body>
</html>
