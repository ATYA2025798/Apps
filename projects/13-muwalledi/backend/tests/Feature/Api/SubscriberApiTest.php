<?php

use App\Actions\Ledger\RecordPayment;
use App\Enums\AnnouncementType;
use App\Enums\BillingType;
use App\Enums\PaymentMethod;
use App\Models\Announcement;
use App\Models\Bill;
use App\Models\MeterReading;
use App\Models\Payment;
use App\Models\Schedule;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->collector = collector();
    $this->line = line($this->collector);
    $this->otherLine = line();
    $this->sub = subscriber($this->line);
    $this->other = subscriber($this->otherLine);
    tariff(BillingType::Metered, 2500);
    reading($this->sub, 1030, daysAgo(3));
    reading($this->other, 1010, daysAgo(3));
    MeterReading::query()->where('subscriber_id', $this->sub->id)->update(['photo_path' => 'meter-photos/x.jpg']);
    issue(period(7));
    app(RecordPayment::class)->handle($this->sub, 5000, PaymentMethod::Cash, $this->collector);
    $this->user = subscriberUser($this->sub);
    Sanctum::actingAs($this->user);
});

it('shows my balance and last bill', function () {
    $this->getJson('/api/v1/me/account')->assertOk()
        ->assertJsonPath('data.account_no', $this->sub->account_no)
        ->assertJsonPath('data.balance_minor', 30 * 2500 - 5000)
        ->assertJsonPath('data.last_bill.consumption_kwh', 30)
        ->assertJsonPath('data.last_bill.status', 'partial')
        ->assertJsonPath('data.last_payment.amount_minor', 5000);
});

it('lists only my bills and readings (with photo links)', function () {
    $bills = $this->getJson('/api/v1/me/bills')->assertOk()->json('data');
    expect($bills)->toHaveCount(1)->and($bills[0]['period']['type'])->toBe('weekly');

    $readings = $this->getJson('/api/v1/me/readings')->assertOk()->json('data');
    expect($readings)->toHaveCount(1)->and($readings[0]['photo_url'])->toContain('meter-photos/x.jpg');
});

it('shows the schedule of my source and the announcements targeted at my line or all lines', function () {
    Schedule::query()->create(['power_source_id' => $this->line->power_source_id, 'days' => [0, 1, 2], 'starts_at' => '16:00', 'ends_at' => '23:00']);
    $mine = Announcement::query()->create(['title' => 'صيانة', 'body' => 'توقف', 'type' => AnnouncementType::PlannedOutage, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHours(3)]);
    $mine->lines()->sync([$this->line->id]);
    $all = Announcement::query()->create(['title' => 'للجميع', 'body' => 'x', 'type' => AnnouncementType::Info, 'starts_at' => now()->subDay()]);
    $theirs = Announcement::query()->create(['title' => 'خط آخر', 'body' => 'x', 'type' => AnnouncementType::Fault, 'starts_at' => now()]);
    $theirs->lines()->sync([$this->otherLine->id]);
    Announcement::query()->create(['title' => 'منتهي', 'body' => 'x', 'type' => AnnouncementType::Info, 'starts_at' => now()->subDays(5), 'ends_at' => now()->subDays(4)]);

    $res = $this->getJson('/api/v1/me/schedule')->assertOk();
    expect($res->json('data.schedules.0.starts_at'))->toBe('16:00')
        ->and(collect($res->json('data.announcements'))->pluck('title')->sort()->values()->all())->toBe(['صيانة', 'للجميع']);
});

it('serves my bill and receipt PDFs but not someone else\'s', function () {
    $myBill = Bill::query()->where('subscriber_id', $this->sub->id)->first();
    $otherBill = Bill::query()->where('subscriber_id', $this->other->id)->first();

    $this->get("/api/v1/bills/{$myBill->id}/receipt.pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->get('/api/v1/payments/'.Payment::first()->id.'/receipt.pdf')->assertOk();
    $this->getJson("/api/v1/bills/{$otherBill->id}/receipt.pdf")->assertForbidden();
    $this->getJson("/api/v1/subscribers/{$this->other->id}/statement.pdf")->assertForbidden();
});

it('lets the line collector download receipts for his subscribers only', function () {
    Sanctum::actingAs($this->collector);
    $this->get('/api/v1/payments/'.Payment::first()->id.'/receipt.pdf')->assertOk();
    $this->getJson('/api/v1/bills/'.Bill::query()->where('subscriber_id', $this->other->id)->value('id').'/receipt.pdf')->assertForbidden();
});

it('keeps collectors out of subscriber endpoints and 404s a subscriber user without an account', function () {
    Sanctum::actingAs($this->collector);
    $this->getJson('/api/v1/me/account')->assertForbidden();

    Sanctum::actingAs(subscriberUser());
    $this->getJson('/api/v1/me/account')->assertNotFound();
});
