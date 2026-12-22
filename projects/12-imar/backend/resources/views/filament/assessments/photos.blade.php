@use('App\Filament\Support\Fmt')
@php($photos = $getRecord()->photos()->orderBy('captured_at')->get())
@if ($photos->isEmpty())
    <p class="ui-sub">{{ __('admin.help.no_photos') }}</p>
@else
    <div class="im-photos">
        @foreach ($photos as $p)
            <figure>
                @if ($p->isComplete())
                    <a href="{{ route('media.photo', $p) }}" target="_blank" rel="noopener"><img src="{{ route('media.photo', $p) }}" alt="{{ __('admin.fields.photo') }}" loading="lazy"></a>
                @else
                    <div>{{ __('admin.help.photo_uploading', ['pct' => (int) floor(100 * $p->received_bytes / max(1, $p->size_bytes))]) }}</div>
                @endif
                <figcaption>
                    <bdi>{{ $p->captured_at?->setTimezone('Asia/Gaza')->format('Y-m-d H:i') }}</bdi>
                    @if ($p->lat !== null)<br><bdi>{{ Fmt::ltr(number_format($p->lat, 5).', '.number_format($p->lng, 5)) }}</bdi>@endif
                </figcaption>
            </figure>
        @endforeach
    </div>
@endif
