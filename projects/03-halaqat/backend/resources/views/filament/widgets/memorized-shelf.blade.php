<x-filament-widgets::widget wire:poll.60s>
    <section class="ui-stage hq-stage" aria-labelledby="hq-shelf-title">
        <div class="ui-stage-head">
            <div>
                <h2 id="hq-shelf-title">{{ __('admin.stage.title') }}</h2>
                <p>{{ __('admin.stage.hint') }}</p>
            </div>
            <div class="ui-switch">
                <button type="button" wire:click="shift(-1)" @disabled(! $hasPrevious) aria-label="{{ __('admin.stage.previous') }}"><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7.5 4.5 13 10l-5.5 5.5"/></svg></button>
                <span aria-live="polite" style="min-width: 11rem">{{ $name }}</span>
                <button type="button" wire:click="shift(1)" @disabled(! $hasNext) aria-label="{{ __('admin.stage.next') }}"><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12.5 4.5 7 10l5.5 5.5"/></svg></button>
            </div>
        </div>
        @include('filament.partials.juz-scene')
        <div class="ui-cells" style="--cells: 5">
            <a class="ui-cell" href="{{ $urls['students'] }}" data-due @if (! $shelf['totals']['review_due']) data-empty @endif>
                <b>{{ number_format($shelf['totals']['review_due']) }}</b>
                <span>{{ __('admin.stage.due') }}</span>
                <small>{{ __('admin.stage.due_of', ['known' => number_format($shelf['totals']['known'])]) }}</small>
            </a>
            <a class="ui-cell" href="{{ $urls['students'] }}" @if (! $shelf['totals']['weak']) data-empty @endif>
                <b>{{ number_format($shelf['totals']['weak']) }}</b>
                <span>{{ __('admin.stage.weak') }}</span>
                <small>{{ __('admin.stage.weak_help') }}</small>
            </a>
            <a class="ui-cell" href="{{ $urls['attendance'] }}" @if ($attendance['rate'] === null) data-empty @endif>
                <b>{{ number_format($attendance['present'] + $attendance['late']) }}</b>
                <span>{{ __('admin.stage.present') }}</span>
                <small>{{ $attendance['rate'] === null ? __('admin.stage.unmarked_all', ['total' => $attendance['total']]) : __('admin.stage.present_of', $attendance) }}</small>
            </a>
            <a class="ui-cell" href="{{ $urls['recitations'] }}" @if (! $recitations) data-empty @endif>
                <b>{{ number_format($recitations) }}</b>
                <span>{{ __('admin.stage.recitations') }}</span>
                <small>{{ __('admin.stage.students', ['count' => number_format($shelf['students'])]) }}</small>
            </a>
            <div class="ui-cell" @if (! $newPages) data-empty @endif>
                <b>{{ number_format($newPages) }}</b>
                <span>{{ __('admin.stage.new_pages') }}</span>
                <small>{{ __('admin.stage.average', ['pages' => number_format($shelf['students'] ? $shelf['totals']['known'] / $shelf['students'] : 0)]) }}</small>
            </div>
        </div>
    </section>
</x-filament-widgets::widget>
