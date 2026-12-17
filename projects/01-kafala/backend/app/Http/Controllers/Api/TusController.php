<?php

namespace App\Http\Controllers\Api;

use App\Enums\VideoStatus;
use App\Http\Controllers\Controller;
use App\Jobs\ProcessVideo;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Minimal tus 1.0.0 server (core + creation + termination) for delivery videos.
 * Spec: https://tus.io/protocols/resumable-upload — the client (mobile outbox) uploads 2MB chunks and,
 * after any network drop, asks HEAD for the server offset and resumes from there.
 */
class TusController extends Controller
{
    public const VERSION = '1.0.0';

    public const MAX_SIZE = 314_572_800; // 300 MB

    public const ALLOWED_MIME = ['video/mp4', 'video/quicktime', 'video/3gpp', 'video/webm', 'application/octet-stream'];

    public function options(): Response
    {
        return $this->respond(204, [
            'Tus-Version' => self::VERSION,
            'Tus-Extension' => 'creation,termination',
            'Tus-Max-Size' => (string) self::MAX_SIZE,
        ]);
    }

    public function create(Request $request): Response
    {
        if ($bad = $this->checkVersion($request)) {
            return $bad;
        }
        $length = $request->header('Upload-Length');
        if ($length === null || ! ctype_digit((string) $length) || (int) $length < 1) {
            return $this->respond(400, [], 'Upload-Length required');
        }
        if ((int) $length > self::MAX_SIZE) {
            return $this->respond(413, [], 'Upload too large');
        }
        $meta = $this->parseMetadata((string) $request->header('Upload-Metadata', ''));
        $mime = $meta['filetype'] ?? 'video/mp4';
        if (! in_array($mime, self::ALLOWED_MIME, true)) {
            return $this->respond(415, [], 'Unsupported file type');
        }

        $video = Video::create([
            'upload_id' => (string) Str::uuid(),
            'uploaded_by' => $request->user()->id,
            'upload_length' => (int) $length,
            'upload_offset' => 0,
            'original_name' => isset($meta['filename']) ? Str::limit($meta['filename'], 200, '') : null,
            'mime' => $mime === 'application/octet-stream' ? 'video/mp4' : $mime,
            'processing_status' => VideoStatus::Uploading,
        ]);
        Storage::disk('local')->put($video->partialPath(), '');

        return $this->respond(201, [
            'Location' => url('/api/v1/uploads/tus/'.$video->upload_id),
            'Upload-Offset' => '0',
        ]);
    }

    public function head(Request $request, string $uploadId): Response
    {
        $video = $this->find($request, $uploadId);
        if (! $video) {
            return $this->respond(404);
        }

        return $this->respond(200, [
            'Upload-Offset' => (string) $this->currentOffset($video),
            'Upload-Length' => (string) $video->upload_length,
            'Cache-Control' => 'no-store',
        ]);
    }

    public function patch(Request $request, string $uploadId): Response
    {
        if ($bad = $this->checkVersion($request)) {
            return $bad;
        }
        if ($request->header('Content-Type') !== 'application/offset+octet-stream') {
            return $this->respond(415, [], 'Content-Type must be application/offset+octet-stream');
        }
        $clientOffset = $request->header('Upload-Offset');
        if ($clientOffset === null || ! ctype_digit((string) $clientOffset)) {
            return $this->respond(400, [], 'Upload-Offset required');
        }

        return DB::transaction(function () use ($request, $uploadId, $clientOffset) {
            $video = Video::query()->where('upload_id', $uploadId)->lockForUpdate()->first();
            if (! $video || $video->uploaded_by !== $request->user()->id) {
                return $this->respond(404);
            }
            if ($video->isComplete()) {
                return $this->respond(204, ['Upload-Offset' => (string) $video->upload_offset]);
            }
            $offset = $this->currentOffset($video);
            if ((int) $clientOffset !== $offset) {
                return $this->respond(409, ['Upload-Offset' => (string) $offset], 'Offset mismatch');
            }

            $remaining = $video->upload_length - $offset;
            $in = $request->getContent(true);
            $out = fopen(Storage::disk('local')->path($video->partialPath()), 'ab');
            $written = 0;
            while (! feof($in) && $written < $remaining) {
                $buf = fread($in, (int) min(65536, $remaining - $written));
                if ($buf === false || $buf === '') {
                    break;
                }
                $written += fwrite($out, $buf);
            }
            fclose($out);

            $video->upload_offset = $offset + $written;
            $video->save();

            if ($video->isComplete()) {
                $this->finalize($video);
            }

            return $this->respond(204, ['Upload-Offset' => (string) $video->upload_offset]);
        });
    }

    public function delete(Request $request, string $uploadId): Response
    {
        if ($bad = $this->checkVersion($request)) {
            return $bad;
        }
        $video = $this->find($request, $uploadId);
        if (! $video || $video->delivery()->exists()) {
            return $this->respond(404);
        }
        Storage::disk('local')->delete(array_filter([$video->partialPath(), $video->path]));
        $video->delete();

        return $this->respond(204);
    }

    private function finalize(Video $video): void
    {
        $ext = match ($video->mime) {
            'video/quicktime' => 'mov',
            'video/3gpp' => '3gp',
            'video/webm' => 'webm',
            default => 'mp4',
        };
        $final = 'videos/'.now()->format('Y/m').'/'.$video->upload_id.'.'.$ext;
        Storage::disk('local')->makeDirectory(dirname($final));
        Storage::disk('local')->move($video->partialPath(), $final);
        $video->update([
            'path' => $final,
            'size_bytes' => $video->upload_length,
            'processing_status' => VideoStatus::Processing,
        ]);
        ProcessVideo::dispatch($video->id)->afterCommit();
    }

    /** The bytes on disk are the source of truth (a request cut mid-body still keeps what arrived). */
    private function currentOffset(Video $video): int
    {
        if ($video->isComplete()) {
            return $video->upload_offset;
        }
        $path = Storage::disk('local')->path($video->partialPath());
        clearstatcache(true, $path);

        return is_file($path) ? (int) filesize($path) : 0;
    }

    private function find(Request $request, string $uploadId): ?Video
    {
        $video = Video::query()->where('upload_id', $uploadId)->first();

        return $video && $video->uploaded_by === $request->user()->id ? $video : null;
    }

    private function checkVersion(Request $request): ?Response
    {
        if ($request->header('Tus-Resumable') !== self::VERSION) {
            return $this->respond(412, ['Tus-Version' => self::VERSION], 'Unsupported tus version');
        }

        return null;
    }

    /** @return array<string, string> */
    private function parseMetadata(string $header): array
    {
        $out = [];
        foreach (array_filter(array_map('trim', explode(',', $header))) as $pair) {
            [$key, $value] = array_pad(explode(' ', $pair, 2), 2, '');
            $out[$key] = (string) base64_decode($value, true);
        }

        return $out;
    }

    private function respond(int $status, array $headers = [], string $body = ''): Response
    {
        return response($body, $status, ['Tus-Resumable' => self::VERSION] + $headers);
    }
}
