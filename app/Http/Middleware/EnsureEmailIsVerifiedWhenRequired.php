<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifikasi email bersifat wajib hanya jika INKLUSIA_REQUIRE_EMAIL_VERIFICATION=true.
 */
class EnsureEmailIsVerifiedWhenRequired
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (config('inklusia.require_email_verification') && $user && ! $user->hasVerifiedEmail()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Email Anda belum diverifikasi.'], 409)
                : redirect()->route('verification.notice');
        }

        return $next($request);
    }
}
