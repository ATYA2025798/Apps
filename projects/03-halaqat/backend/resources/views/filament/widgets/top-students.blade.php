<x-filament-widgets::widget>
    <x-filament::section :heading="__('admin.widgets.top_students')">
        <ol style="display:flex; flex-direction:column; gap:8px; font-size:14px;">
            @forelse ($rows as $i => $r)
                <li style="display:flex; align-items:center; gap:10px;">
                    <span style="width:26px; height:26px; flex:none; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; background:{{ $i < 3 ? '#B8860B' : 'rgba(20,83,45,.12)' }}; color:{{ $i < 3 ? '#1A1A1A' : '#14532D' }}; font-weight:700;">{{ $i + 1 }}</span>
                    <a href="{{ \App\Filament\Resources\Students\StudentResource::getUrl('view', ['record' => $r['student_id']]) }}" style="flex:1;">
                        <div style="font-weight:600;">{{ $r['name'] }}</div>
                        <div style="font-size:12px; color:#5B5F52;">{{ $r['circle'] }}</div>
                    </a>
                    <b>{{ $r['new_pages'] }}</b>&nbsp;<span style="font-size:12px; color:#5B5F52;">{{ __('admin.fields.pages_count') }}</span>
                </li>
            @empty
                <li style="color:#5B5F52;">—</li>
            @endforelse
        </ol>
    </x-filament::section>
</x-filament-widgets::widget>
