<?php

namespace PictaStudio\Contento\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PictaStudio\Contento\Authorization\AccessManager;
use Symfony\Component\HttpFoundation\Response;

/**
 * Makes the guard holding the authenticated user the default one for the request, so that
 * policies, validation and author tracking all see the same user.
 */
class ResolveContentoUser
{
    public function __construct(private readonly AccessManager $access) {}

    public function handle(Request $request, Closure $next): Response
    {
        $guard = $this->access->resolveGuard();

        if ($guard !== null && $guard !== Auth::getDefaultDriver()) {
            Auth::shouldUse($guard);
        }

        return $next($request);
    }
}
