<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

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
            throw ValidationException::withMessages(['phone' => [__('dukkani.errors.invalid_credentials')]]);
        }
        if (! $user->is_active || $user->shop_id === null || $user->roleEnum() === null) {
            throw ValidationException::withMessages(['phone' => [__('dukkani.errors.inactive_account')]]);
        }

        $token = $user->createToken($data['device_name'] ?? 'mobile', [$user->roleEnum()->value]);

        return response()->json(['token' => $token->plainTextToken, 'user' => new UserResource($user->load('shop'))]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'ok']);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('shop'));
    }

    /** POST /api/v1/auth/verify-pin {pin} → {valid} — lets an online cashier unlock an over-limit credit sale. */
    public function verifyPin(Request $request): JsonResponse
    {
        $data = $request->validate(['pin' => ['required', 'string', 'max:12']]);

        return response()->json(['valid' => $request->user()->shop->checkOwnerPin($data['pin'])]);
    }
}
