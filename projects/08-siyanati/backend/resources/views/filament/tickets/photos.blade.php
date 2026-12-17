@php($photos = $getState() ?? [])
@if (count($photos) === 0)
    <p class="text-sm text-gray-500">—</p>
@else
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:12px">
        @foreach ($photos as $p)
            <a href="{{ $p['url'] }}" target="_blank" rel="noopener" style="display:block;text-align:center">
                <img src="{{ $p['url'] }}" alt="{{ $p['stage'] }}" loading="lazy" style="width:100%;height:120px;object-fit:cover;border-radius:10px;border:1px solid #E2E8F0">
                <span class="text-xs text-gray-500">{{ $p['stage'] }}@if ($p['caption']) · {{ $p['caption'] }}@endif</span>
            </a>
        @endforeach
    </div>
@endif
