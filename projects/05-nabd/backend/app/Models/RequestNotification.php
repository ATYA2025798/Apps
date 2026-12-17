<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Which donor was notified about which request, in which batch (prevents notifying twice). */
class RequestNotification extends Model
{
    public $timestamps = false;

    protected $fillable = ['blood_request_id', 'donor_id', 'batch_no', 'distance_km', 'notified_at'];

    protected function casts(): array
    {
        return ['notified_at' => 'datetime', 'distance_km' => 'float', 'batch_no' => 'integer'];
    }

    /** @return BelongsTo<Donor, $this> */
    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class);
    }

    /** @return BelongsTo<BloodRequest, $this> */
    public function request(): BelongsTo
    {
        return $this->belongsTo(BloodRequest::class, 'blood_request_id');
    }
}
