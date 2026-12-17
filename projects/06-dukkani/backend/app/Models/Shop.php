<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Hash;

class Shop extends Model
{
    use Auditable, HasFactory;

    protected $fillable = ['name', 'phone', 'address', 'base_currency', 'logo_path'];

    protected $hidden = ['owner_pin_hash'];

    public function setOwnerPin(?string $pin): void
    {
        $this->owner_pin_hash = $pin === null || $pin === '' ? null : Hash::make($pin);
        $this->save();
    }

    public function checkOwnerPin(?string $pin): bool
    {
        return $pin !== null && $pin !== '' && $this->owner_pin_hash !== null && Hash::check($pin, $this->owner_pin_hash);
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** @return HasMany<Customer, $this> */
    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }
}
