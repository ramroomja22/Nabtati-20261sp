<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * يسمح بالدخول فقط للأدوار المحددة.
 * الاستخدام في المسارات:
 *   ->middleware('role:admin')
 *   ->middleware('role:nursery_manager')
 *   ->middleware('role:customer,nursery_manager')   (أكثر من دور)
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            throw new AuthenticationException();
        }

        $userRole = $user->role?->name?->value;

        if (! in_array($userRole, $roles, true)) {
            throw new AccessDeniedHttpException('You do not have permission to access this resource.');
        }

        return $next($request);
    }
}
