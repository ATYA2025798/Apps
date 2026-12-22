<x-filament-widgets::widget wire:poll.30s>
    <section class="ui-card" aria-labelledby="nb-first-title">
        <header class="ui-card-head">
            <h2 id="nb-first-title">{{ __('admin.widgets.chase_first') }}</h2>
            <a href="{{ $all }}">{{ __('admin.widgets.all_requests') }}</a>
        </header>
        @if ($requests->isEmpty())
            <p class="nb-none">{{ __('admin.widgets.chase_none') }}</p>
        @else
            <ul class="nb-first">
                @foreach ($requests as $r)
                    <li>
                        <a href="{{ App\Filament\Resources\BloodRequests\BloodRequestResource::getUrl('view', ['record' => $r]) }}">
                            <span class="nb-group">{{ $r->blood_type->value }}</span>
                            <span>
                                <strong>{{ $r->hospital->name }}</strong>
                                <small>@if ($r->urgency === App\Enums\Urgency::Critical)<em>{{ $r->urgency->getLabel() }}</em>@else{{ $r->urgency->getLabel() }}@endif{{ __('admin.stage.comma') }}{{ $r->component->getLabel() }}@if ($r->department){{ __('admin.stage.comma') }}{{ $r->department }}@endif</small>
                            </span>
                            <x-units :received="$r->units_received" :needed="$r->units_needed" />
                            <time datetime="{{ $r->expires_at->toIso8601String() }}">{{ $r->isOpen() ? __('admin.widgets.closes', ['when' => $r->expires_at->diffForHumans(['parts' => 1, 'syntax' => Carbon\CarbonInterface::DIFF_ABSOLUTE])]) : __('admin.widgets.ran_out') }}</time>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-filament-widgets::widget>