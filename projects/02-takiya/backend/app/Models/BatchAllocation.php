<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchAllocation extends Model
{
    protected $fillable = ['batch_id', 'point_id', 'portions'];

    protected function casts(): array
    {
        return ['portions' => 'integer'];
    }

    /** @return BelongsTo<CookingBatch, $this> */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(CookingBatch::class, 'batch_id');
    }

    /** @return BelongsTo<DistributionPoint, $this> */
    public function point(): BelongsTo
    {
        return $this->belongsTo(DistributionPoint::class, 'point_id')->withTrashed();
    }
}
