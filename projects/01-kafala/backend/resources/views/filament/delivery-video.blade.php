@php($record = $getRecord())
@if ($record->video && $record->video->path)
    <video controls preload="metadata" playsinline
        style="width:100%;max-height:70vh;border-radius:12px;background:#000"
        @if ($record->video->thumbnail_path) poster="{{ route('admin.media.thumbnail', $record->video) }}" @endif>
        <source src="{{ route('admin.media.video', $record->video) }}" type="{{ $record->video->mime ?? 'video/mp4' }}">
    </video>
@else
    <div style="padding:2rem;text-align:center;border:1px dashed #94a3b8;border-radius:12px;color:#64748b">
        {{ __('admin.messages.no_video') }}
    </div>
@endif
