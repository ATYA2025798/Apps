@php($record = $getRecord())
@if ($record->video && $record->video->path)
    <video controls preload="metadata" playsinline class="ka-video"
        @if ($record->video->thumbnail_path) poster="{{ route('admin.media.thumbnail', $record->video) }}" @endif>
        <source src="{{ route('admin.media.video', $record->video) }}" type="{{ $record->video->mime ?? 'video/mp4' }}">
    </video>
@else
    <div class="ka-novideo">{{ __('admin.messages.no_video') }}</div>
@endif