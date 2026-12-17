@php
    $flag = $getRecord();
    $user = auth()->user();
    $sides = ['A' => $flag->unitA, 'B' => $flag->unitB];
@endphp
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:1rem">
    @foreach ($sides as $label => $unit)
        @php($a = $unit?->assessments()->latest()->with(['photos', 'engineer'])->first())
        <section style="border:1px solid rgb(120 113 108 / .3);border-radius:.9rem;padding:.9rem">
            <h3 style="font-weight:800;font-size:1.05rem;margin:0 0 .5rem">
                <span style="display:inline-block;background:#9A3412;color:#fff;border-radius:.4rem;padding:0 .45rem;margin-inline-end:.35rem">{{ $label }}</span>
                {{ $unit?->label() }}
                @if ($unit?->trashed()) <small style="color:#B91C1C">({{ __('admin.help.archived') }})</small> @endif
            </h3>
            <dl style="display:grid;grid-template-columns:auto 1fr;gap:.25rem .75rem;font-size:.88rem;margin:0">
                <dt style="opacity:.7">{{ __('admin.fields.area') }}</dt><dd>{{ $unit?->building?->area?->label() }}</dd>
                <dt style="opacity:.7">{{ __('admin.fields.owner_name') }}</dt><dd><b>{{ $unit?->owner_name }}</b></dd>
                @can('viewPersonalData', $unit)
                    <dt style="opacity:.7">{{ __('admin.fields.owner_national_id') }}</dt><dd dir="ltr" style="text-align:end">{{ \App\Support\OwnerId::mask($unit?->owner_national_id) }}</dd>
                    <dt style="opacity:.7">{{ __('admin.fields.owner_phone') }}</dt><dd dir="ltr" style="text-align:end">{{ $unit?->owner_phone ?? '—' }}</dd>
                @endcan
                <dt style="opacity:.7">{{ __('admin.fields.household_size') }}</dt><dd>{{ $unit?->household_size }}</dd>
                <dt style="opacity:.7">{{ __('admin.fields.area_m2') }}</dt><dd>{{ $unit?->area_m2 }} م²</dd>
                <dt style="opacity:.7">{{ __('admin.fields.location') }}</dt><dd dir="ltr" style="text-align:end">{{ number_format($unit?->building?->lat ?? 0, 6) }}, {{ number_format($unit?->building?->lng ?? 0, 6) }}</dd>
                <dt style="opacity:.7">{{ __('admin.fields.landmark') }}</dt><dd>{{ $unit?->building?->landmark ?? '—' }}</dd>
                @if ($a)
                    <dt style="opacity:.7">{{ __('admin.fields.damage_level') }}</dt><dd>{{ $a->damage_level->label() }}</dd>
                    <dt style="opacity:.7">{{ __('admin.fields.engineer') }}</dt><dd>{{ $a->engineer?->name }} · {{ $a->captured_at?->setTimezone('Asia/Gaza')->format('Y-m-d') }}</dd>
                @endif
            </dl>
            @if ($a && $a->photos->where('completed_at', '!=', null)->isNotEmpty())
                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.35rem;margin-top:.6rem">
                    @foreach ($a->photos->whereNotNull('completed_at')->take(6) as $p)
                        <a href="{{ route('media.photo', $p) }}" target="_blank" rel="noopener"><img src="{{ route('media.photo', $p) }}" alt="" loading="lazy" style="width:100%;aspect-ratio:1;object-fit:cover;border-radius:.4rem"></a>
                    @endforeach
                </div>
            @endif
        </section>
    @endforeach
</div>
