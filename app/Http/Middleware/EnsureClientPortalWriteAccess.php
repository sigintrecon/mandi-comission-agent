<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureClientPortalWriteAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $role = (string) $request->attributes->get('clientPortalRole');
        $routeName = (string) $request->route()?->getName();
        $isAllowedProfileOrLogout = in_array($routeName, [
            'client.portal.profile.update',
            'client.portal.logout',
        ], true);

        if (
            $role === 'staff'
            && ! $request->isMethodSafe()
            && ! $isAllowedProfileOrLogout
        ) {
            abort(403, 'Your role has read-only access to workspace data.');
        }

        return $next($request);
    }
}
