<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Refuses a page or API of a module that is switched off (config/modules.php). */
class EnsureModuleOn
{
    const NAMES = ['trucks' => 'Trucks (Magari)', 'trucks_app' => 'Trucks (Magari)'];

    public function handle(Request $request, Closure $next, $module)
    {
        if (config("modules.$module")) {
            return $next($request);
        }
        $name = self::NAMES[$module] ?? $module;
        $message = "The $name module is turned off for now. / Moduli ya $name imezimwa kwa sasa.";

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => $message], 403);
        }

        abort(403, $message);
    }
}
