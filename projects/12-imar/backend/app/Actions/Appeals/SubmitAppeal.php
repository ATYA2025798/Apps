<?php

namespace App\Actions\Appeals;

use App\Enums\AppealStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Appeal;
use App\Models\CaseFile;
use Illuminate\Http\UploadedFile;

/** The home owner may have one open appeal per case at a time (spec §3). Idempotent by client_uuid. */
final class SubmitAppeal
{
    /** @param list<UploadedFile> $photos */
    public function handle(CaseFile $case, string $text, array $photos = [], ?string $clientUuid = null): Appeal
    {
        if ($clientUuid && ($existing = Appeal::query()->where('case_id', $case->id)->firstWhere('client_uuid', $clientUuid))) {
            return $existing;
        }
        if ($case->appeals()->where('status', AppealStatus::Open->value)->exists()) {
            throw new BusinessRuleException(__('imar.errors.appeal_already_open'), 'text');
        }
        $paths = array_map(fn (UploadedFile $f) => $f->store('appeals/'.$case->id, config('imar.photos.disk')), $photos);

        return Appeal::query()->create([
            'client_uuid' => $clientUuid, 'case_id' => $case->id, 'text' => $text, 'photos' => $paths, 'status' => AppealStatus::Open,
        ]);
    }
}
