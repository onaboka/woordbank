<?php

return [

    'ai' => [
        // "fake" gives predictable demo answers. "anthropic" uses the real API.
        'driver' => env('AI_DRIVER', 'fake'),
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL') ?: 'claude-haiku-5-5',
        'timeout' => 20,
        'requests_per_minute' => 30,
    ],

];
