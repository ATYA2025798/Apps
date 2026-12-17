<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\Orphan;
use App\Models\OrphanDocument;
use App\Models\Payment;
use App\Models\QuarterlyReport;
use App\Models\Video;
use App\Services\Pdf\ReceiptPdf;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Private files for the dashboard (session auth) — every file passes through a policy check.
 * Videos are served as BinaryFileResponse, which supports HTTP Range (seeking, resume on mobile).
 */
class MediaController extends Controller
{
    public function video(Video $video): BinaryFileResponse
    {
        Gate::authorize('view', $video);

        return $this->file($video->path, $video->mime ?? 'video/mp4');
    }

    public function thumbnail(Video $video): BinaryFileResponse
    {
        Gate::authorize('view', $video);

        return $this->file($video->thumbnail_path, 'image/jpeg');
    }

    public function signature(Delivery $delivery): BinaryFileResponse
    {
        Gate::authorize('view', $delivery);

        return $this->file($delivery->signature_path, 'image/png');
    }

    public function document(OrphanDocument $document): BinaryFileResponse
    {
        Gate::authorize('view', $document->orphan);
        abort_unless(auth()->user()->isStaff(), 403);

        return $this->file($document->file_path, null, $document->original_name);
    }

    public function receipt(Payment $payment, ReceiptPdf $receipts): BinaryFileResponse
    {
        Gate::authorize('view', $payment);

        return $this->file($receipts->path($payment), 'application/pdf', $payment->receipt_number.'.pdf');
    }

    public function report(QuarterlyReport $report): BinaryFileResponse
    {
        Gate::authorize('view', $report);

        return $this->file($report->pdf_path, 'application/pdf', $report->orphan->code.'-'.$report->period.'.pdf');
    }

    /** Signed, time-limited URL (used by the sponsor API and the public share page). Privacy is applied before signing. */
    public function orphanPhoto(Orphan $orphan): BinaryFileResponse
    {
        abort_unless($orphan->photo_path, 404);

        return $this->file($orphan->photo_path, null);
    }

    private function file(?string $path, ?string $mime, ?string $downloadName = null): BinaryFileResponse
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        $headers = ['Cache-Control' => 'private, max-age=3600'];
        if ($mime) {
            $headers['Content-Type'] = $mime;
        }
        $response = response()->file(Storage::disk('local')->path($path), $headers);
        if ($downloadName) {
            $response->setContentDisposition('inline', $downloadName, 'file.pdf');
        }

        return $response;
    }
}
