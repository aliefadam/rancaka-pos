<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->must_change_password
            && ! $request->routeIs('password.new', 'password.new.store', 'logout', 'app.manifest')) {
            return redirect()->route('password.new', status: $request->isMethodSafe() ? 302 : 303);
        }

        return $next($request);
    }
}
