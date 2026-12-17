<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\OrderEvent;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    public function event(OrderEvent $event): StreamedResponse
    {
        Gate::authorize('view', $event->order);
        abort_if(! $event->photo_path || ! Storage::disk('local')->exists($event->photo_path), 404);

        return Storage::disk('local')->response($event->photo_path, null, ['Cache-Control' => 'private, max-age=3600']);
    }
}
