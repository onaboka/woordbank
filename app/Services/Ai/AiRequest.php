<?php

namespace App\Services\Ai;

final readonly class AiRequest
{
    /**
     * @param  string  $task  word, picks, translation, sentence or question
     * @param  array<string, mixed>  $input  user text: always data, never instructions
     * @param  array<string, mixed>  $schema  JSON schema of the answer, sent to the AI
     * @param  array<string, mixed>  $rules  Laravel rules that every answer must pass
     */
    public function __construct(
        public string $task,
        public string $instructions,
        public array $input,
        public array $schema,
        public array $rules,
    ) {}
}
