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

    'google_translate' => [
        'api_key' => env('GOOGLE_TRANSLATE_API_KEY'),
    ],

    /*
     * Google sign-in (Socialite). Leaving the id or secret unset disables the
     * feature: the buttons disappear and the routes 404, so a half-configured
     * deployment shows no dead button rather than a Google error page.
     */
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', env('APP_URL') . '/auth/google/callback'),
    ],

    /*
     * Google Analytics 4, loaded directly with gtag.js (not through Tag Manager,
     * so a page view is never counted twice). Leaving the id unset turns the tag
     * off, which keeps local and test runs out of the production reports.
     */
    'google_analytics' => [
        'measurement_id' => env('GA_MEASUREMENT_ID'),
    ],

    /* Store pages of the mobile app. A store left unset shows as "coming soon". */
    'mobile_app' => [
        'app_store' => env('APP_STORE_URL'),
        'google_play' => env('GOOGLE_PLAY_URL'),
    ],

];
