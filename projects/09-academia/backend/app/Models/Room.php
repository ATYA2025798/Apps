<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = ['name', 'capacity', 'location', 'has_screen'];

    protected function casts(): array
    {
        return ['capacity' => 'integer', 'has_screen' => 'boolean'];
    }

    /** @return HasMany<Group, $this> */
    public function groups(): HasMany
    {
        return $this->hasMany(Group::class);
    }
}
