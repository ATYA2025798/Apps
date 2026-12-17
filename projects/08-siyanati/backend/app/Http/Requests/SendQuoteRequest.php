<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Quote lines: unit_price in agorot. */
class SendQuoteRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.description' => ['required', 'string', 'max:120'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:20'],
            'items.*.unit_price' => ['required', 'integer', 'min:0', 'max:10000000'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
