<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/** Membatasi akses hanya dari jaringan internal / VPN (ALLOWED_IPS, format CIDR). */
class RestrictIp
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowed = config('smileit.allowed_ips');
        if (! empty($allowed) && ! IpUtils::checkIp((string) $request->ip(), $allowed)) {
            abort(403, 'Akses hanya diizinkan dari jaringan internal atau VPN kantor.');
        }

        return $next($request);
    }
}
