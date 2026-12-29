<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $input = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['bail', 'required', 'string', 'min:8', 'confirmed', function ($key, $value, $fail) {
                if (strlen($value) > 72 || str_contains($value, "\0")) {
                    $fail('Kata sandi maksimal 72 byte dan tidak boleh mengandung karakter NUL.');
                }
            }],
            'role' => ['missing'],
            'is_admin' => ['missing'],
        ]);

        $input['password'] = Hash::make($input['password']);
        $user = User::create($input);

        return response()->json(['user' => $user->refresh()], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        // Check credentials without opening a Filament session.
        $guard = Auth::guard('web');
        if (! $guard->validate($credentials)) {
            return response()->json(['message' => 'Email atau kata sandi salah.'], 401);
        }

        $user = $guard->getLastAttempted();
        $expiresAt = now()->addHours(8);
        $token = $user->createToken('firstoffice', ['*'], $expiresAt);

        return response()->json([
            'user' => $user,
            'token_type' => 'Bearer',
            'token' => $token->plainTextToken,
            'expires_at' => $expiresAt,
        ])->header('Cache-Control', 'no-store');
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        abort_unless($token instanceof PersonalAccessToken, 401, 'Gunakan token Bearer.');

        $token->delete();

        return response()->json(['message' => 'Logout berhasil.']);
    }
}
