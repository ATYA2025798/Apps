<?php

namespace App\Http\Requests;

use App\Enums\RecitationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // per-student authorization happens in the controller (policy "teach")
    }

    /** @return array<string, mixed> */
    public static function itemRules(string $prefix = ''): array
    {
        return [
            $prefix.'client_uuid' => ['required', 'uuid'],
            $prefix.'student_id' => ['required', 'integer'],
            $prefix.'type' => ['required', Rule::enum(RecitationType::class)],
            $prefix.'from_surah' => ['required', 'integer', 'between:1,114'],
            $prefix.'from_ayah' => ['required', 'integer', 'min:1', 'max:286'],
            $prefix.'to_surah' => ['required', 'integer', 'between:1,114'],
            $prefix.'to_ayah' => ['required', 'integer', 'min:1', 'max:286'],
            $prefix.'grade' => ['required', 'integer', 'between:1,5'],
            $prefix.'mistakes' => ['nullable', 'integer', 'min:0', 'max:200'],
            $prefix.'note' => ['nullable', 'string', 'max:500'],
            $prefix.'recited_on' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function rules(): array
    {
        return self::itemRules();
    }
}
