<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user()) {
            abort(401);
        }

        return $next($request);
    }
}
