<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'openai' => [
        'key' => env('OPENAI_API_KEY'),
        'organization' => env('OPENAI_ORGANIZATION'),
    ],

    'crawler' => [
        'endpoint' => env('CRAWLER_ENDPOINT', 'http://stratagemai_scrapy:5001/crawler/start'),
        'status_endpoint' => env('CRAWLER_STATUS_ENDPOINT', 'http://stratagemai_scrapy:8000/crawler/status'),
        'health_endpoint' => env('CRAWLER_HEALTH_ENDPOINT', 'http://stratagemai_scrapy:8000/health'),
    ],

    'crawler_api' => [
        'url' => env('CRAWLER_API_URL', 'http://localhost:5001'),
        'crawl_url' => env('CRAWLER_CRAWL_API_URL', 'http://localhost:5002'),
        'key' => env('CRAWLER_API_KEY', 'your-secret-api-key-change-this'),
        'secret' => env('CRAWLER_API_SECRET', 'your-secret-api-secret-change-this'),
        'bearer_token' => env('CRAWLER_API_BEARER_TOKEN', 'your-bearer-token-change-this'),
        'cache_duration' => env('CRAWLER_API_CACHE_DURATION', 30),
        'crawler_path' => env('CRAWLER_PATH', '/Users/mbutuhescarter/Code/projects/StratagemAI/stratagem-crawler-v3.1'),
    ],

    'browsershot' => [
        'node_path' => env('BROWSERSHOT_NODE_PATH', '/opt/homebrew/bin/node'),
        'npm_path' => env('BROWSERSHOT_NPM_PATH', '/opt/homebrew/bin/npm'),
        'timeout' => env('BROWSERSHOT_TIMEOUT', 120),
        'cache' => env('BROWSERSHOT_CACHE', true),
    ],
];