<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Role
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        abort_unless($request->user()?->isRole(...$roles), 403, 'Anda tidak punya akses ke halaman ini.');

        return $next($request);
    }
}
