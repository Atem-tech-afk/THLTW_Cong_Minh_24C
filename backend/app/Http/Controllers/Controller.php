<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Resolve and clamp the pagination size from the request's per_page query param.
     */
    protected function resolvePerPage(Request $request, int $default = 12, int $max = 100): int
    {
        $perPage = (int) $request->query('per_page', $default);
        if ($perPage < 1) {
            return $default;
        }

        return min($perPage, $max);
    }
}
