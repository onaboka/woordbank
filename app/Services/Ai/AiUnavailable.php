<?php

namespace App\Services\Ai;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** AI cannot help now. The message is safe to show to the user. */
class AiUnavailable extends RuntimeException
{
    public function __construct(string $message, private readonly int $status = 503)
    {
        parent::__construct($message);
    }

    /** Already logged where it happened. */
    public function report(): bool
    {
        return true;
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], $this->status);
    }
}
