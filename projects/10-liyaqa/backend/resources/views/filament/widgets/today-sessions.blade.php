<x-filament-widgets::widget>
    <section class="ui-card">
        <header class="ui-card-head"><h2>{{ __('admin.widgets.today_sessions') }}</h2><a href="{{ $week }}">{{ __('admin.schedule_page') }}</a></header>
        <div class="lq-classes">
            @forelse ($sessions as $s)
                <article class="lq-class" @if ($s->is_cancelled) data-off @endif>
                    <time>{{ \App\Support\Clock::local($s->starts_at)->format('H:i') }}</time>
                    <strong>{{ $s->gymClass->name }}</strong>
                    <small>{{ collect([$s->gymClass->trainer?->user?->name, $s->gymClass->section?->name])->filter()->implode('، ') }}</small>
                    <div><span class="lq-seats"><i style="inline-size: {{ min(100, $s->booked_count * 100 / max(1, $s->capacity)) }}%"></i></span>
                        <small>{{ $s->is_cancelled ? __('admin.fields.is_cancelled') : __('admin.widgets.seats', ['taken' => $s->booked_count, 'all' => $s->capacity]) }}</small></div>
                </article>
            @empty
                <p class="lq-empty">{{ __('admin.widgets.no_sessions') }}</p>
            @endforelse
        </div>
    </section>
</x-filament-widgets::widget>