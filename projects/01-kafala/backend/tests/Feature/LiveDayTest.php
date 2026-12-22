<?php

/*
 * Flaws found by living a full month as the field agent, the sponsor and the accountant.
 */

use App\Actions\Deliveries\AttachVideo;
use App\Actions\Deliveries\OpenDeliverySession;
use App\Actions\Deliveries\RecordDelivery;
use App\Actions\Deliveries\ReviewDelivery;
use App\Actions\Payments\RecordPayment;
use App\Enums\DeliveryStatus;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Deliveries\Pages\ViewDelivery;
use App\Filament\Resources\Payments\Pages\CreatePayment;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Sponsorships\Pages\ListSponsorships;
use App\Models\Delivery;
use App\Models\Payment;
use App\Models\Video;
use App\Queries\DashboardStats;
use App\Support\Period;
use Filament\Actions\DeleteAction;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

function payFor(array $s, string $month, array $extra = []): Payment
{
    return app(RecordPayment::class)->handle($extra + ['sponsorship_id' => $s['sponsorship']->id, 'amount_minor' => 5000,
        'currency' => 'USD', 'period_month' => $month, 'paid_at' => now()->toDateString(), 'method' => 'cash']);
}

function monthsAgo(int $n): string
{
    return Period::startOfMonth(Period::currentMonth())->subMonths($n)->format('Y-m');
}

function uploadedVideo(array $s): string
{
    $id = (string) Str::uuid();
    Video::create(['upload_id' => $id, 'uploaded_by' => $s['agent']->id, 'upload_length' => 10, 'upload_offset' => 10,
        'path' => "videos/$id.mp4", 'mime' => 'video/mp4', 'processing_status' => 'ready']);
    Storage::disk('local')->put("videos/$id.mp4", '0123456789');

    return $id;
}

it('keeps money that was never delivered on the agent list however old its month is', function () {
    $s = kafalaScenario();
    $old = payFor($s, monthsAgo(3));
    payFor($s, monthsAgo(-1)); // paid in advance: not due yet

    Sanctum::actingAs($s['agent']);
    $ids = collect($this->getJson('/api/v1/sync/changes')->assertOk()->json('due_payments'))->pluck('payment_id');

    expect($ids->all())->toBe([$old->id, $s['payment']->id]);
});

it('lets the admin correct a wrong payment by deleting it and recording it again', function () {
    $s = kafalaScenario();
    $first = $s['payment']->receipt_number;
    $s['payment']->update(['receipt_path' => 'receipts/old.pdf']);
    $s['payment']->delete();

    $payment = payFor($s, $s['month'], ['amount_minor' => 6000]);
    $second = $payment->receipt_number;
    expect($payment->amount_minor)->toBe(6000)->and($payment->trashed())->toBeFalse()
        ->and($second)->not->toBe($first)
        ->and($payment->receipt_path)->toBeNull()
        ->and(Payment::query()->where('period_month', $s['month'])->count())->toBe(1);

    // a second correction gets yet another number
    $payment->delete();
    expect(payFor($s, $s['month'])->receipt_number)->not->toBeIn([$first, $second]);
});

it('refuses to delete a payment the family already received', function () {
    $s = kafalaScenario();
    $this->actingAs(admin());
    Livewire::test(ListPayments::class)->assertTableActionEnabled(DeleteAction::class, $s['payment']);

    recordDelivery($s);
    expect(admin()->can('delete', $s['payment']->fresh()))->toBeFalse();
    Livewire::test(ListPayments::class)->assertTableActionDisabled(DeleteAction::class, $s['payment']);
});

it('asks before accepting a payment far from the agreed amount', function () {
    $s = kafalaScenario(); // 50 USD a month
    $this->actingAs(officer());
    $form = ['sponsorship_id' => $s['sponsorship']->id, 'period_month' => monthsAgo(1), 'amount' => 5000,
        'currency' => 'USD', 'paid_at' => now()->toDateString(), 'method' => 'cash'];

    $page = Livewire::test(CreatePayment::class)->fillForm($form)->call('create')->assertHasFormErrors(['amount_confirmed']);
    expect(Payment::query()->count())->toBe(1);

    $page->fillForm(['amount_confirmed' => true])->call('create')->assertHasNoFormErrors();
    expect(Payment::query()->count())->toBe(2);
});

it('does not ask when the agreed amount is paid in another currency', function () {
    $s = kafalaScenario();
    $this->actingAs(officer());
    Livewire::test(CreatePayment::class)->fillForm(['sponsorship_id' => $s['sponsorship']->id, 'period_month' => monthsAgo(1), 'amount' => 185,
        'currency' => 'ILS', 'paid_at' => now()->toDateString(), 'method' => 'cash'])->call('create')->assertHasNoFormErrors();
});

it('does not count the WhatsApp preview or a staff member as the sponsor watching', function () {
    $s = kafalaScenario();
    $link = app(ReviewDelivery::class)->approve(recordDelivery($s), officer())->shareLink;
    $open = fn (string $agent) => $this->withHeader('User-Agent', $agent)->get('/v/'.$link->token)->assertOk();

    $open('WhatsApp/2.23.20.0');
    $open('facebookexternalhit/1.1');
    $this->actingAs(officer());
    $open('Mozilla/5.0');
    expect($link->fresh()->first_viewed_at)->toBeNull()->and($link->fresh()->views_count)->toBe(0);

    auth()->logout();
    $open('Mozilla/5.0 (Linux; Android 14)');
    expect($link->fresh()->first_viewed_at)->not->toBeNull();
});

it('remembers when the WhatsApp message was sent and renews an expired link', function () {
    $s = kafalaScenario();
    $d = app(ReviewDelivery::class)->approve(recordDelivery($s), officer());
    $old = $d->shareLink;
    $url = route('admin.deliveries.whatsapp', $d);

    $this->actingAs(officer());
    $target = $this->get($url)->assertRedirect()->headers->get('Location');
    expect($target)->toStartWith('https://wa.me/')->and(rawurldecode($target))->toContain($old->token)
        ->and($old->fresh()->sent_at)->not->toBeNull();

    $old->update(['expires_at' => now()->subDay()]);
    $target = rawurldecode($this->get($url)->headers->get('Location'));
    $new = $d->fresh()->shareLink;
    expect($new->id)->not->toBe($old->id)->and($new->isExpired())->toBeFalse()
        ->and($target)->toContain($new->token)->not->toContain($old->token);

    $this->actingAs($s['agent'])->get($url)->assertForbidden();
});

it('accepts a delivery made before the orphan moved to another agent', function () {
    $s = kafalaScenario();
    $handedOver = now()->toIso8601String();
    $this->travel(2)->hours();
    $s['orphan']->update(['agent_id' => agent()->id]);

    $session = app(OpenDeliverySession::class)->handle($s['agent'], ['client_uuid' => (string) Str::uuid(), 'date' => now()->toDateString(), 'region' => 'غزة']);
    $record = fn (string $at) => app(RecordDelivery::class)->handle($s['agent'], ['client_uuid' => (string) Str::uuid(), 'session_uuid' => $session->client_uuid,
        'payment_id' => $s['payment']->id, 'delivered_at' => $at, 'signature_png' => signaturePng()]);

    // after the move the family belongs to the new agent
    expect(fn () => $record(now()->addMinute()->toIso8601String()))->toThrow(BusinessRuleException::class);
    expect($record($handedOver)->status)->toBe(DeliveryStatus::PendingUpload);
});

it('gives a way out when the video never arrives, and still takes it if it shows up late', function () {
    $s = kafalaScenario();
    $d = recordDelivery($s, withVideo: false);
    $this->actingAs(officer());

    Livewire::test(ViewDelivery::class, ['record' => $d->getKey()])->assertActionHidden('approve')
        ->callAction('reject', data: ['reason' => 'ضاع هاتف الوسيط'])->assertHasNoActionErrors();
    expect($d->fresh()->status)->toBe(DeliveryStatus::Rejected);

    app(AttachVideo::class)->handle($s['agent'], $d->fresh(), uploadedVideo($s));
    expect($d->fresh()->status)->toBe(DeliveryStatus::Uploaded)->and($d->fresh()->rejection_reason)->toBeNull();
});

it('keeps a rejected video rejected, and a late one out once the delivery was redone', function () {
    $s = kafalaScenario();
    $watched = recordDelivery($s);
    app(ReviewDelivery::class)->reject($watched, officer(), 'غير واضح');
    expect(fn () => app(AttachVideo::class)->handle($s['agent'], $watched->fresh(), uploadedVideo($s)))->toThrow(BusinessRuleException::class);

    $lost = recordDelivery($s, withVideo: false);
    app(ReviewDelivery::class)->reject($lost, officer(), 'لم يصل الفيديو');
    recordDelivery($s);
    expect(fn () => app(AttachVideo::class)->handle($s['agent'], $lost->fresh(), uploadedVideo($s)))->toThrow(BusinessRuleException::class);
    expect(Delivery::query()->whereIn('status', Delivery::BLOCKING_STATUSES)->count())->toBe(1);
});

it('shows which active sponsorships were not paid this month', function () {
    $s = kafalaScenario();
    $this->actingAs(officer());
    expect(app(DashboardStats::class)->get()['unpaid'])->toBe(0);

    $s['payment']->delete();
    expect(app(DashboardStats::class)->get()['unpaid'])->toBe(1);
    Livewire::test(ListSponsorships::class)->filterTable('unpaid', true)->assertCanSeeTableRecords([$s['sponsorship']]);

    // a quarterly payment last month still covers this one
    $s['sponsorship']->update(['frequency' => 'quarterly']);
    payFor($s, monthsAgo(1), ['amount_minor' => 15000]);
    expect(app(DashboardStats::class)->get()['unpaid'])->toBe(0);
    Livewire::test(ListSponsorships::class)->filterTable('unpaid', true)->assertCanNotSeeTableRecords([$s['sponsorship']]);
});
