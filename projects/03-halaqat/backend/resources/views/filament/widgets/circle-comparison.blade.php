@php($max = max(1, collect($rows)->max('new_pages') ?? 1))
<x-filament-widgets::widget>
    <section class="ui-card">
        <div class="ui-card-head"><h2>{{ __('admin.widgets.circle_comparison') }}</h2><p>{{ __('admin.filters.last_30_days') }}</p></div>
        <div class="hq-scroll">
            <table class="hq-table">
                <thead>
                    <tr>
                        @foreach (['circle', 'students', 'new_pages', 'avg_grade', 'attendance_rate'] as $h)<th scope="col">{{ __('admin.fields.'.$h) }}</th>@endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $r)
                        <tr>
                            <td><strong>{{ $r['circle'] }}</strong>@if ($r['teacher'])<small>{{ $r['teacher'] }}</small>@endif</td>
                            <td>{{ $r['students'] }}</td>
                            <td><div class="hq-bar"><i style="--w: {{ round($r['new_pages'] * 100 / $max) }}%"></i><b>{{ $r['new_pages'] }}</b></div></td>
                            <td>{{ $r['avg_grade'] === null ? '-' : number_format($r['avg_grade'], 1) }}</td>
                            <td>{{ $r['attendance_rate'] === null ? '-' : $r['attendance_rate'].'%' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-filament-widgets::widget>
