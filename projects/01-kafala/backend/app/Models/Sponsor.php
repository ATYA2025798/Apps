<?php

namespace App\Models;

use App\Enums\ContactMethod;
use App\Enums\Currency;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sponsor extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['user_id', 'name', 'country', 'phone', 'email', 'preferred_currency', 'contact_method', 'notes'];

    protected function casts(): array
    {
        return [
            'preferred_currency' => Currency::class,
            'contact_method' => ContactMethod::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Sponsorship, $this> */
    public function sponsorships(): HasMany
    {
        return $this->hasMany(Sponsorship::class);
    }

    /** @return HasManyThrough<Payment, Sponsorship, $this> */
    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(Payment::class, Sponsorship::class);
    }
}
