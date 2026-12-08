<?php

namespace App\Http\Middleware;

use App\Support\Preview\PreviewState;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreviewRole
{
    /**
     * Periksa role viewer preview terhadap role yang diizinkan pada route.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $viewer = PreviewState::viewer($request);

        if ($viewer === null) {
            return redirect()->route('login');
        }

        if (! in_array($viewer['role'] ?? null, $roles, true)) {
            abort(403);
        }

        return $next($request);
    }
}
