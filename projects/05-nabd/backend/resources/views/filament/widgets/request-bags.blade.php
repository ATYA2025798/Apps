<x-filament-widgets::widget wire:poll.10s>
    <section class="ui-stage nb-need" aria-labelledby="nb-need-title">
        <div class="ui-floor" wire:ignore><div class="ui-scene" data-scene></div></div>
        <script type="application/json" data-scene-state>@json($scene)</script>
        <div class="nb-need-say">
            <h2 id="nb-need-title">{{ __('admin.request.need', ['n' => trans_choice('admin.request.units', $r->units_needed), 'type' => App\Enums\BloodType::ltr($r->blood_type->value)]) }}</h2>
            <p>{{ $r->status->getLabel() }}{{ __('admin.stage.comma') }}@if ($critical)<em>{{ $r->urgency->getLabel() }}</em>@else{{ $r->urgency->getLabel() }}@endif{{ __('admin.stage.comma') }}{{ $r->component->getLabel() }}@if ($r->isOpen()){{ __('admin.stage.comma') }}{{ __('admin.widgets.closes', ['when' => $r->expires_at->diffForHumans(['parts' => 1, 'syntax' => Carbon\CarbonInterface::DIFF_ABSOLUTE])]) }}@endif</p>
            <dl class="nb-count">
                @foreach ($counts as $key => $count)
                    <div><dd>{{ $count }}</dd><dt>{{ __('admin.request.'.$key) }}</dt></div>
                @endforeach
            </dl>
            <dl class="nb-facts">
                <div><dt>{{ __('admin.fields.hospital') }}</dt><dd>{{ $r->hospital->name }}</dd></div>
                <div><dt>{{ __('admin.fields.department') }}</dt><dd>{{ $r->department ?: __('admin.unset') }}</dd></div>
                <div><dt>{{ __('admin.fields.patient_initials') }}</dt><dd>{{ $r->patient_initials }}</dd></div>
                <div><dt>{{ __('admin.fields.created_at') }}</dt><dd>{{ $r->created_at->diffForHumans() }}</dd></div>
                <div><dt>{{ __('admin.fields.batches') }}</dt><dd>{{ __('admin.units.batches', ['b' => $r->last_batch_no, 'n' => $notified]) }}</dd></div>
                @if ($r->fulfilled_at)
                    <div><dt>{{ __('admin.fields.fulfilled_at') }}</dt><dd>{{ $r->fulfilled_at->diffForHumans() }}</dd></div>
                @endif
                @if ($r->notes)
                    <div><dt>{{ __('admin.fields.notes') }}</dt><dd>{{ $r->notes }}</dd></div>
                @endif
            </dl>
        </div>
        <script type="module" src="{{ asset('ui/scene.js') }}?v={{ filemtime(public_path('ui/scene.js')) }}"></script>
    </section>
</x-filament-widgets::widget>