{{-- Photos a home owner attached to an appeal. Expects $appeal. --}}
<div class="im-photos">
    @foreach (array_keys($appeal->photos ?? []) as $i)
        <figure>
            <a href="{{ route('media.appeal', [$appeal, $i]) }}" target="_blank" rel="noopener"><img src="{{ route('media.appeal', [$appeal, $i]) }}" alt="{{ __('admin.fields.photo') }}" loading="lazy"></a>
        </figure>
    @endforeach
</div>
