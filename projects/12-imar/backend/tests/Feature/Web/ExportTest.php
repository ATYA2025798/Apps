<?php

use App\Actions\Assessments\ReviewAssessment;

beforeEach(function () {
    $this->w = imar();
    $this->a = submitAssessment($this->w['engineer'], building($this->w['north']), [], [
        'owner_national_id' => '009876543', 'owner_phone' => '0599123456', 'owner_name' => 'خليل التجريبي',
    ]);
    submitAssessment($this->w['engineerSouth'], building($this->w['south']));
});

it('exports cases as CSV without ID numbers or phones', function () {
    $r = $this->actingAs($this->w['admin'])->get('/exports/cases.csv')->assertOk();
    $csv = $r->streamedContent();

    expect($csv)->toStartWith("\xEF\xBB\xBF")
        ->toContain('file_number,governorate,area')
        ->toContain('خليل التجريبي')
        ->toContain($this->a->unit->case->file_number)
        ->not->toContain('9876543')->not->toContain('0599123456')->not->toContain('owner_phone')->not->toContain('national');
    expect(substr_count(trim($csv), "\n"))->toBe(2); // header + 2 cases
});

it('scopes the export to what the user may see and honours filters', function () {
    $csv = $this->actingAs($this->w['reviewer'])->get('/exports/cases.csv')->streamedContent();
    expect(substr_count(trim($csv), "\n"))->toBe(1);
    $csv = $this->actingAs($this->w['admin'])->get('/exports/cases.csv?area_id='.$this->w['south']->id)->streamedContent();
    expect($csv)->not->toContain('خليل التجريبي');
    $this->actingAs($this->w['engineer'])->get('/exports/cases.csv')->assertForbidden();
});

it('renders the Arabic unit file as a PDF for those who may see the case', function () {
    app(ReviewAssessment::class)->approve($this->a, $this->w['reviewer']);
    $case = $this->a->unit->case;
    $r = $this->actingAs($this->w['reviewer'])->get('/cases/'.$case->id.'/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(substr($r->getContent(), 0, 4))->toBe('%PDF');
    $this->actingAs($this->w['reviewerSouth'])->get('/cases/'.$case->id.'/pdf')->assertNotFound();
    $this->app['auth']->forgetGuards();
    $this->get('/cases/'.$case->id.'/pdf')->assertRedirect('/admin/login'); // guest
});
