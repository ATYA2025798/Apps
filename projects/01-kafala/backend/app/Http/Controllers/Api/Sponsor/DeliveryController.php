<?php

namespace App\Http\Controllers\Api\Sponsor;

use App\Actions\Sharing\CreateShareLink;
use App\Actions\Sharing\RecordShareView;
use App\Enums\DeliveryStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\SponsorDeliveryResource;
use App\Models\Delivery;
use App\Models\Sponsorship;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DeliveryController extends Controller
{
    /** Approved deliveries only (timeline). */
    public function index(Request $request, Sponsorship $sponsorship): AnonymousResourceCollection
    {
        Gate::authorize('view', $sponsorship);
        $deliveries = $sponsorship->deliveries()->with(['video', 'shareLink'])
            ->where('status', DeliveryStatus::Approved)->orderByDesc('delivered_at')
            ->paginate(min(100, $request->integer('per_page', 24)));

        return SponsorDeliveryResource::collection($deliveries);
    }

    /** Streams the delivery video (supports HTTP Range for seeking). */
    public function video(Delivery $delivery): BinaryFileResponse
    {
        Gate::authorize('view', $delivery);
        $video = $delivery->video;
        abort_unless($video && $video->path && Storage::disk('local')->exists($video->path), 404);

        return response()->file(Storage::disk('local')->path($video->path), ['Content-Type' => $video->mime ?? 'video/mp4']);
    }

    /** Called by the app when the sponsor starts the video → first_viewed_at like the public link. */
    public function viewed(Delivery $delivery, CreateShareLink $links, RecordShareView $views): JsonResponse
    {
        Gate::authorize('view', $delivery);
        $link = $delivery->shareLink ?? $links->handle($delivery);
        $link = $views->handle($link);

        return response()->json(['data' => [
            'first_viewed_at' => $link->first_viewed_at?->toIso8601String(),
            'views_count' => $link->views_count,
        ]]);
    }
}
