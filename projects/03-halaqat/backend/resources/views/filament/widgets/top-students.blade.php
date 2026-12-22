@php($max = max(1, collect($rows)->max('new_pages') ?? 1))
<x-filament-widgets::widget class="h-full">
    <section class="ui-card">
        <div class="ui-card-head"><h2>{{ __('admin.widgets.top_students') }}</h2><p>{{ __('admin.filters.last_30_days') }}</p></div>
        @if ($rows === [])
            <p class="ui-card-body ui-sub">{{ __('admin.reports.empty') }}</p>
        @else
            <div class="hq-scroll">
                <table class="hq-table">
                    <thead><tr><th scope="col">{{ __('admin.fields.student') }}</th><th scope="col">{{ __('admin.fields.new_pages') }}</th></tr></thead>
                    <tbody>
                        @foreach ($rows as $r)
                            <tr>
                                <td><a href="{{ \App\Filament\Resources\Students\StudentResource::getUrl('view', ['record' => $r['student_id']]) }}"><strong>{{ $r['name'] }}</strong><small>{{ $r['circle'] }}</small></a></td>
                                <td><div class="hq-bar" style="min-width: 7rem"><i style="--w: {{ round($r['new_pages'] * 100 / $max) }}%"></i><b>{{ $r['new_pages'] }}</b></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-filament-widgets::widget>
