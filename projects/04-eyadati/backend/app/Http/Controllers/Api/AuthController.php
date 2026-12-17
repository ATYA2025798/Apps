<?php

namespace App\Http\Controllers\Api;

use App\Auth\OtpService;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Patient;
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
     * Doctors (and patients with a password) sign in with phone + password.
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
            throw ValidationException::withMessages(['phone' => [__('eyadati.errors.invalid_credentials')]]);
        }
        if (! $user->is_active || ! $user->hasAnyRole(Role::appRoles())) {
            throw ValidationException::withMessages(['phone' => [__('eyadati.errors.inactive_account')]]);
        }

        return $this->tokenResponse($user, $data['device_name'] ?? 'mobile');
    }

    /**
     * Patients: request a one-time code. In the demo environment the code is 123456 and is returned as `demo_code`.
     *
     * @unauthenticated
     */
    public function requestOtp(Request $request, OtpService $otp): JsonResponse
    {
        $data = $request->validate(['phone' => ['required', 'string', 'regex:'.Phone::ANY_REGEX]]);
        $code = $otp->issue($data['phone']);

        return response()->json(['message' => __('eyadati.otp.sent'), 'demo_code' => $code, 'expires_in' => OtpService::TTL_SECONDS]);
    }

    /**
     * Patients: verify the code. Creates the patient account on first sign-in and links existing
     * clinic patient rows with the same phone (so earlier web/phone bookings show up in the app).
     *
     * @unauthenticated
     */
    public function verifyOtp(Request $request, OtpService $otp): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'regex:'.Phone::ANY_REGEX],
            'code' => ['required', 'string', 'size:6'],
            'name' => ['nullable', 'string', 'max:120'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);
        if (! $otp->verify($data['phone'], $data['code'])) {
            throw ValidationException::withMessages(['code' => [__('eyadati.errors.otp_invalid')]]);
        }

        $user = User::query()->where('phone', $data['phone'])->first();
        if ($user && ! $user->isPatient()) {
            throw ValidationException::withMessages(['phone' => [__('eyadati.errors.otp_staff')]]);
        }
        if ($user && ! $user->is_active) {
            throw ValidationException::withMessages(['phone' => [__('eyadati.errors.inactive_account')]]);
        }
        if (! $user) {
            $known = Patient::query()->where('phone', $data['phone'])->value('name');
            $user = User::query()->create([
                'name' => $data['name'] ?? $known ?? __('eyadati.unnamed_patient'),
                'phone' => $data['phone'],
                'password' => Str::random(40),
            ])->assignRole(Role::Patient->value);
        }
        Patient::query()->where('phone', $data['phone'])->whereNull('user_id')->update(['user_id' => $user->id]);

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
