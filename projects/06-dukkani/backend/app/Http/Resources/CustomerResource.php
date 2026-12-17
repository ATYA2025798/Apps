<?php

namespace App\Http\Resources;

use App\Models\Customer;
use App\Support\Statement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Customer */
class CustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $balance = $this->balanceMinor();
        $limit = $this->credit_limit_minor;

        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'name' => $this->name,
            'phone' => $this->phone,
            'balance_minor' => $balance,
            'credit_limit_minor' => $limit,
            'available_credit_minor' => $limit === null ? null : max(0, $limit - $balance),
            'statement_url' => $this->statementUrl(),
            'whatsapp_url' => Statement::whatsappUrl($this->resource),
            'deleted' => $this->deleted_at !== null,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
