<?php

return [

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'admin_notify' => [
        'email' => env('ADMIN_NOTIFY_EMAIL'),
    ],

    'stats' => [
        'token' => env('STATS_TOKEN'),
    ],

    // OpenAI-compatible chat completions endpoint for the post editor's draft assistant
    // (Ollama, LM Studio, a gateway or a hosted API). Off unless both URL and model are set.
    'ai_assist' => [
        'url' => env('AI_ASSIST_URL'),
        'model' => env('AI_ASSIST_MODEL'),
        'key' => env('AI_ASSIST_KEY'),
        'timeout' => (int) env('AI_ASSIST_TIMEOUT', 20),
    ],

    'api' => [
        'key' => env('API_KEY'),
    ],

    // Cloudflare Web Analytics (cookieless). The beacon loads only in production, on public pages,
    // when a token is set: Cloudflare dashboard → Analytics & Logs → Web Analytics → the site's JS snippet.
    'cloudflare_analytics' => [
        'token' => env('CLOUDFLARE_ANALYTICS_TOKEN'),
    ],

    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],

];
