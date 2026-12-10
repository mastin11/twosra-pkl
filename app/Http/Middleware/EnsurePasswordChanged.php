<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->hasRole('admin') && $user->must_change_password) {
            if (! $request->routeIs('password.setup', 'password.store', 'logout')) {
                return redirect()->route('password.setup');
            }
        }

        return $next($request);
    }
}
