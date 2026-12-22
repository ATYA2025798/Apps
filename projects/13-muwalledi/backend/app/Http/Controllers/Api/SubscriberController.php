<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BillResource;
use App\Http\Resources\ReadingResource;
use App\Models\Announcement;
use App\Models\Bill;
use App\Models\Schedule;
use App\Models\Setting;
use App\Models\Subscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;

/** The subscriber app: only the signed-in subscriber's own account. */
class SubscriberController extends Controller
{
    /** GET me/account — balance + last bill. */
    public function account(Request $request): JsonResponse
    {
        $s = $this->mine($request);
        $last = $s->bills()->with('period')->join('billing_periods', 'billing_periods.id', '=', 'bills.billing_period_id')
            ->orderByDesc('billing_periods.ends_on')->select('bills.*')->first();
        $lastPayment = $s->payments()->valid()->latest('paid_at')->first();

        return response()->json(['data' => [
            'id' => $s->id,
            'account_no' => $s->account_no,
            'name' => $s->name,
            'address' => $s->address,
            'line' => $s->line?->name,
            'power_source' => $s->line?->powerSource?->name,
            'category' => $s->category->value,
            'billing_type' => $s->billing_type->value,
            'contracted_amperes' => $s->contracted_amperes,
            'status' => $s->status->value,
            'status_label' => $s->status->label(),
            'balance_minor' => $s->balance(),
            'currency' => Setting::currency()->value,
            'last_bill' => $last ? new BillResource($last) : null,
            'last_payment' => $lastPayment ? ['amount_minor' => $lastPayment->amount_minor, 'paid_at' => $lastPayment->paid_at->toIso8601String(), 'receipt_no' => $lastPayment->receipt_no] : null,
            'business_name' => Setting::get('business_name'),
        ]]);
    }

    /** GET me/bills?updated_since= */
    public function bills(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate(['updated_since' => ['nullable', 'date']]);
        $s = $this->mine($request);
        $q = Bill::query()->where('subscriber_id', $s->id)->with('period')
            ->when(isset($data['updated_since']), fn ($w) => $w->where('bills.updated_at', '>=', Carbon::parse($data['updated_since'])))
            ->join('billing_periods', 'billing_periods.id', '=', 'bills.billing_period_id')
            ->orderByDesc('billing_periods.ends_on')->select('bills.*');

        return BillResource::collection($q->paginate(50));
    }

    /** GET me/readings — with photo links (transparency on the meter value). */
    public function readings(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate(['updated_since' => ['nullable', 'date']]);
        $s = $this->mine($request);

        return ReadingResource::collection($s->readings()
            ->when(isset($data['updated_since']), fn ($w) => $w->where('updated_at', '>=', Carbon::parse($data['updated_since'])))
            ->orderByDesc('read_at')->orderByDesc('id')->paginate(50));
    }

    /** GET me/schedule — operating hours of my source + active/upcoming announcements for my line. */
    public function schedule(Request $request): JsonResponse
    {
        $s = $this->mine($request);
        $sourceId = $s->line?->power_source_id;

        $schedules = Schedule::query()->where('power_source_id', $sourceId)->where('is_active', true)->orderBy('starts_at')->get()
            ->map(fn (Schedule $sc) => ['days' => array_map('intval', $sc->days), 'starts_at' => substr((string) $sc->starts_at, 0, 5), 'ends_at' => substr((string) $sc->ends_at, 0, 5)]);
        $announcements = Announcement::query()->active()->forLine($s->line_id)->orderBy('starts_at')->limit(20)->get()
            ->map(fn (Announcement $a) => ['id' => $a->id, 'title' => $a->title, 'body' => $a->body, 'type' => $a->type->value,
                'type_label' => $a->type->label(), 'starts_at' => $a->starts_at->toIso8601String(), 'ends_at' => $a->ends_at?->toIso8601String()]);

        return response()->json(['data' => [
            'power_source' => $s->line?->powerSource?->name,
            'source_type' => $s->line?->powerSource?->type->value,
            'schedules' => $schedules,
            'announcements' => $announcements,
        ]]);
    }

    private function mine(Request $request): Subscriber
    {
        $s = Subscriber::query()->where('user_id', $request->user()->id)->with('line.powerSource')->first();
        abort_unless($s !== null, 404);

        return $s;
    }
}
