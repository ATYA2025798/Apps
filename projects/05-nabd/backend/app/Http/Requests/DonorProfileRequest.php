<?php

namespace App\Http\Requests;

use App\Enums\BloodType;
use App\Enums\Component;
use App\Enums\Gender;
use App\Support\Clock;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DonorProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isDonor();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $year = (int) Clock::now()->format('Y');
        $creating = $this->user()?->donor === null;
        $req = $creating ? 'required' : 'sometimes';

        return [
            'name' => [$req, 'string', 'min:2', 'max:120'],
            'gender' => [$req, Rule::enum(Gender::class)],
            'birth_year' => [$req, 'integer', 'min:'.($year - config('nabd.max_age')), 'max:'.($year - config('nabd.min_age'))],
            'blood_type' => [$req, Rule::enum(BloodType::class)],
            'city' => [$req, 'string', Rule::in(array_keys(config('nabd.cities')))],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'available' => ['sometimes', 'boolean'],
            'notify_radius_km' => ['sometimes', 'integer', 'min:'.config('nabd.radius_km.min'), 'max:'.config('nabd.radius_km.max')],
            'last_donation_at' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.Clock::today()],
            'last_donation_component' => ['nullable', Rule::enum(Component::class)],
        ];
    }
}
