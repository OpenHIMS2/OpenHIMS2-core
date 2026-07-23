<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class UnitAdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect('/')->with('error', 'Please log in to continue.');
        }

        $user = Auth::user();

        // Super admins run the full admin panel; clinical users have no business here.
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        if (!$user->isUnitAdmin()) {
            return redirect()->route('clinical.dashboard');
        }

        return $next($request);
    }
}
