<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mode demo (DEMO_MODE=true): pengunjung boleh mencoba semua fitur, tetapi tidak boleh
 * mengganti password/email akun demo atau mengubah/menghapus pengguna, supaya akun demo
 * tetap bisa dipakai orang lain. Tidak berpengaruh apa pun bila DEMO_MODE=false.
 */
class DemoGuard
{
    private const BLOCKED = ['profile.update', 'profile.password', 'settings.users.update', 'settings.users.destroy', 'settings.users.store'];

    public function handle(Request $request, Closure $next): Response
    {
        if (config('smileit.demo') && ! $request->isMethodSafe() && $request->routeIs(...self::BLOCKED)) {
            return back()->with('warning', 'Mode demo: akun & pengguna tidak bisa diubah agar demo tetap bisa dicoba orang lain.');
        }

        return $next($request);
    }
}
