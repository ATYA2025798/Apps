<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SyncClaimsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isDistributor();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'claims' => ['required', 'array', 'min:1', 'max:500'],
            'claims.*.client_uuid' => ['required', 'uuid', 'distinct'],
            'claims.*.household_id' => ['required_without:claims.*.qr_token', 'nullable', 'integer'],
            'claims.*.qr_token' => ['required_without:claims.*.household_id', 'nullable', 'string', 'max:40'],
            'claims.*.batch_id' => ['required', 'integer'],
            'claims.*.point_id' => ['required', 'integer'],
            'claims.*.claimed_at' => ['required', 'date', 'before_or_equal:'.now()->addMinutes(10)->toIso8601String()],
            'claims.*.device_id' => ['nullable', 'string', 'max:100'],
        ];
    }
}
