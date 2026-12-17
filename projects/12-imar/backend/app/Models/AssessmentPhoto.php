<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A geotagged, time-stamped field photo, uploaded in resumable chunks. */
class AssessmentPhoto extends Model
{
    protected $fillable = ['client_uuid', 'assessment_id', 'path', 'mime', 'size_bytes', 'received_bytes', 'hash', 'lat', 'lng', 'captured_at', 'completed_at'];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'received_bytes' => 'integer',
            'lat' => 'float',
            'lng' => 'float',
            'captured_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function isComplete(): bool
    {
        return $this->completed_at !== null;
    }

    public function partialPath(): string
    {
        return 'uploads/partial/'.$this->client_uuid.'.part';
    }

    /** @return BelongsTo<Assessment, $this> */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }
}
