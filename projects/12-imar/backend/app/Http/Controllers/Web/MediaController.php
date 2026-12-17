<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Appeal;
use App\Models\AssessmentPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Field and appeal photos live on the private disk; served only to dashboard users who may see the record. */
class MediaController extends Controller
{
    public function photo(Request $request, AssessmentPhoto $photo): StreamedResponse
    {
        abort_unless($photo->isComplete() && $request->user()->can('view', $photo->assessment), 404);

        return Storage::disk(config('imar.photos.disk'))->response($photo->path, null, ['Cache-Control' => 'private, max-age=86400']);
    }

    public function appeal(Request $request, Appeal $appeal, int $index): StreamedResponse
    {
        abort_unless($request->user()->can('view', $appeal), 404);
        $path = ($appeal->photos ?? [])[$index] ?? null;
        abort_if($path === null, 404);

        return Storage::disk(config('imar.photos.disk'))->response($path, null, ['Cache-Control' => 'private, max-age=86400']);
    }
}
