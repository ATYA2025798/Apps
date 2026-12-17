<?php

namespace App\Http\Requests;

use App\Enums\UpdateType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrphanUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_uuid' => ['required', 'uuid'],
            'type' => ['required', Rule::enum(UpdateType::class)],
            'body' => ['required', 'string', 'min:3', 'max:2000'],
            'visible_to_sponsor' => ['nullable', 'boolean'],
        ];
    }
}
