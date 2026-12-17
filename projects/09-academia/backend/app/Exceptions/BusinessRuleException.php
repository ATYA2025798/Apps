<?php

namespace App\Exceptions;

use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Thrown by Actions when a business rule from the spec is violated.
 * Rendered as 422 with the standard error shape {message, errors}.
 */
class BusinessRuleException extends DomainException
{
    public function __construct(string $message, public readonly string $field = 'rule')
    {
        parent::__construct($message);
    }

    public function render(Request $request): ?JsonResponse
    {
        if (! $request->expectsJson()) {
            return null;
        }

        return response()->json([
            'message' => $this->getMessage(),
            'errors' => [$this->field => [$this->getMessage()]],
        ], 422);
    }
}
