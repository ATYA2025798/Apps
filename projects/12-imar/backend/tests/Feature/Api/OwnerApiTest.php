<?php

use App\Actions\Appeals\RespondToAppeal;
use App\Actions\Assessments\ReviewAssessment;
use App\Enums\AppealStatus;
use App\Models\Appeal;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->w = imar();
    $this->a = submitAssessment($this->w['engineer'], building($this->w['north']), [], ['owner_name' => 'سعاد محمود (وهمي)']);
    app(ReviewAssessment::class)->approve($this->a, $this->w['reviewer']);
    $this->case = $this->a->unit->case->fresh();
    $this->other = submitAssessment($this->w['engineer'], building($this->w['north']), [], ['owner_name' => 'جار آخر (وهمي)'])->unit->case;
    Sanctum::actingAs($this->case, ['owner']);
});

it('shows my file only: stage path, timeline, damage and cost — no IDs, phones or staff names', function () {
    $r = $this->getJson('/api/v1/owner/case')->assertOk()
        ->assertJsonPath('data.file_number', $this->case->file_number)
        ->assertJsonPath('data.stage', 'verified')
        ->assertJsonPath('data.stages.0.state', 'done')
        ->assertJsonPath('data.stages.1.state', 'current')
        ->assertJsonPath('data.stages.2.state', 'todo')
        ->assertJsonPath('data.unit.owner_name', 'سعاد محمود (وهمي)')
        ->assertJsonPath('data.unit.damage_level', 'partial')
        ->assertJsonPath('data.estimated_cost', 50500)
        ->assertJsonCount(2, 'data.timeline')
        ->assertJsonPath('data.can_appeal', true);

    $json = json_encode($r->json());
    expect($json)->not->toContain($this->a->unit->owner_phone)
        ->not->toContain('1234')->not->toContain($this->w['reviewer']->name)->not->toContain('جار آخر');
});

it('submits one appeal at a time, with photos', function () {
    Storage::fake('local');
    $this->post('/api/v1/owner/appeals', ['text' => 'المساحة المسجلة أقل من مساحة الشقة', 'photos' => [UploadedFile::fake()->image('wall.jpg')]], ['Accept' => 'application/json'])
        ->assertCreated()->assertJsonPath('appeal.status', 'open')->assertJsonPath('case.can_appeal', false);
    $this->postJson('/api/v1/owner/appeals', ['text' => 'اعتراض آخر على التقدير'])->assertStatus(422)->assertJsonValidationErrors('text');
    $this->postJson('/api/v1/owner/appeals', ['text' => 'قصير'])->assertStatus(422);

    $appeal = Appeal::query()->sole();
    expect($appeal->photos)->toHaveCount(1);
    Storage::disk('local')->assertExists($appeal->photos[0]);
    $this->actingAs($this->w['reviewer'])->get('/media/appeals/'.$appeal->id.'/0')->assertOk();
    $this->actingAs($this->w['reviewerSouth'])->get('/media/appeals/'.$appeal->id.'/0')->assertNotFound();

    app(RespondToAppeal::class)->handle($appeal, AppealStatus::Accepted, 'سيزورك مهندس خلال أسبوع', $this->w['reviewer']);
    Sanctum::actingAs($this->case->fresh(), ['owner']);
    $this->getJson('/api/v1/owner/case')->assertJsonPath('data.appeals.0.status', 'accepted')
        ->assertJsonPath('data.appeals.0.response', 'سيزورك مهندس خلال أسبوع')->assertJsonPath('data.can_appeal', true);
});

it('a token without the owner ability is refused', function () {
    Sanctum::actingAs($this->case, []);
    $this->getJson('/api/v1/owner/case')->assertForbidden();
});
