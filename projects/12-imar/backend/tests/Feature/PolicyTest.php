<?php

use App\Actions\Assessments\ReviewAssessment;
use App\Actions\Cases\AdvanceCase;
use App\Actions\Cases\AllocateFunds;
use App\Enums\CaseStage;
use App\Enums\Role;
use App\Models\Area;
use App\Models\Assessment;
use App\Models\BoqItem;
use App\Models\Building;
use App\Models\CaseFile;
use App\Models\DuplicateFlag;
use App\Models\HousingUnit;
use App\Models\Partner;
use App\Models\User;
use App\Support\OwnerId;

beforeEach(function () {
    $this->w = imar();
    $this->n = submitAssessment($this->w['engineer'], building($this->w['north']));
    $this->s = submitAssessment($this->w['engineerSouth'], building($this->w['south']));
    // the south case is approved and funded by the partner
    app(ReviewAssessment::class)->approve($this->s, $this->w['reviewerSouth']);
    $c = app(AdvanceCase::class)->handle($this->s->unit->case->fresh(), CaseStage::Approved, $this->w['reviewerSouth']);
    app(AllocateFunds::class)->handle($c, $this->w['partner'], 10000, $this->w['admin']);
    $this->funded = $c->fresh();
});

it('scopes every record type by role', function () {
    $count = fn (string $model, User $u) => $model::query()->visibleTo($u)->count();

    // admin: everything
    foreach ([Area::class => 2, Building::class => 2, HousingUnit::class => 2, Assessment::class => 2, CaseFile::class => 2] as $m => $n) {
        expect($count($m, $this->w['admin']))->toBe($n);
    }
    // engineer & reviewer: their areas only
    foreach (['engineer', 'reviewer'] as $who) {
        expect($count(Area::class, $this->w[$who]))->toBe(1)
            ->and($count(Building::class, $this->w[$who]))->toBe(1)
            ->and($count(HousingUnit::class, $this->w[$who]))->toBe(1)
            ->and($count(Assessment::class, $this->w[$who]))->toBe(1)
            ->and($count(CaseFile::class, $this->w[$who]))->toBe(1)
            ->and(CaseFile::query()->visibleTo($this->w[$who])->value('id'))->toBe($this->n->unit->case->id);
    }
    // partner: only the cases assigned to it (and what hangs off them)
    expect($count(CaseFile::class, $this->w['partnerUser']))->toBe(1)
        ->and(CaseFile::query()->visibleTo($this->w['partnerUser'])->value('id'))->toBe($this->funded->id)
        ->and($count(HousingUnit::class, $this->w['partnerUser']))->toBe(1)
        ->and($count(Building::class, $this->w['partnerUser']))->toBe(1)
        ->and($count(Partner::class, $this->w['partnerUser']))->toBe(1)
        ->and($count(CaseFile::class, $this->w['otherPartnerUser']))->toBe(0)
        ->and($count(DuplicateFlag::class, $this->w['partnerUser']))->toBe(0);
});

it('lets dashboard roles in and keeps engineers in the app', function () {
    $panel = filament()->getPanel('admin');
    expect($this->w['admin']->canAccessPanel($panel))->toBeTrue()
        ->and($this->w['reviewer']->canAccessPanel($panel))->toBeTrue()
        ->and($this->w['partnerUser']->canAccessPanel($panel))->toBeTrue()
        ->and($this->w['engineer']->canAccessPanel($panel))->toBeFalse()
        ->and(userWithRole(Role::Partner)->canAccessPanel($panel))->toBeFalse(); // partner role without a partner
    $this->actingAs($this->w['engineer'])->get('/admin')->assertForbidden();
});

it('hides owner ID numbers and phones from partners', function () {
    $unit = $this->funded->unit;
    expect($this->w['partnerUser']->can('viewPersonalData', $unit))->toBeFalse()
        ->and($this->w['reviewerSouth']->can('viewPersonalData', $unit))->toBeTrue()
        ->and($this->w['reviewer']->can('viewPersonalData', $unit))->toBeFalse();

    $this->actingAs($this->w['partnerUser'])->get('/admin/housing-units/'.$unit->id)->assertOk()
        ->assertSee($unit->owner_name)->assertDontSee($unit->owner_phone)->assertDontSee(OwnerId::mask($unit->owner_national_id));
});

it('applies the reference-data and review policies', function () {
    $r = $this->w['reviewer'];
    $p = $this->w['partnerUser'];
    expect($r->can('review', $this->n))->toBeTrue()
        ->and($r->can('review', $this->s))->toBeFalse()
        ->and($p->can('review', $this->n))->toBeFalse()
        ->and($r->can('create', BoqItem::class))->toBeFalse()
        ->and($this->w['admin']->can('create', BoqItem::class))->toBeTrue()
        ->and($r->can('viewAny', User::class))->toBeFalse()
        ->and($p->can('viewAny', DuplicateFlag::class))->toBeFalse()
        ->and($p->can('viewAny', Area::class))->toBeFalse()
        ->and($this->w['admin']->can('delete', $this->w['north']))->toBeFalse() // has buildings
        ->and($this->w['admin']->can('delete', $this->w['partner']))->toBeFalse(); // has allocations
});

it('serves dashboard pages by role', function () {
    $partner = $this->w['partnerUser'];
    $this->actingAs($partner)->get('/admin/cases')->assertOk()->assertSee($this->funded->file_number)->assertDontSee($this->n->unit->case->file_number);
    $this->actingAs($partner)->get('/admin/cases/'.$this->n->unit->case->id)->assertNotFound();
    $this->actingAs($partner)->get('/admin/duplicate-flags')->assertForbidden();
    $this->actingAs($partner)->get('/admin/users')->assertForbidden();
    $this->actingAs($partner)->get('/admin/areas')->assertForbidden();
    $this->actingAs($partner)->get('/admin/cases-board')->assertOk();
    $this->actingAs($partner)->get('/admin/reports')->assertOk();

    $reviewer = $this->w['reviewer'];
    $this->actingAs($reviewer)->get('/admin/assessments/'.$this->s->id)->assertNotFound();
    $this->actingAs($reviewer)->get('/admin/assessments/'.$this->n->id)->assertOk();
    $this->actingAs($reviewer)->get('/admin/users')->assertForbidden();
    $this->actingAs($reviewer)->get('/admin/duplicate-flags')->assertOk();
});
