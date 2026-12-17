<?php

namespace App\Models;

use App\Enums\PhotoStage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

/** Photos live on the private "local" disk and are served through signed, expiring URLs. */
class TicketPhoto extends Model
{
    protected $fillable = ['ticket_id', 'stage', 'path', 'caption', 'uploaded_by', 'client_uuid'];

    protected function casts(): array
    {
        return ['stage' => PhotoStage::class];
    }

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function url(int $minutes = 60): string
    {
        return URL::temporarySignedRoute('photos.show', now()->addMinutes($minutes), ['photo' => $this->id]);
    }
}
