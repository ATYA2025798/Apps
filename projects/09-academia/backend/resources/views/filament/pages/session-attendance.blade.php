<x-filament-panels::page>
    @php($here = $rows->filter(fn ($r) => $r['record']?->status->counts())->count())
    <section class="ui-card" @if ($s->status->value === 'open') wire:poll.5s @endif>
        <header class="ui-card-head ac-roster-head">
            <div>
                <h2>{{ __('admin.halls.arrived', ['present' => $here, 'all' => $rows->count()]) }}</h2>
                <p>{{ collect([$s->topic, $s->status->label()])->filter()->implode('، ') }}</p>
            </div>
            @include('filament.partials.seats', ['filled' => $here, 'all' => $rows->count()])
        </header>
        <div class="ac-scroll">
            <table class="ac-table">
                <thead><tr>
                    <th>{{ __('admin.fields.student') }}</th>
                    <th>{{ __('admin.fields.status') }}</th>
                    <th>{{ __('admin.fields.method') }}</th>
                    <th>{{ __('admin.fields.scanned_at') }}</th>
                </tr></thead>
                <tbody>
                @foreach ($rows as $row)
                    <tr wire:key="r-{{ $row['id'] }}">
                        <td>{{ $row['name'] }}</td>
                        <td>
                            @if ($canRun)
                                <div class="ac-marker" role="group" aria-label="{{ $row['name'] }}">
                                    @foreach ($statuses as $st)
                                        <button type="button" data-is="{{ $st->value }}" aria-pressed="{{ $row['record']?->status === $st ? 'true' : 'false' }}" wire:click="mark({{ $row['id'] }}, '{{ $st->value }}')">{{ $st->label() }}</button>
                                    @endforeach
                                </div>
                            @else
                                {{ $row['record']?->status->label() ?? '—' }}
                            @endif
                        </td>
                        <td>{{ $row['record']?->method->label() ?? '—' }}</td>
                        <td>{{ $row['record']?->scanned_at?->setTimezone('Asia/Gaza')->format('H:i') ?? '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-filament-panels::page>
