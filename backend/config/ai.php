<?php

return [
    'provider' => env('AI_PROVIDER', 'mock'),
    'model' => env('AI_MODEL', 'rezella-safe-mock-v1'),
    'api_key' => env('AI_API_KEY'),
    'base_url' => env('AI_BASE_URL', 'https://api.openai.com/v1'),
    'timeout_seconds' => (int) env('AI_TIMEOUT_SECONDS', 20),
    'max_input_chars' => (int) env('AI_MAX_INPUT_CHARS', 1000),
    'max_output_tokens' => (int) env('AI_MAX_OUTPUT_TOKENS', 400),
    'max_daily_cost_usd' => (float) env('AI_MAX_DAILY_COST_USD', 10.0),
    'quota_timezone' => env('AI_QUOTA_TIMEZONE', 'Asia/Jakarta'),
];
