<?php

namespace App\Services\Ai;

use RuntimeException;

/** A technical problem in a driver. Users never see this message. */
class AiException extends RuntimeException
{
    public function __construct(string $message, public readonly bool $canRetry = true)
    {
        parent::__construct($message);
    }
}
