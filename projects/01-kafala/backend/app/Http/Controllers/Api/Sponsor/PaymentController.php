<?php

namespace App\Http\Controllers\Api\Sponsor;

use App\Http\Controllers\Controller;
use App\Http\Resources\SponsorPaymentResource;
use App\Models\Payment;
use App\Services\Pdf\ReceiptPdf;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PaymentController extends Controller
{
    use Concerns;

    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'updated_since' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        // Query through the relation (not getQuery()): the raw builder selects * over the sponsorships join,
        // so sponsorships.id overwrote payments.id and receipt_url pointed at another payment.
        $payments = $this->sponsor($request)->payments()
            ->when($data['updated_since'] ?? null, fn ($q, $since) => $q->where('payments.updated_at', '>', $since))
            ->orderByDesc('period_month')->orderByDesc('payments.id')
            ->paginate($data['per_page'] ?? 50);

        return SponsorPaymentResource::collection($payments);
    }

    public function receipt(Payment $payment, ReceiptPdf $receipts): BinaryFileResponse
    {
        Gate::authorize('view', $payment);

        return response()->file(Storage::disk('local')->path($receipts->path($payment)), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$payment->receipt_number.'.pdf"',
        ]);
    }
}
