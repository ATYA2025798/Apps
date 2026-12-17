<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /** Roles that use the mobile app. */
    private const APP_ROLES = [Role::Teacher->value, Role::Parent->value];

    /**
     * Sign in with phone + password (teachers and parents).
     *
     * @unauthenticated
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::query()->where('phone', $data['phone'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['phone' => [__('halaqat.errors.invalid_credentials')]]);
        }
        if (! $user->is_active || ! $user->hasAnyRole(self::APP_ROLES)) {
            throw ValidationException::withMessages(['phone' => [__('halaqat.errors.inactive_account')]]);
        }

        $token = $user->createToken($data['device_name'] ?? 'mobile', $user->getRoleNames()->all());

        return response()->json([
            'token' => $token->plainTextToken,
            'user' => new UserResource($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'ok']);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
