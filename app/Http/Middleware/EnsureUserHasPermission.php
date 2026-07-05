<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasPermission($permission)) {
            return response()->json(
                [
                    'success' => false,
                    'message' => 'Forbidden: Insufficient permissions.',
                    'data' => null,
                    'error' => 'Forbidden: Insufficient permissions.'
                ],
                403
            );
        }

        return $next($request);
    }
}
