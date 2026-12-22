@use('App\Filament\Support\Fmt')
@php
    $flag = $getRecord();
    $latest = fn ($unit) => $unit?->assessments()->latest()->with(['photos', 'engineer'])->first();
    $rows = function ($unit, $a) {
        $rows = ['area' => $unit?->building?->area?->label(), 'owner_name' => $unit?->owner_name];
        if ($unit && auth()->user()->can('viewPersonalData', $unit)) {
            $rows += ['owner_national_id' => Fmt::ltr(\App\Support\OwnerId::mask($unit->owner_national_id)), 'owner_phone' => $unit->owner_phone ? Fmt::ltr($unit->owner_phone) : null];
        }

        return $rows + [
            'household_size' => $unit?->household_size,
            'area_m2' => $unit?->area_m2,
            'location' => $unit?->building ? Fmt::ltr(number_format($unit->building->lat, 6).', '.number_format($unit->building->lng, 6)) : null,
            'landmark' => $unit?->building?->landmark,
            'damage_level' => $a?->damage_level->label(),
            'engineer' => $a?->engineer?->name,
            'captured_at' => $a?->captured_at?->setTimezone('Asia/Gaza')->format('Y-m-d'),
        ];
    };
    [$one, $two] = [$latest($flag->unitA), $latest($flag->unitB)];
    $sides = [
        ['title' => __('admin.fields.unit_a'), 'unit' => $flag->unitA, 'a' => $one, 'rows' => $rows($flag->unitA, $one)],
        ['title' => __('admin.fields.unit_b'), 'unit' => $flag->unitB, 'a' => $two, 'rows' => $rows($flag->unitB, $two)],
    ];
@endphp
<p class="ui-sub" style="margin-bottom: .75rem">{{ __('admin.help.compare') }}</p>
<div class="im-pair">
    @foreach ($sides as $n => $side)
        <section>
            <h3><small>{{ $side['title'] }}@if ($side['unit']?->trashed()) ({{ __('admin.help.archived') }})@endif</small>{{ $side['unit']?->label() }}</h3>
            <dl>
                @foreach ($side['rows'] as $key => $value)
                    <div @if (filled($value) && $value == ($sides[1 - $n]['rows'][$key] ?? null)) data-same @endif><dt>{{ __("admin.fields.$key") }}</dt><dd>{{ $value ?? '-' }}</dd></div>
                @endforeach
            </dl>
            @if ($side['a'] && $side['a']->photos->whereNotNull('completed_at')->isNotEmpty())
                <div class="im-photos">
                    @foreach ($side['a']->photos->whereNotNull('completed_at')->take(6) as $p)
                        <a href="{{ route('media.photo', $p) }}" target="_blank" rel="noopener"><img src="{{ route('media.photo', $p) }}" alt="{{ __('admin.fields.photo') }}" loading="lazy"></a>
                    @endforeach
                </div>
            @endif
        </section>
    @endforeach
</div>
