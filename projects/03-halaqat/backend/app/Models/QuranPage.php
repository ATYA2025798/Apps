<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Read-only reference data: one row per Madani mushaf page (1..604). */
class QuranPage extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $guarded = [];
}
