<?php

namespace App\Http\Middleware;

use App\Support\Preview\PreviewState;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreviewAuthenticate
{
    /**
     * Pastikan request memiliki sesi viewer preview lokal.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (PreviewState::viewer($request) === null) {
            return redirect()->route('login');
        }

        return $next($request);
    }
}
