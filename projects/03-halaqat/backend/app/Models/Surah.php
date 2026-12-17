<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Read-only reference data (Tanzil Quran metadata). */
class Surah extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['ayah_count' => 'integer', 'start_page' => 'integer', 'end_page' => 'integer'];
    }

    public function displayName(?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'en' ? $this->name_en : $this->name_ar;
    }
}
