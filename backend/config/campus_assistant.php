<?php

return [
    'enabled' => env('CAMPUS_ASSISTANT_AI_ENABLED', false),
    'provider' => env('CAMPUS_ASSISTANT_AI_PROVIDER', 'anthropic'),
    'model' => env('CAMPUS_ASSISTANT_AI_MODEL', 'claude-haiku-5-5'),
    'timeout' => (int) env('CAMPUS_ASSISTANT_AI_TIMEOUT', 5),
    'anthropic_key' => env('CAMPUS_ASSISTANT_ANTHROPIC_KEY'),
];
