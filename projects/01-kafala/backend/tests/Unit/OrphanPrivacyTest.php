<?php

use App\Enums\PrivacyLevel;
use App\Models\Orphan;
use App\Support\OrphanPrivacy;

function orphanWith(PrivacyLevel $level): Orphan
{
    return Orphan::factory()->make([
        'full_name' => 'سارة ياسين مصطفى حمدان',
        'display_name' => 'سارة',
        'privacy_level' => $level,
        'photo_path' => 'orphan-photos/x.jpg',
        'birth_date' => now()->subYears(9),
    ]);
}

it('shows the full name and photo for privacy "full"', function () {
    $o = orphanWith(PrivacyLevel::Full);
    expect(OrphanPrivacy::name($o))->toBe('سارة ياسين مصطفى حمدان')->and(OrphanPrivacy::showPhoto($o))->toBeTrue();
});

it('shows only initials for privacy "initials"', function () {
    $o = orphanWith(PrivacyLevel::Initials);
    expect(OrphanPrivacy::name($o))->toBe('س. ي.')->and(OrphanPrivacy::name($o))->not->toContain('حمدان');
});

it('hides the photo and uses the short name for privacy "hidden_face"', function () {
    $o = orphanWith(PrivacyLevel::HiddenFace);
    expect(OrphanPrivacy::name($o))->toBe('سارة')->and(OrphanPrivacy::showPhoto($o))->toBeFalse();
});
