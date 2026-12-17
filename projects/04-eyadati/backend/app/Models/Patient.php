<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToClinic;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Contact data only — Eyadati never stores medical records. */
class Patient extends Model
{
    use Auditable, BelongsToClinic, HasFactory, SoftDeletes;

    protected $fillable = ['clinic_id', 'user_id', 'name', 'phone', 'birth_year'];

    protected function casts(): array
    {
        return ['birth_year' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Appointment, $this> */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /** First name only — for public pages. */
    public function firstName(): string
    {
        return explode(' ', trim($this->name))[0];
    }
}
