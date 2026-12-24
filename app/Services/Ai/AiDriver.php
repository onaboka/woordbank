<?php

namespace App\Services\Ai;

interface AiDriver
{
    /**
     * Sends one request and returns the decoded answer. The caller validates it.
     *
     * @return array<string, mixed>
     *
     * @throws AiException
     */
    public function answer(AiRequest $request): array;
}
