<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\DonorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Donor extends Model
{
    /** @use HasFactory<DonorFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'country', 'phone', 'email', 'user_id', 'notes'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Donation, $this> */
    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    /** @return HasMany<PublicReport, $this> */
    public function reports(): HasMany
    {
        return $this->hasMany(PublicReport::class);
    }
}
