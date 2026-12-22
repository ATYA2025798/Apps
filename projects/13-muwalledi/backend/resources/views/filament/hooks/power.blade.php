@php($sources = app(\App\Queries\NetworkStatus::class)->sources())
@php($first = $sources->where('on', true)->sortBy('until')->first())
@if ($sources->isNotEmpty())
    <p class="mw-power">
        <span class="mw-lamp" @if ($first) data-on @endif></span>
        @if (! $first)
            <span>{{ __('admin.network.all_off') }}</span>
        @elseif ($sources->where('on', true)->count() === 1)
            <span><b>{{ $first['name'] }}</b> {{ __('admin.network.on_until', ['time' => $first['until']->format('H:i')]) }}</span>
        @else
            <span><b>{{ __('admin.network.running_n', ['on' => $sources->where('on', true)->count(), 'all' => $sources->count()]) }}</b> {{ __('admin.network.first_stop', ['name' => $first['name'], 'time' => $first['until']->format('H:i')]) }}</span>
        @endif
    </p>
@endif