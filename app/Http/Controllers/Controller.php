<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /** Ambil filter lokasi (query ?location=) yang valid. */
    protected function locationFilter(Request $request): ?int
    {
        $id = $request->integer('location');

        return $id > 0 ? $id : null;
    }

    /** Filter tanggal dari query; tanggal yang tidak valid diabaikan (MySQL menolaknya dengan error). */
    protected function dateFilter(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        return is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $value : null;
    }

    protected function perPage(Request $request): int
    {
        return in_array($request->integer('per_page'), [10, 25, 50, 100]) ? $request->integer('per_page') : 25;
    }
}
