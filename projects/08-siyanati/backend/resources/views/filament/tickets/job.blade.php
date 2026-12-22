@php
    use App\Enums\DeviceType;
    use App\Enums\TicketPriority;
    use App\Enums\TicketStatus;
    use App\Support\Clock;
    use App\Support\Money;
    $t = $getState();
    $step = $t->status->step();
    $back = $t->status->color() === 'danger';
    $quote = $t->latestQuote;
    $invoice = $t->invoice;
@endphp
<div class="sy-ticket">
    <div class="sy-stack">
        <section class="ui-card">
            <ol class="sy-steps" aria-label="{{ __('admin.fields.status') }}">
                @foreach (__('admin.steps') as $i => $name)
                    <li @if ($i < $step) data-past @elseif ($i === $step) aria-current="step" @if ($t->status === TicketStatus::Ready) data-lit @elseif ($back) data-back @endif @endif>{{ $i === $step ? $t->status->forStaff() : $name }}</li>
                @endforeach
            </ol>
            <div class="ui-card-body">
                <h2 class="ui-sub">{{ __('admin.fields.problem') }}</h2>
                <p class="sy-problem">{{ $t->problem }}</p>
                <dl class="sy-meta">
                    <div><dt>{{ __('admin.fields.technician') }}</dt><dd>{{ $t->technician?->name ?? __('admin.kanban.nobody') }}</dd></div>
                    @if ($t->due_at)<div><dt>{{ __('admin.fields.due_at') }}</dt><dd @if ($t->isOverdue()) class="sy-late" @endif><bdi dir="ltr">{{ Clock::show($t->due_at) }}</bdi></dd></div>@endif
                    <div><dt>{{ __('admin.fields.priority') }}</dt><dd @if ($t->priority === TicketPriority::Urgent) class="sy-late" @endif>{{ $t->priority->label() }}</dd></div>
                    <div><dt>{{ $t->status->isOpen() ? __('admin.fields.age') : __('admin.fields.delivered_at') }}</dt><dd>{{ $t->status->isOpen() ? $t->created_at->diffForHumans(syntax: true) : Clock::show($t->delivered_at, 'Y-m-d') }}</dd></div>
                    @if ($t->warrantyClaim?->ticket)<div><dt>{{ __('admin.fields.under_warranty') }}</dt><dd><bdi dir="ltr">{{ $t->warrantyClaim->ticket->number }}</bdi></dd></div>@endif
                </dl>
            </div>
        </section>

        <section class="ui-card">
            <header class="ui-card-head"><h2>{{ __('admin.fields.intake_check') }}</h2><p>{{ $t->receiver?->name }}</p></header>
            <div class="ui-card-body">
                @include('filament.tickets.inspection', ['check' => $t->intake_check ?? [], 'drawn' => in_array($t->device->type, [DeviceType::Phone, DeviceType::Tablet], true)])
                <dl class="sy-meta">
                    <div><dt>{{ __('admin.fields.accessories') }}</dt><dd>{{ $t->accessories ? implode('، ', $t->accessories) : __('siyanati.receipt.none') }}</dd></div>
                    <div><dt>{{ __('admin.fields.lock_type') }}</dt><dd>{{ $t->lock_type->label() }}</dd></div>
                    @if ($t->intake_notes)<div><dt>{{ __('admin.fields.intake_notes') }}</dt><dd>{{ $t->intake_notes }}</dd></div>@endif
                    @if ($t->signature_path)<div><dt>{{ __('admin.fields.signature') }}</dt><dd><img class="sy-signature" src="{{ route('signature.show', $t) }}" alt="{{ __('admin.fields.signature') }}"></dd></div>@endif
                </dl>
            </div>
        </section>

        @if ($t->photos->isNotEmpty())
            <section class="ui-card">
                <header class="ui-card-head"><h2>{{ __('admin.fields.photos') }}</h2></header>
                <div class="ui-card-body sy-photos">
                    @foreach ($t->photos as $p)
                        <a href="{{ $p->url() }}" target="_blank" rel="noopener"><img src="{{ $p->url() }}" alt="{{ $p->stage->label() }}" loading="lazy"><span>{{ $p->caption ? $p->stage->label().'، '.$p->caption : $p->stage->label() }}</span></a>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($t->parts->isNotEmpty())
            <section class="ui-card">
                <header class="ui-card-head"><h2>{{ __('admin.fields.parts_used') }}</h2></header>
                <div class="sy-scroll">
                    <table class="sy-table">
                        <thead><tr><th>{{ __('admin.fields.part') }}</th><th>{{ __('admin.fields.quantity') }}</th><th>{{ __('admin.fields.unit_price') }}</th><th>{{ __('admin.fields.total') }}</th></tr></thead>
                        <tbody>
                        @foreach ($t->parts as $p)
                            <tr><td>{{ $p->part?->name }}</td><td>{{ $p->quantity }}</td><td class="ui-n">{{ Money::format($p->unit_price) }}</td><td class="ui-n">{{ Money::format($p->lineTotal()) }}</td></tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>

    <div class="sy-stack">
        <section class="ui-card">
            <div class="ui-card-body">
                <p class="sy-who">{{ $t->customer->name }}</p>
                <a class="ui-link" href="tel:{{ $t->customer->phone }}"><bdi dir="ltr">{{ $t->customer->phone }}</bdi></a>
                <dl class="ui-lines sy-gap">
                    <div><dt>{{ __('admin.fields.device') }}</dt><dd>{{ implode('، ', array_filter([$t->device->type->label(), $t->device->color])) }}</dd></div>
                    @if ($t->device->imei || $t->device->serial)<div><dt>{{ $t->device->imei ? __('admin.fields.imei') : __('admin.fields.serial') }}</dt><dd class="sy-copy" dir="ltr">{{ $t->device->imei ?? $t->device->serial }}</dd></div>@endif
                    <div><dt>{{ __('admin.fields.tracking_link') }}</dt><dd><a class="ui-link" href="{{ $t->trackingUrl() }}" target="_blank" rel="noopener">{{ __('admin.actions.open_tracking') }}</a></dd></div>
                </dl>
            </div>
        </section>

        <section class="ui-card">
            <div class="ui-card-body">
                @if ($invoice)
                    <h2 class="ui-sub">{{ $invoice->isPaid() ? __('admin.fields.paid') : __('admin.fields.remaining') }}</h2>
                    <p class="ui-figure ui-n" @if (! $invoice->isPaid()) data-due @endif>{{ Money::format($invoice->isPaid() ? $invoice->total : $invoice->remaining) }}</p>
                @elseif ($quote)
                    <h2 class="ui-sub">{{ __('admin.fields.quote') }}، {{ $quote->status->label() }}</h2>
                    <p class="ui-figure ui-n">{{ Money::format($quote->total) }}</p>
                @elseif ($t->estimate !== null)
                    <h2 class="ui-sub">{{ __('siyanati.receipt.estimate') }}</h2>
                    <p class="ui-figure ui-n">{{ Money::format($t->estimate) }}</p>
                @else
                    <h2 class="ui-sub">{{ __('admin.fields.quote') }}</h2>
                    <p>{{ __('admin.fields.not_yet') }}</p>
                @endif
                <dl class="ui-lines sy-gap">
                    @if ($invoice && $quote)<div><dt>{{ __('admin.fields.quote') }}</dt><dd class="ui-n">{{ Money::format($quote->total) }}</dd></div>@endif
                    @if ($quote && $t->estimate !== null)<div><dt>{{ __('siyanati.receipt.estimate') }}</dt><dd class="ui-n">{{ Money::format($t->estimate) }}</dd></div>@endif
                    <div><dt>{{ __('siyanati.receipt.deposit') }}</dt><dd class="ui-n">{{ Money::format((int) $t->deposit) }}</dd></div>
                    @if ($quote?->decided_at)<div><dt>{{ __('admin.fields.decided_at') }}</dt><dd><bdi dir="ltr">{{ Clock::show($quote->decided_at) }}</bdi></dd></div>@endif
                    @if ($t->warranty)<div><dt>{{ __('admin.resources.warranty.one') }}</dt><dd>{{ __('admin.fields.until') }} <bdi dir="ltr">{{ Clock::show($t->warranty->ends_at, 'Y-m-d') }}</bdi></dd></div>@endif
                </dl>
            </div>
        </section>

        <section class="ui-card">
            <header class="ui-card-head"><h2>{{ __('siyanati.track.timeline') }}</h2></header>
            <ol class="ui-card-body sy-way">
                @foreach ($t->events->reverse() as $e)
                    <li @if ($loop->first && $e->status === TicketStatus::Ready) data-lit @elseif ($e->status->color() === 'danger') data-back @endif>
                        <div><strong>{{ $e->status->forStaff() }}</strong><time>{{ Clock::show($e->created_at, 'm-d H:i') }}</time></div>
                        <p>{{ $e->actor === 'customer' ? __('admin.fields.customer') : $e->user?->name }}</p>
                        @if ($e->note)<p class="sy-note">{{ $e->note }}</p>@endif
                        @unless ($e->is_public)<p>{{ __('admin.fields.hidden_from_customer') }}</p>@endunless
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
</div>
