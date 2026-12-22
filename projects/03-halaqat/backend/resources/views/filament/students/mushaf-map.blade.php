@php
    $map = app(\App\Queries\MushafMap::class)->for($getRecord());
    $label = fn ($s) => __('enums.page_status.'.$s);
@endphp
<div>
    <div class="hq-legend" aria-label="{{ __('admin.legend') }}">
        @foreach (['memorized', 'review_due', 'weak', 'none'] as $status)
            <span><i class="hq-page" aria-hidden="true" data-key="{{ $status }}"></i>{{ $label($status) }}</span>
        @endforeach
    </div>
    <div class="hq-map">
        @foreach (collect($map['pages'])->groupBy('juz') as $juz => $pages)
            <div class="hq-row">
                <span><i style="font-style: normal">{{ __('admin.fields.juz') }}</i> {{ $juz }}</span>
                <div class="hq-pages">
                    @foreach ($pages as $p)
                        <span class="hq-page" data-page="{{ $p['page'] }}" data-status="{{ $p['status'] }}" title="{{ __('admin.stage.page', ['page' => $p['page'], 'status' => $label($p['status'])]) }}{{ $p['last_grade'] ? __('admin.stage.page_grade', ['grade' => $p['last_grade']]) : '' }}{{ $p['due_on'] ? __('admin.stage.page_due', ['date' => $p['due_on']]) : '' }}"></span>
                    @endforeach
                </div>
                <b>{{ $pages->where('status', '!=', 'none')->count() }}/{{ $pages->count() }}</b>
            </div>
        @endforeach
    </div>
</div>
