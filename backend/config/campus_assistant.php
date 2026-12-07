<?php

return [
    'enabled' => env('CAMPUS_ASSISTANT_AI_ENABLED', false),
    'provider' => env('CAMPUS_ASSISTANT_AI_PROVIDER', 'gemini'),
    'model' => env('CAMPUS_ASSISTANT_AI_MODEL'),
    'timeout' => (int) env('CAMPUS_ASSISTANT_AI_TIMEOUT', 5),
    'daily_limit' => (int) env('CAMPUS_ASSISTANT_AI_DAILY_LIMIT', 100),
    'gemini_key' => env('CAMPUS_ASSISTANT_GEMINI_KEY'),
    'anthropic_key' => env('CAMPUS_ASSISTANT_ANTHROPIC_KEY'),
];
