<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExchangeRate extends Model
{
    use Auditable, HasFactory;

    protected $fillable = ['from_currency', 'to_currency', 'rate', 'date'];

    protected function casts(): array
    {
        return ['rate' => 'decimal:6', 'date' => 'date'];
    }
}
