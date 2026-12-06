<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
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

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
    ],

    'research' => [
        'user_agent' => env('RESEARCH_USER_AGENT', 'AIBuildsMyWebsiteResearch/1.0 (+https://example.invalid)'),
        'nominatim_enabled' => filter_var(env('RESEARCH_NOMINATIM_ENABLED', true), FILTER_VALIDATE_BOOL),
        'wikidata_enabled' => filter_var(env('RESEARCH_WIKIDATA_ENABLED', true), FILTER_VALIDATE_BOOL),
        'wikipedia_enabled' => filter_var(env('RESEARCH_WIKIPEDIA_ENABLED', true), FILTER_VALIDATE_BOOL),
        'gemini_search_enabled' => filter_var(env('RESEARCH_GEMINI_SEARCH_ENABLED', true), FILTER_VALIDATE_BOOL),
        'max_crawl_subpages' => (int) env('RESEARCH_MAX_CRAWL_SUBPAGES', 3),
    ],

];
