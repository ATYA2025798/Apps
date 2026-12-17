<x-filament-panels::page>
    @include('filament.partials.styles')
    <x-filament::section>
        <x-slot name="heading">{{ $s->group->course->title }}</x-slot>
        <x-slot name="description">{{ $s->topic }} · {{ $s->status->label() }}</x-slot>
        <div class="ac-scroll" @if($s->status->value === 'open') wire:poll.5s @endif>
            <table class="ac-table">
                <thead><tr>
                    <th>{{ __('admin.fields.student') }}</th>
                    <th>{{ __('admin.fields.status') }}</th>
                    <th>{{ __('admin.fields.method') }}</th>
                    <th>{{ __('admin.fields.scanned_at') }}</th>
                    @if ($canRun)<th></th>@endif
                </tr></thead>
                <tbody>
                @foreach ($rows as $row)
                    <tr wire:key="r-{{ $row['id'] }}">
                        <td><b>{{ $row['name'] }}</b></td>
                        <td>@if ($row['record'])<x-filament::badge :color="$row['record']->status->color()">{{ $row['record']->status->label() }}</x-filament::badge>@else — @endif</td>
                        <td class="ac-muted">{{ $row['record']?->method->label() ?? '—' }}</td>
                        <td class="ac-muted" dir="ltr">{{ $row['record']?->scanned_at?->setTimezone('Asia/Gaza')->format('H:i') ?? '—' }}</td>
                        @if ($canRun)
                            <td><div class="ac-btns">
                                @foreach ($statuses as $st)
                                    <x-filament::button size="xs" :color="$st->color()" :outlined="$row['record']?->status !== $st"
                                        wire:click="mark({{ $row['id'] }}, '{{ $st->value }}')">{{ $st->label() }}</x-filament::button>
                                @endforeach
                            </div></td>
                        @endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
