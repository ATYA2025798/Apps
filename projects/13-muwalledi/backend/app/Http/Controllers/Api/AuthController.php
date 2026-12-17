<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** The app is for collectors and subscribers; the owner and accountant use the dashboard. */
class AuthController extends Controller
{
    /** POST /api/v1/auth/login {phone, password, device_name?} → {token, user} */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::query()->where('phone', $data['phone'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['phone' => [__('muwalledi.errors.invalid_credentials')]]);
        }
        if (! $user->is_active || ! ($user->isCollector() || $user->isSubscriber())) {
            throw ValidationException::withMessages(['phone' => [__('muwalledi.errors.inactive_account')]]);
        }

        $token = $user->createToken($data['device_name'] ?? 'mobile', [$user->roleEnum()->value]);

        return response()->json(['token' => $token->plainTextToken, 'user' => new UserResource($user)]);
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
