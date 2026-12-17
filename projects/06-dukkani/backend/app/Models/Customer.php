<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * A shop customer. The balance is NEVER stored: it is always Σ ledger_entries.amount_minor
 * (positive = the customer owes the shop).
 */
class Customer extends Model
{
    use Auditable, BelongsToShop, HasFactory, SoftDeletes;

    protected $fillable = ['shop_id', 'name', 'phone', 'credit_limit_minor', 'notes', 'client_uuid', 'created_by'];

    protected $hidden = ['statement_token'];

    protected function casts(): array
    {
        return ['credit_limit_minor' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(function (Customer $c) {
            $c->statement_token ??= self::newToken();
        });
    }

    public static function newToken(): string
    {
        return Str::random(40);
    }

    /** @return HasMany<LedgerEntry, $this> */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    /** @return HasMany<Sale, $this> */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function balanceMinor(): int
    {
        if (array_key_exists('balance_minor', $this->attributes)) {
            return (int) $this->attributes['balance_minor'];
        }

        return (int) $this->ledgerEntries()->sum('amount_minor');
    }

    /** Adds `balance_minor` (Σ ledger) as a select column. */
    public function scopeWithBalance(Builder $q): Builder
    {
        return $q->addSelect([
            'balance_minor' => LedgerEntry::query()->selectRaw('COALESCE(SUM(amount_minor), 0)')
                ->whereColumn('ledger_entries.customer_id', 'customers.id'),
        ]);
    }

    public function scopeInDebt(Builder $q): Builder
    {
        return $q->whereRaw('(select COALESCE(SUM(amount_minor), 0) from ledger_entries where ledger_entries.customer_id = customers.id) > 0');
    }

    public function statementUrl(): string
    {
        return route('statement.show', $this->statement_token);
    }

    public function regenerateToken(): void
    {
        $this->forceFill(['statement_token' => self::newToken()])->save();
    }
}
