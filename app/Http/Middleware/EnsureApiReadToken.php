<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * API tokens are made by admins (Admin › API tokens). A token stops working
 * when its admin loses the role or is deactivated, or when it lacks "read".
 */
class EnsureApiReadToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isAdmin() || ! $user->is_active || ! $user->tokenCan('read')) {
            return response()->json(['message' => 'This token cannot read the API.'], 403);
        }

        return $next($request);
    }
}
