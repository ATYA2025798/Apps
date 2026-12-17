<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\TicketPhoto;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/** Private files (photos, signatures) stay on the local disk; served only via signed URLs or to authorised staff. */
class FileController extends Controller
{
    /** Signed, expiring URL (used by the app and the dashboard). */
    public function photo(TicketPhoto $photo): Response
    {
        return $this->serve($photo->path);
    }

    public function signature(Ticket $ticket): Response
    {
        Gate::authorize('view', $ticket);
        abort_if($ticket->signature_path === null, 404);

        return $this->serve($ticket->signature_path);
    }

    private function serve(string $path): Response
    {
        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            // demo seed photos point to files that do not exist → neutral placeholder
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 160"><rect width="120" height="160" rx="12" fill="#E2E8F0"/><rect x="30" y="20" width="60" height="120" rx="10" fill="#334155"/><rect x="36" y="32" width="48" height="92" rx="4" fill="#F8FAFC"/></svg>';

            return response($svg, 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'private, max-age=600']);
        }

        return $disk->response($path, null, ['Cache-Control' => 'private, max-age=600']);
    }
}
