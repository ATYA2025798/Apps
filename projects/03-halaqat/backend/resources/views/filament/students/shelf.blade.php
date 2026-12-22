@php
    $map = app(\App\Queries\MushafMap::class)->for($getRecord());
    $known = array_sum($map['totals']) - $map['totals']['none'];
    $scene = \App\Queries\JuzShelf::scene(array_map(fn ($j) => $j + ['known' => $j['total'] - $j['none']], $map['juz']));
@endphp
<section class="ui-stage hq-stage" aria-labelledby="hq-shelf-title">
    <div class="ui-stage-head">
        <div>
            <h2 id="hq-shelf-title">{{ __('admin.stage.student_title', ['known' => $known]) }}</h2>
            <p>{{ __('admin.stage.hint') }}</p>
        </div>
    </div>
    @include('filament.partials.juz-scene')
    <div class="ui-cells" style="--cells: 4">
        @foreach (['review_due' => 'due', 'weak' => 'weak', 'memorized' => 'solid', 'none' => 'none'] as $status => $key)
            <div class="ui-cell" @if ($status === 'review_due') data-due @endif @if (! $map['totals'][$status]) data-empty @endif>
                <b>{{ $map['totals'][$status] }}</b>
                <span>{{ __('admin.stage.'.$key) }}</span>
            </div>
        @endforeach
    </div>
</section>
