<?php

namespace App\Support;

use App\Enums\PrivacyLevel;
use App\Models\Orphan;
use Illuminate\Support\Facades\URL;

/**
 * Applies the orphan's privacy_level to anything shown to a sponsor
 * (sponsor API + public share page). Staff and the assigned agent see full data.
 *
 *  full        → full name + photo
 *  initials    → initials of the name only (e.g. "س. ع.") + photo
 *  hidden_face → short display name, no photo (agent is reminded to film hands, not face)
 */
final class OrphanPrivacy
{
    public static function name(Orphan $orphan): string
    {
        return match ($orphan->privacy_level) {
            PrivacyLevel::Full => $orphan->full_name,
            PrivacyLevel::Initials => self::initials($orphan->full_name),
            PrivacyLevel::HiddenFace => $orphan->display_name,
        };
    }

    public static function showPhoto(Orphan $orphan): bool
    {
        return $orphan->privacy_level !== PrivacyLevel::HiddenFace && $orphan->photo_path !== null;
    }

    public static function initials(string $fullName): string
    {
        $parts = preg_split('/\s+/u', trim($fullName)) ?: [];
        $parts = array_slice(array_values(array_filter($parts)), 0, 2);

        return implode(' ', array_map(fn ($p) => mb_substr($p, 0, 1).'.', $parts));
    }

    /** @return array<string, mixed> */
    public static function forSponsor(Orphan $orphan): array
    {
        return [
            'id' => $orphan->id,
            'code' => $orphan->code,
            'name' => self::name($orphan),
            'age' => $orphan->age(),
            'gender' => $orphan->gender->value,
            'education_stage' => $orphan->education_stage,
            'privacy_level' => $orphan->privacy_level->value,
            'photo_url' => self::showPhoto($orphan) ? URL::temporarySignedRoute('media.orphan-photo', now()->addHours(6), $orphan) : null,
        ];
    }
}
