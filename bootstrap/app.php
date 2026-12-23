<?php

use App\Http\Middleware\EnsureAccountUsable;
use App\Http\Middleware\IgnoreArrayQuery;
use App\Http\Middleware\RestrictIp;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(prepend: [RestrictIp::class], append: [SecurityHeaders::class, IgnoreArrayQuery::class]);
        // Spasi di awal/akhir password vault adalah bagian dari password
        $middleware->trimStrings(except: ['secret']);
        $middleware->alias(['account' => EnsureAccountUsable::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
        // Percayai reverse proxy agar IP klien & HTTPS terbaca benar.
        // Server kantor: Nginx lokal (bawaan). Cloud (Render dll): isi TRUSTED_PROXIES=* di environment.
        $proxies = env('TRUSTED_PROXIES', '127.0.0.1,::1');
        $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        $middleware->appendToGroup('web', \App\Http\Middleware\DemoGuard::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Jangan pernah mem-flash field rahasia ke session saat validasi gagal
        $exceptions->dontFlash(['password', 'password_confirmation', 'current_password', 'secret', 'secret_notes']);
        // Sesi/token kedaluwarsa (419): jangan tampilkan halaman error, kembalikan ke form dengan pesan jelas
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.'], 419);
            }
            if ($request->routeIs('logout') || ! $request->user()) {
                return redirect()->route($request->routeIs('tickets.*') ? 'tickets.create' : 'login')
                    ->with('error', 'Sesi kedaluwarsa. Silakan ulangi.');
            }

            return back()->withInput($request->except(['password', 'password_confirmation', 'current_password', 'secret', 'secret_notes', '_token']))
                ->with('error', 'Sesi halaman sudah kedaluwarsa (terlalu lama dibuka). Data belum tersimpan — silakan klik simpan sekali lagi.');
        });

        // Upload melebihi post_max_size server
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, Request $request) {
            $msg = 'Ukuran file yang diunggah terlalu besar (batas server '.human_kb(upload_limit_kb()).' per file). Perkecil file lalu coba lagi.';

            return $request->expectsJson() ? response()->json(['message' => $msg], 413) : back()->with('error', $msg);
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
