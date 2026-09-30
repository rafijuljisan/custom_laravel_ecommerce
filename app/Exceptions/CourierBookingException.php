<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Domain error for courier booking/sync. Renders itself as a JSON response
 * so the mobile app always gets {"message": "..."} with a meaningful status:
 * 409 already booked, 422 not allowed, 502 courier API unreachable.
 */
class CourierBookingException extends RuntimeException
{
    public function __construct(string $message, protected int $status = 422)
    {
        parent::__construct($message);
    }

    public function report(): bool
    {
        // Callers already log the underlying cause; skip default reporting noise.
        return true;
    }

    public function render($request): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], $this->status);
    }
}
