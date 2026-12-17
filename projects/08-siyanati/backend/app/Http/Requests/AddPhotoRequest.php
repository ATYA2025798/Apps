<?php

namespace App\Http\Requests;

use App\Enums\PhotoStage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddPhotoRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'stage' => ['required', Rule::in([PhotoStage::Before->value, PhotoStage::After->value])],
            'caption' => ['nullable', 'string', 'max:120'],
            'client_uuid' => ['nullable', 'uuid'],
        ];
    }
}
