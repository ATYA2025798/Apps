<?php

namespace App\Jobs;

use App\Enums\VideoStatus;
use App\Models\Video;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

/**
 * Reads duration with ffprobe and grabs a thumbnail with ffmpeg (when available on the server).
 * The video is already compressed to 720p on the phone, so no re-encoding happens here.
 */
class ProcessVideo implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public int $videoId) {}

    public function handle(): void
    {
        $video = Video::find($this->videoId);
        if (! $video || ! $video->path) {
            return;
        }
        $abs = Storage::disk('local')->path($video->path);

        if (! $this->hasBinary('ffprobe')) {
            $video->update(['processing_status' => VideoStatus::Ready]);

            return;
        }

        $duration = trim((string) shell_exec('ffprobe -v error -show_entries format=duration -of csv=p=0 '.escapeshellarg($abs).' 2>/dev/null'));
        if (! is_numeric($duration)) {
            $video->update(['processing_status' => VideoStatus::Failed, 'processing_error' => 'Not a readable video file']);

            return;
        }

        $thumb = 'thumbnails/'.$video->upload_id.'.jpg';
        Storage::disk('local')->makeDirectory('thumbnails');
        @exec(sprintf('ffmpeg -y -loglevel error -ss 1 -i %s -frames:v 1 -vf scale=480:-2 %s 2>&1',
            escapeshellarg($abs), escapeshellarg(Storage::disk('local')->path($thumb))), $o, $code);

        $video->update([
            'duration_seconds' => (int) round((float) $duration),
            'thumbnail_path' => $code === 0 && Storage::disk('local')->exists($thumb) ? $thumb : null,
            'processing_status' => VideoStatus::Ready,
        ]);
    }

    private function hasBinary(string $bin): bool
    {
        return trim((string) shell_exec('command -v '.escapeshellarg($bin).' 2>/dev/null')) !== '';
    }
}
