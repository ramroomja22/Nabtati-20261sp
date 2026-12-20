<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * يرفض أي طلب من حساب معطّل (is_active = false)،
 * حتى لو كان معه Token صالح من قبل التعطيل.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            throw new AccessDeniedHttpException('This account is inactive. Please contact the administrator.');
        }

        return $next($request);
    }
}
