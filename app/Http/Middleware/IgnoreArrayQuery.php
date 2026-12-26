<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Filter & pencarian di URL selalu berupa teks. Nilai array (mis. ?q[]=x dari bot/scanner)
 * dibuang agar halaman tetap terbuka, bukan error 500. Pengecualian: ids[] pada cetak label QR.
 */
class IgnoreArrayQuery
{
    public function handle(Request $request, Closure $next): Response
    {
        foreach ($request->query->all() as $key => $value) {
            if (is_array($value) && $key !== 'ids') {
                $request->query->remove($key);
            }
        }

        return $next($request);
    }
}
