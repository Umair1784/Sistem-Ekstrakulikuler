<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePreviewIsLocal
{
    /**
     * Pastikan route preview hanya dapat diakses pada APP_ENV=local dan EKSKULKU_MOCK=true.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->environment('local') || config('ekskulku.mock', false) !== true) {
            abort(404);
        }

        return $next($request);
    }
}
