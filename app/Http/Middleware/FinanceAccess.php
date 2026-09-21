<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets super admins (is_admin) and users holding any finance_* permission into
 * the finance area, without giving them access to the rest of /admin.
 */
class FinanceAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $hasFinance = $user->is_admin
            || $user->getAllPermissions()->contains(fn ($p) => str_starts_with($p->name, 'finance_'));

        abort_unless($hasFinance, 403, 'You do not have access to Finance.');

        return $next($request);
    }
}
