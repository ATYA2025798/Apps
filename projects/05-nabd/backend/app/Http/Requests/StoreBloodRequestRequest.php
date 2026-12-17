<?php

namespace App\Http\Requests;

use App\Enums\BloodType;
use App\Enums\Component;
use App\Enums\Urgency;
use App\Models\BloodRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBloodRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', BloodRequest::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return self::fieldRules() + [
            'client_uuid' => ['nullable', 'uuid'],
            'hospital_id' => [$this->user()?->isAdmin() ? 'required' : 'prohibited', 'integer', 'exists:hospitals,id'],
        ];
    }

    /** Shared with the Filament form. @return array<string, mixed> */
    public static function fieldRules(): array
    {
        return [
            'blood_type' => ['required', Rule::enum(BloodType::class)],
            'component' => ['required', Rule::enum(Component::class)],
            'units_needed' => ['required', 'integer', 'min:1', 'max:50'],
            'urgency' => ['required', Rule::enum(Urgency::class)],
            // privacy: initials only (2–3 letters, Arabic or Latin, optional dots/spaces)
            'patient_initials' => ['required', 'string', 'max:5', 'regex:/^[\p{L}][\p{L}.\s]{0,3}[\p{L}.]?$/u'],
            'department' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:255'],
            'expires_in_hours' => ['nullable', 'integer', 'min:'.config('nabd.request_hours.min'), 'max:'.config('nabd.request_hours.max')],
        ];
    }
}
