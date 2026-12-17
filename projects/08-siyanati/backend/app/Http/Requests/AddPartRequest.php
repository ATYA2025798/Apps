<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddPartRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'part_id' => ['required', 'integer', Rule::exists('parts', 'id')->whereNull('deleted_at')],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'client_uuid' => ['nullable', 'uuid'],
        ];
    }
}
