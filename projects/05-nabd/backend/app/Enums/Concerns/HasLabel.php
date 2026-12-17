<?php

namespace App\Enums\Concerns;

trait HasLabel
{
    abstract public static function translationKey(): string;

    public function label(?string $locale = null): string
    {
        return __('enums.'.static::translationKey().'.'.$this->value, [], $locale);
    }

    /** Filament HasLabel contract compatible accessor. */
    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return $this->color();
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        $out = [];
        foreach (static::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn ($c) => $c->value, static::cases());
    }
}
