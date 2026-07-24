<?php

namespace App\Http\Middleware;

use App\Services\Modules\ModuleRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards a module's routes: `->middleware('module.enabled:gp')`. Routes are
 * only registered for enabled modules, but the enabled-set is cached — this
 * closes the window where a module was disabled mid-request-cycle, and gives
 * direct-URL visitors an explanation instead of a dead route.
 */
class EnsureModuleEnabled
{
    public function __construct(private ModuleRegistry $modules)
    {
    }

    public function handle(Request $request, Closure $next, string $code): Response
    {
        if ($this->modules->enabled($code)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'error' => ['status' => 403, 'message' => "The '{$code}' module is disabled."],
            ], 403);
        }

        return response()->view('clinical.module-disabled', ['moduleCode' => $code], 403);
    }
}
