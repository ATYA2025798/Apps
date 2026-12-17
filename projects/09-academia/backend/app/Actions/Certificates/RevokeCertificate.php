<?php

namespace App\Actions\Certificates;

use App\Exceptions\BusinessRuleException;
use App\Models\Certificate;

/** Revoke a certificate: the public verify page then shows "ملغاة" with the date. */
class RevokeCertificate
{
    public function handle(Certificate $certificate, string $reason): Certificate
    {
        if ($certificate->isRevoked()) {
            throw new BusinessRuleException(__('academia.certificate.already_revoked'), 'certificate');
        }
        $reason = trim($reason);
        if ($reason === '') {
            throw new BusinessRuleException(__('academia.certificate.reason_required'), 'reason');
        }
        $certificate->update(['revoked_at' => now(), 'revoke_reason' => $reason]);

        return $certificate;
    }
}
