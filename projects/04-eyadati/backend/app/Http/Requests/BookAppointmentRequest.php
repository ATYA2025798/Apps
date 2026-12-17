<?php

namespace App\Http\Requests;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;

class BookAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'client_uuid' => ['nullable', 'uuid'],
            'name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'regex:'.Phone::ANY_REGEX],
            'birth_year' => ['nullable', 'integer', 'between:1900,'.date('Y')],
        ];
    }
}
