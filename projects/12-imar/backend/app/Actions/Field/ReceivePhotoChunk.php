<?php

namespace App\Actions\Field;

use App\Exceptions\BusinessRuleException;
use App\Models\Assessment;
use App\Models\AssessmentPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Resumable photo upload (spec §4 "رفع لاحق قابل للاستئناف").
 * The app announces {photo client_uuid, size, sha256} and sends the file in chunks at a byte offset.
 * The server appends a chunk only when the offset equals what it already holds; otherwise it answers with
 * its current offset (HTTP 409) and the app continues from there — after a dropped connection or an app restart.
 * When all bytes are in, the sha256 is verified and the photo is completed. A completed photo is never re-received.
 */
final class ReceivePhotoChunk
{
    public const OFFSET_MISMATCH = 'offset_mismatch';

    /** @return array{photo: AssessmentPhoto, result: 'accepted'|'complete'|'offset_mismatch'} */
    public function handle(Assessment $assessment, array $meta, int $offset, UploadedFile $chunk): array
    {
        $disk = Storage::disk(config('imar.photos.disk'));
        $photo = AssessmentPhoto::query()->firstWhere('client_uuid', $meta['photo_uuid']);
        if ($photo && $photo->assessment_id !== $assessment->id) {
            throw new BusinessRuleException(__('imar.errors.uuid_taken'), 'photo_uuid');
        }
        if (! $photo) {
            $max = (int) config('imar.photos.max_per_assessment');
            if ($assessment->photos()->count() >= $max) {
                throw new BusinessRuleException(__('imar.errors.too_many_photos', ['max' => $max]), 'photo_uuid');
            }
            $photo = AssessmentPhoto::query()->create([
                'client_uuid' => $meta['photo_uuid'],
                'assessment_id' => $assessment->id,
                'size_bytes' => (int) $meta['size'],
                'received_bytes' => 0,
                'hash' => strtolower($meta['sha256']),
                'mime' => $meta['mime'] ?? 'image/jpeg',
                'lat' => $meta['lat'] ?? null,
                'lng' => $meta['lng'] ?? null,
                'captured_at' => $meta['captured_at'] ?? null,
            ]);
        }
        if ($photo->isComplete()) {
            return ['photo' => $photo, 'result' => 'complete'];
        }
        if ($offset !== $photo->received_bytes) {
            return ['photo' => $photo, 'result' => self::OFFSET_MISMATCH];
        }

        $bytes = (string) file_get_contents($chunk->getRealPath());
        if ($photo->received_bytes + strlen($bytes) > $photo->size_bytes) {
            throw new BusinessRuleException(__('imar.errors.chunk_too_large'), 'chunk');
        }
        if ($photo->received_bytes === 0) {
            $disk->put($photo->partialPath(), $bytes);
        } else {
            file_put_contents($disk->path($photo->partialPath()), $bytes, FILE_APPEND | LOCK_EX);
        }
        $photo->received_bytes += strlen($bytes);

        if ($photo->received_bytes === $photo->size_bytes) {
            $actual = hash_file('sha256', $disk->path($photo->partialPath()));
            if (! hash_equals($photo->hash, $actual)) {
                // Corrupted on the way: start this photo over.
                $disk->delete($photo->partialPath());
                $photo->update(['received_bytes' => 0]);
                throw new BusinessRuleException(__('imar.errors.photo_hash_mismatch'), 'sha256');
            }
            $final = 'photos/'.$photo->assessment_id.'/'.$photo->client_uuid.'.jpg';
            $disk->move($photo->partialPath(), $final);
            $photo->path = $final;
            $photo->completed_at = now();
            $photo->save();

            return ['photo' => $photo, 'result' => 'complete'];
        }
        $photo->save();

        return ['photo' => $photo, 'result' => 'accepted'];
    }
}
