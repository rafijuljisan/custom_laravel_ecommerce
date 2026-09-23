<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsAdmin
{
    /**
     * Grants entry to the /admin panel to:
     *  - super admins (is_admin = true), and
     *  - any user who has been assigned at least one permission.
     *
     * This replaces the old static is_admin-only check. Actual page-level
     * access is still enforced per-route via `can:` middleware below, so
     * this only acts as the outer "may enter the admin area at all" gate.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $hasAdminAccess = $user->is_admin || $user->getAllPermissions()->isNotEmpty();

        if (! $hasAdminAccess) {
            return redirect()->route('customer.dashboard')
                ->with('error', 'You do not have admin access.');
        }

        return $next($request);
    }
}
