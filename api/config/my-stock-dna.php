<?php

use App\Enums\EngineVersionCode;

return [
    'resources' => [
        'per_page' => 20,
    ],

    'optimize' => [
        'optimize_base_url' => env('OPTIMIZE_BASE_URL'),
        'darwin_5_base_url' => env('DARWIN_5_BASE_URL'),
        'optimize_referer' => env('OPTIMIZE_REFERER'),
        'environment' => env('ENVIRONMENT'),
        'playwright_secret' => env('PLAYWRIGHT_SECRET'),
        'report_base_url' => env('REPORT_BASE_URL')
    ],

    'darwin_portfolio_entity_secret' => env('DARWIN_PORTFOLIO_ENTITY_SECRET'),
    'player_secret' => env('PLAYER_SECRET'),
    'report_secret' => env('REPORT_SECRET'),
    'platform_secret' => env('PLATFORM_SECRET'),
    'default_user_group' => array_values(array_filter(explode(',', env('DEFAULT_USER_GROUP', '')))),

    'default_subscriptions' => collect(explode(',', env('DEFAULT_SUBSCRIPTIONS', '')))->filter()->map(function ($entry) {
        [$player_id, $player_type] = explode(':', $entry, 2);
        return ['player_id' => $player_id, 'player_type' => $player_type];
    })->toArray(),

    'development_route' => [
        'is_enabled' => env('DEVELOPMENT_ROUTES_ENABLED', false),
        'request_per_minute' => env('DEVELOPMENT_ROUTES_REQUEST_PER_MINUTE', 1),
    ],

    'darwin_engine_urls' => [
        EngineVersionCode::VERSION_4->value => env('OPTIMIZE_BASE_URL'),
        EngineVersionCode::VERSION_5->value => env('DARWIN_5_BASE_URL')
    ],

    'optimize_details' => [
        'base_url' => env('OPTIMIZE_DETAIL_URL')
    ],

    'horizon_admins' => explode(',', env('HORIZON_ADMINS', '')),
    'telescope_admins' => explode(',', env('TELESCOPE_ADMINS', '')),

    'allocations_report_email' => [
        'carbon_copy' => env('ALLOCATION_REPORT_EMAIL_CARBON_COPY', 'sholla@mystockdna.com')
    ],
];
