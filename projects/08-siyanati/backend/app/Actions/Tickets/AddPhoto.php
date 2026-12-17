<?php

namespace App\Actions\Tickets;

use App\Enums\PhotoStage;
use App\Exceptions\BusinessRuleException;
use App\Models\Ticket;
use App\Models\TicketPhoto;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/** Before/after photos from the technician (intake photos come from the wizard). Idempotent by client_uuid. */
class AddPhoto
{
    public const MAX_PER_TICKET = 24;

    /** @return array{photo: TicketPhoto, created: bool} */
    public function handle(Ticket $ticket, UploadedFile $file, PhotoStage $stage, ?User $by, ?string $clientUuid = null, ?string $caption = null): array
    {
        if ($clientUuid && ($existing = TicketPhoto::query()->where('client_uuid', $clientUuid)->first())) {
            if ($existing->ticket_id !== $ticket->id) {
                throw new BusinessRuleException(__('siyanati.errors.uuid_conflict'), 'client_uuid');
            }

            return ['photo' => $existing, 'created' => false];
        }
        if (! $ticket->status->isOpen()) {
            throw new BusinessRuleException(__('siyanati.errors.ticket_closed'), 'status');
        }
        if ($ticket->photos()->count() >= self::MAX_PER_TICKET) {
            throw new BusinessRuleException(__('siyanati.errors.too_many_photos', ['max' => self::MAX_PER_TICKET]), 'photo');
        }
        $path = $file->store('tickets/'.$ticket->id, 'local');
        $photo = $ticket->photos()->create([
            'stage' => $stage, 'path' => $path, 'caption' => $caption, 'uploaded_by' => $by?->id, 'client_uuid' => $clientUuid,
        ]);
        $ticket->touch();

        return ['photo' => $photo, 'created' => true];
    }
}
