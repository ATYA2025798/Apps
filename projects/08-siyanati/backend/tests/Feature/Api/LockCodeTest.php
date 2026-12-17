<?php

use App\Actions\Billing\IssueInvoice;
use App\Actions\Tickets\ChangeStatus;
use App\Actions\Tickets\RevealLockCode;
use App\Enums\PaymentMethod;
use App\Enums\TicketStatus as S;
use Illuminate\Auth\Access\AuthorizationException;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

/** Acceptance: "رمز القفل مخزن مشفراً ولا يظهر في API لغير الفني المسند". */
beforeEach(function () {
    $this->s = shop();
    $this->t = intake(['technician_id' => $this->s['tech']->id, 'lock_type' => 'pin', 'lock_code' => '908172']);
});

it('never puts the lock code in any ticket payload — list, detail, status change, tracking', function () {
    Sanctum::actingAs($this->s['tech']);
    $bodies = [
        $this->getJson('/api/v1/tech/tickets')->getContent(),
        $this->getJson("/api/v1/tickets/{$this->t->id}")->getContent(),
        $this->postJson("/api/v1/tickets/{$this->t->id}/status", ['status' => 'diagnosing'])->getContent(),
        $this->getJson('/api/v1/s/'.$this->t->tracking_token)->getContent(),
        $this->get('/s/'.$this->t->tracking_token)->getContent(),
    ];
    foreach ($bodies as $body) {
        expect($body)->not->toContain('908172')->not->toContain('"lock_code"');
    }
    $this->getJson("/api/v1/tickets/{$this->t->id}")->assertJsonPath('data.has_lock_code', true)->assertJsonPath('data.lock_type.value', 'pin');
});

it('reveals the code to the assigned technician only and logs it', function () {
    Sanctum::actingAs($this->s['tech']);
    $this->postJson("/api/v1/tickets/{$this->t->id}/reveal-lock")->assertOk()
        ->assertJsonPath('lock_code', '908172')->assertHeader('Cache-Control', 'no-store, private');

    $log = Activity::query()->where('log_name', 'lock_code')->latest('id')->first();
    expect($log->event)->toBe('revealed')->and($log->causer_id)->toBe($this->s['tech']->id)
        ->and($log->subject_id)->toBe($this->t->id)
        ->and(json_encode($log->properties))->not->toContain('908172');
});

it('refuses another technician', function () {
    Sanctum::actingAs($this->s['tech2']);
    $this->postJson("/api/v1/tickets/{$this->t->id}/reveal-lock")->assertForbidden()->assertJsonMissing(['lock_code' => '908172']);
});

it('refuses (and logs) a front desk attempt through the action', function () {
    expect(fn () => app(RevealLockCode::class)->handle($this->t, $this->s['owner']))
        ->toThrow(AuthorizationException::class);
    expect(Activity::query()->where('log_name', 'lock_code')->where('event', 'reveal_denied')->count())->toBe(1);
});

it('has nothing to reveal after delivery', function () {
    $t = advance($this->t, S::Ready, $this->s['reception']);
    app(IssueInvoice::class)->handle($t, 5000, 0, 5000, PaymentMethod::Cash);
    app(ChangeStatus::class)->handle($t->refresh(), S::Delivered, $this->s['reception']);
    Sanctum::actingAs($this->s['tech']);
    $this->postJson("/api/v1/tickets/{$t->id}/reveal-lock")->assertStatus(422);
});

it('rate-limits reveals', function () {
    Sanctum::actingAs($this->s['tech']);
    for ($i = 0; $i < 6; $i++) {
        $this->postJson("/api/v1/tickets/{$this->t->id}/reveal-lock")->assertOk();
    }
    $this->postJson("/api/v1/tickets/{$this->t->id}/reveal-lock")->assertStatus(429);
});
