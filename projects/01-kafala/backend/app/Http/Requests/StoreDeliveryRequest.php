<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // role middleware + RecordDelivery rules (assignment, session ownership)
    }

    public function rules(): array
    {
        return [
            'client_uuid' => ['required', 'uuid'],
            'session_uuid' => ['required', 'uuid'],
            'payment_id' => ['required', 'integer'],
            'delivered_at' => ['required', 'date', 'before_or_equal:'.now()->addDay()->toDateTimeString()],
            'signature_png' => ['required', 'string', 'max:7000000'],
            'photo_jpeg' => ['nullable', 'string', 'max:7000000'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }
}
