<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class DenyStaffSettingsAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('staff')->check() && ! Auth::guard('admin')->check()) {
            abort(403);
        }

        return $next($request);
    }
}
