<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasRole($roles)) {
            return response()->json(
                [
                    'success' => false,
                    'message' => 'Forbidden: Insufficient role permissions.',
                    'data' => null,
                    'error' => 'Forbidden: Insufficient permissions.'
                ],
                403
            );
        }

        return $next($request);
    }
}
