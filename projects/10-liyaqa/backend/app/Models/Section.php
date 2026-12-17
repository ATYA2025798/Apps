<?php

namespace App\Models;

use App\Domain\OpeningHours;
use App\Enums\SectionKind;
use App\Models\Concerns\Auditable;
use Database\Factories\SectionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Section extends Model
{
    /** @use HasFactory<SectionFactory> */
    use Auditable, HasFactory;

    protected $fillable = ['name', 'kind', 'opening_hours', 'is_active'];

    protected function casts(): array
    {
        return ['kind' => SectionKind::class, 'opening_hours' => 'array', 'is_active' => 'boolean'];
    }

    public function hours(): OpeningHours
    {
        return OpeningHours::from($this->opening_hours);
    }

    /** @return array{id: int, kind: string, hours: OpeningHours} */
    public function snapshot(): array
    {
        return ['id' => $this->id, 'kind' => $this->kind->value, 'hours' => $this->hours()];
    }

    /** @return HasMany<Member, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }
}
