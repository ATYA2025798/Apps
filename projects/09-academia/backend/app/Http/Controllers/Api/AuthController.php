<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /** POST /api/v1/auth/login {phone, password, device_name?} → {token, user}. App roles only (trainer, student). */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::query()->where('phone', $data['phone'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['phone' => [__('academia.auth.failed')]]);
        }
        if (! $user->is_active) {
            throw ValidationException::withMessages(['phone' => [__('academia.auth.inactive')]]);
        }
        if (! $user->hasAnyRole(Role::appRoles())) {
            throw ValidationException::withMessages(['phone' => [__('academia.auth.no_app_access')]]);
        }

        $token = $user->createToken($data['device_name'] ?? 'mobile', $user->getRoleNames()->all());

        return response()->json([
            'token' => $token->plainTextToken,
            'user' => new UserResource($user->load('trainer', 'student')),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'ok']);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('trainer', 'student'));
    }

    /** POST /api/v1/me/password {current_password, password, password_confirmation} */
    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ]);
        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => [__('academia.auth.failed')]]);
        }
        $user->update(['password' => $data['password']]);

        return response()->json(['message' => __('academia.auth.password_changed')]);
    }
}
