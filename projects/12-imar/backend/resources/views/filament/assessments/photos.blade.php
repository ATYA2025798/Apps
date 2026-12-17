@php($photos = $getRecord()->photos()->orderBy('captured_at')->get())
@if ($photos->isEmpty())
    <p style="opacity:.7">{{ __('admin.help.no_photos') }}</p>
@else
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:.6rem">
        @foreach ($photos as $p)
            <figure style="margin:0;border:1px solid rgb(120 113 108 / .3);border-radius:.6rem;overflow:hidden">
                @if ($p->isComplete())
                    <a href="{{ route('media.photo', $p) }}" target="_blank" rel="noopener">
                        <img src="{{ route('media.photo', $p) }}" alt="{{ __('admin.fields.photo') }}" loading="lazy" style="width:100%;aspect-ratio:4/3;object-fit:cover;display:block">
                    </a>
                @else
                    <div style="aspect-ratio:4/3;display:flex;align-items:center;justify-content:center;font-size:.8rem;opacity:.75;padding:.5rem;text-align:center">
                        {{ __('admin.help.photo_uploading', ['pct' => (int) floor(100 * $p->received_bytes / max(1, $p->size_bytes))]) }}
                    </div>
                @endif
                <figcaption style="font-size:.72rem;padding:.3rem .45rem;opacity:.8" dir="ltr">
                    {{ $p->captured_at?->setTimezone('Asia/Gaza')->format('Y-m-d H:i') ?? '—' }}
                    @if ($p->lat !== null) · {{ number_format($p->lat, 5) }}, {{ number_format($p->lng, 5) }} @endif
                </figcaption>
            </figure>
        @endforeach
    </div>
@endif
