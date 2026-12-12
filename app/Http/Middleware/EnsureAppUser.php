<?php

namespace App\Http\Middleware;

use App\Http\Controllers\API\App\AppAuthController;
use App\Models\Store;
use Closure;
use Illuminate\Http\Request;

/**
 * Every Oppah app call (api/app/v1) after login: the token must be an app
 * token of a still-active staff user. Admins pick the store they look at with
 * the X-Store-Id header (the portal keeps it in the session instead), so
 * Store::currentId() gives the same answer in the API as on the website.
 * Cashiers are always held to their own store, whatever they send.
 */
class EnsureAppUser
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        abort_unless(
            $user && $user->tokenCan('app') && $user->status === 'Active' && in_array($user->role, AppAuthController::ROLES, true),
            403,
            'Not allowed. / Hairuhusiwi.'
        );

        // Drivers only use the Trucks module; while it is off they are signed out.
        abort_if($user->role === \App\Models\User::ROLE_DRIVER && !config('modules.trucks_app'), 403, 'The Trucks (Magari) module is turned off for now. / Moduli ya Magari imezimwa kwa sasa.');

        $picked = $request->header('X-Store-Id');
        if ($user->hasFullAccess() && ctype_digit((string) $picked)) {
            session()->put(Store::SESSION_KEY, (int) $picked);
        }

        return $next($request);
    }
}
