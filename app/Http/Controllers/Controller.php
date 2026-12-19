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

    protected function perPage(Request $request): int
    {
        return in_array($request->integer('per_page'), [10, 25, 50, 100]) ? $request->integer('per_page') : 25;
    }
}
