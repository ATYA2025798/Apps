<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Guardian extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'relationship', 'phone', 'address', 'region', 'notes'];

    /** @return HasMany<Orphan, $this> */
    public function orphans(): HasMany
    {
        return $this->hasMany(Orphan::class);
    }
}
