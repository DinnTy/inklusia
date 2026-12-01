<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ApiLoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /** POST /api/login — menerbitkan token Sanctum (untuk Postman / aplikasi lain). */
    public function login(ApiLoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak sesuai.']);
        }

        if (! $user->isActive()) {
            return response()->json(['message' => 'Akun belum aktif atau dinonaktifkan.'], 403);
        }

        $minutes = config('sanctum.expiration');
        $token = $user->createToken(
            $request->validated('device_name') ?? 'api-client',
            ['*'],
            $minutes ? now()->addMinutes((int) $minutes) : null
        );
        $user->forceFill(['last_login_at' => now()])->save();
        ActivityLogger::log('api.login', 'Login melalui API', null, $user->id);

        return response()->json([
            'message' => 'Login berhasil.',
            'token_type' => 'Bearer',
            'access_token' => $token->plainTextToken,
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            'user' => new UserResource($user),
        ]);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        return response()->json(['message' => 'Token telah dicabut.']);
    }
}
