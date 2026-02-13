<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class CanAny
{
    /**
     * Proverava da li korisnik ima bilo koju od zadatih dozvola.
     *
     * @param  string  ...$abilities  Dozvole odvojene zarezom kada se prosleđuje kao string
     */
    public function handle(Request $request, Closure $next, string ...$abilities): Response
    {
        if (Gate::any($abilities)) {
            return $next($request);
        }

        abort(403);
    }
}
