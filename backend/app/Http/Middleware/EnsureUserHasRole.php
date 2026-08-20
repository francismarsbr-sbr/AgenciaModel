<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->rol) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        if (! in_array($user->rol->slug, $roles, true)) {
            return response()->json(['message' => 'Acceso denegado para este rol'], 403);
        }

        return $next($request);
    }
}
