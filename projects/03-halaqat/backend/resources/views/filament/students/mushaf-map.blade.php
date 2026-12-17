@php
    $student = $getRecord();
    $map = app(\App\Queries\MushafMap::class)->for($student);
    $colors = ['memorized' => '#16A34A', 'review_due' => '#D4A017', 'weak' => '#DC2626', 'none' => '#D9D3C3'];
    $byJuz = collect($map['pages'])->groupBy('juz');
    $label = fn ($s) => __('enums.page_status.'.$s);
@endphp
<div class="halaqat-map" style="--cell: 14px;">
    <div style="display:flex; flex-wrap:wrap; gap:16px; margin-bottom:12px; font-size:13px;" aria-label="{{ __('admin.legend') }}">
        @foreach ($colors as $status => $color)
            <span style="display:inline-flex; align-items:center; gap:6px;">
                <span style="width:14px; height:14px; border-radius:3px; background:{{ $color }}; {{ $status === 'weak' ? 'box-shadow: inset 0 0 0 2px #7F1D1D;' : '' }}"></span>
                {{ $label($status) }}: <b>{{ $map['totals'][$status] }}</b>
            </span>
        @endforeach
    </div>
    <div style="display:flex; flex-direction:column; gap:4px;">
        @foreach ($byJuz as $juz => $pages)
            <div style="display:flex; align-items:center; gap:8px;">
                <span style="width:52px; flex:none; font-size:11px; color:#5B5F52;">{{ __('admin.fields.juz') }} {{ $juz }}</span>
                <div style="display:flex; flex-wrap:wrap; gap:2px;">
                    @foreach ($pages as $p)
                        <span title="{{ __('admin.fields.page') }} {{ $p['page'] }} — {{ $label($p['status']) }}{{ $p['last_grade'] ? ' — '.$p['last_grade'].'/5' : '' }}{{ $p['due_on'] ? ' — '.$p['due_on'] : '' }}"
                              data-page="{{ $p['page'] }}" data-status="{{ $p['status'] }}"
                              style="width:var(--cell); height:var(--cell); border-radius:2px; background:{{ $colors[$p['status']] }}; {{ $p['status'] === 'weak' ? 'box-shadow: inset 0 0 0 2px #7F1D1D;' : '' }}"></span>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
