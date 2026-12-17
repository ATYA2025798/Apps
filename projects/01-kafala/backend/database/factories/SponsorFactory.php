<?php

namespace Database\Factories;

use App\Enums\ContactMethod;
use App\Enums\Currency;
use App\Models\Sponsor;
use Database\Support\ArabicNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Sponsor> */
class SponsorFactory extends Factory
{
    /** country => [dial code, currency]. Numbers below use a fictional 5550 block. */
    public const COUNTRIES = [
        'SA' => ['966', 'USD'], 'AE' => ['971', 'USD'], 'QA' => ['974', 'USD'], 'KW' => ['965', 'USD'],
        'JO' => ['962', 'JOD'], 'TR' => ['90', 'USD'], 'DE' => ['49', 'USD'], 'GB' => ['44', 'USD'],
        'US' => ['1', 'USD'], 'MY' => ['60', 'USD'], 'PS' => ['970', 'ILS'],
    ];

    public function definition(): array
    {
        $country = fake()->randomElement(array_keys(self::COUNTRIES));
        [$dial, $currency] = self::COUNTRIES[$country];

        return [
            'name' => ArabicNames::person('male'),
            'country' => $country,
            'phone' => '+'.$dial.'5550'.fake()->unique()->numerify('####'),
            'email' => fake()->unique()->userName().'@example.com',
            'preferred_currency' => Currency::from($currency),
            'contact_method' => fake()->randomElement([ContactMethod::Whatsapp, ContactMethod::Whatsapp, ContactMethod::Email]),
        ];
    }
}
