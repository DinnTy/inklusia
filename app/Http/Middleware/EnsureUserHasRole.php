<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pembatas akses berbasis role. Contoh: ->middleware('role:admin') atau 'role:teacher,admin'.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasRole(...$roles)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses ditolak untuk role Anda.'], 403);
            }
            abort(403, 'Halaman ini tidak tersedia untuk role Anda.');
        }

        return $next($request);
    }
}
