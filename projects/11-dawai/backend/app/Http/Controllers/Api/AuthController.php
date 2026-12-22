<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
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
            throw ValidationException::withMessages(['phone' => [__('dawai.errors.invalid_credentials')]]);
        }
        $role = $user->roleEnum();
        if (! $user->is_active || $role === null || ($role->isStaff() && $user->pharmacy_id === null)) {
            throw ValidationException::withMessages(['phone' => [__('dawai.errors.inactive_account')]]);
        }

        $token = $user->createToken($data['device_name'] ?? 'mobile', [$role->value]);

        return response()->json(['token' => $token->plainTextToken, 'user' => new UserResource($user->load('pharmacy'))]);
    }

    /** POST /api/v1/auth/register {name, phone, password, locale?} — patients sign themselves up. */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', Rule::unique('users', 'phone'),
                function ($attr, $value, $fail) {
                    if (! Phone::isLocal($value) && ! Phone::isInternational($value)) {
                        $fail(__('dawai.errors.phone_format'));
                    }
                }],
            'password' => ['required', 'string', 'min:8', 'max:255'],
            'locale' => ['nullable', Rule::in(['ar', 'en'])],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::query()->create([
            'name' => $data['name'], 'phone' => $data['phone'], 'password' => $data['password'],
            'locale' => $data['locale'] ?? 'ar', 'is_active' => true,
        ]);
        $user->assignRole(Role::Patient->value);
        $token = $user->createToken($data['device_name'] ?? 'mobile', [Role::Patient->value]);

        return response()->json(['token' => $token->plainTextToken, 'user' => new UserResource($user->load('pharmacy'))], 201);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'ok']);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('pharmacy'));
    }
}
