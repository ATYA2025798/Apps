<?php

namespace App\Http\Controllers\Api;

use App\Auth\OtpService;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Hospital staff (and admins) sign in with phone + password.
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
            throw ValidationException::withMessages(['phone' => [__('nabd.errors.invalid_credentials')]]);
        }
        if (! $user->is_active || ! $user->hasAnyRole(Role::dashboardRoles())) {
            throw ValidationException::withMessages(['phone' => [__('nabd.errors.inactive_account')]]);
        }

        return $this->tokenResponse($user, $data['device_name'] ?? 'mobile');
    }

    /**
     * Donors: request a one-time code. Outside production the code is 123456 and is returned as `demo_code`.
     *
     * @unauthenticated
     */
    public function requestOtp(Request $request, OtpService $otp): JsonResponse
    {
        $data = $request->validate(['phone' => ['required', 'string', 'regex:'.Phone::ANY_REGEX]]);
        $code = $otp->issue($data['phone']);

        return response()->json(['message' => __('nabd.otp.sent'), 'demo_code' => $code, 'expires_in' => OtpService::TTL_SECONDS]);
    }

    /**
     * Donors: verify the code. Creates the donor account on first sign-in; the profile (blood type, city…)
     * is completed with `PUT donor/profile` (see `user.has_donor_profile`).
     *
     * @unauthenticated
     */
    public function verifyOtp(Request $request, OtpService $otp): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'regex:'.Phone::ANY_REGEX],
            'code' => ['required', 'string', 'size:6'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);
        if (! $otp->verify($data['phone'], $data['code'])) {
            throw ValidationException::withMessages(['code' => [__('nabd.errors.otp_invalid')]]);
        }

        $user = User::query()->where('phone', $data['phone'])->first();
        if ($user && ! $user->isDonor()) {
            throw ValidationException::withMessages(['phone' => [__('nabd.errors.otp_staff')]]);
        }
        if ($user && ! $user->is_active) {
            throw ValidationException::withMessages(['phone' => [__('nabd.errors.inactive_account')]]);
        }
        $user ??= User::query()->create([
            'name' => __('nabd.unnamed_donor'),
            'phone' => $data['phone'],
            'password' => Str::random(40),
            'locale' => app()->getLocale(),
        ])->assignRole(Role::Donor->value);

        return $this->tokenResponse($user, $data['device_name'] ?? 'mobile');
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

    private function tokenResponse(User $user, string $device): JsonResponse
    {
        $token = $user->createToken($device, $user->getRoleNames()->all());

        return response()->json(['token' => $token->plainTextToken, 'user' => new UserResource($user)]);
    }
}
