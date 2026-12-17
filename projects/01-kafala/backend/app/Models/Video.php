<?php

namespace App\Models;

use App\Enums\VideoStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Video extends Model
{
    protected $fillable = [
        'upload_id', 'uploaded_by', 'upload_length', 'upload_offset', 'original_name', 'mime', 'path',
        'thumbnail_path', 'duration_seconds', 'size_bytes', 'processing_status', 'processing_error',
    ];

    protected function casts(): array
    {
        return [
            'upload_length' => 'integer',
            'upload_offset' => 'integer',
            'duration_seconds' => 'integer',
            'size_bytes' => 'integer',
            'processing_status' => VideoStatus::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** @return HasOne<Delivery, $this> */
    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class);
    }

    public function isComplete(): bool
    {
        return $this->upload_offset >= $this->upload_length;
    }

    public function partialPath(): string
    {
        return 'tus/'.$this->upload_id.'.part';
    }
}
