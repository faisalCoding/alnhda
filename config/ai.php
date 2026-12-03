<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default AI Provider
    |--------------------------------------------------------------------------
    |
    | The site speaks to Claude only. The package's other defaults (images,
    | audio, embeddings…) are left as the package ships them: nothing here
    | uses those features.
    |
    */

    'default' => 'anthropic',

    /*
    |--------------------------------------------------------------------------
    | AI Providers
    |--------------------------------------------------------------------------
    |
    | One key, kept in the server's .env and nowhere else. Without it every
    | assistant on the site switches itself off rather than failing loudly:
    | the chat bubble is not drawn, the panel's draft buttons are hidden and
    | incoming requests are saved without a summary.
    |
    | "server-side-fallback" lets the API retry a request on another Claude
    | model when the first declines it, instead of returning nothing.
    |
    */

    'providers' => [
        'anthropic' => [
            'driver' => 'anthropic',
            'key' => env('ANTHROPIC_API_KEY'),
            'url' => env('ANTHROPIC_URL', 'https://api.anthropic.com/v1'),
            'version' => '2026-10-21',
            'anthropic_beta' => 'server-side-fallback-2026-07-01',
            'models' => [
                'text' => [
                    'default' => env('ANTHROPIC_MODEL', 'claude-opus-5-5'),
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | The Site's Assistants
    |--------------------------------------------------------------------------
    |
    | Each can be switched off on its own. The visitor chat is the only one a
    | stranger can reach, so it alone carries a per-visitor allowance.
    |
    */

    'assistants' => [
        'visitor_chat' => [
            'enabled' => (bool) env('AI_VISITOR_CHAT_ENABLED', true),
            'messages_per_hour' => (int) env('AI_VISITOR_CHAT_PER_HOUR', 20),
        ],
        'drafts' => [
            'enabled' => (bool) env('AI_DRAFTS_ENABLED', true),
        ],
        'triage' => [
            'enabled' => (bool) env('AI_TRIAGE_ENABLED', true),
        ],
    ],

];
