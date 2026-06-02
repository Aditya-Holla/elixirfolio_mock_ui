<?php

return [

    /*
    |--------------------------------------------------------------------------
    | IB Gateway ECS Manager Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the Python ECS Manager service that handles
    | ECS Fargate task lifecycle for IB Gateway containers.
    |
    */

    'fargate_manager_url' => env('IB_ECS_MANAGER_URL', 'http://ib-ecs-manager:8000'),
    'fargate_manager_api_key' => env('IB_ECS_MANAGER_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | WebSocket Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for Laravel Reverb WebSocket server.
    |
    */

    'websocket_url' => env('LARAVEL_WS_URL', 'ws://localhost:8080/ib-gateway'),

    /*
    |--------------------------------------------------------------------------
    | Connection Settings
    |--------------------------------------------------------------------------
    |
    | Settings for IB Gateway connections and timeouts.
    |
    */

    'connection' => [
        'idle_timeout' => (int) env('IB_GATEWAY_IDLE_TIMEOUT', 60), // seconds
        'session_timeout' => (int) env('IB_GATEWAY_SESSION_TIMEOUT', 1800), // 30 minutes
        'session_timeout_minutes' => (int) env('IB_GATEWAY_SESSION_TIMEOUT_MINUTES', 30), // auto-shutdown after N minutes
        'session_timeout_chunk_size' => (int) env('IB_GATEWAY_SESSION_TIMEOUT_CHUNK_SIZE', 10),
        'max_connections_per_user' => (int) env('IB_GATEWAY_MAX_CONNECTIONS_PER_USER', 1),
        'periodic_sync_interval' => (int) env('IB_GATEWAY_PERIODIC_SYNC_INTERVAL', 300), // seconds between auto data syncs
    ],

    /*
    |--------------------------------------------------------------------------
    | Trading Settings
    |--------------------------------------------------------------------------
    |
    | Settings for trading operations.
    |
    */

    'trading' => [
        'default_order_type' => env('IB_GATEWAY_DEFAULT_ORDER_TYPE', 'MARKET'),
        'allow_market_orders' => env('IB_GATEWAY_ALLOW_MARKET_ORDERS', true),
        'allow_limit_orders' => env('IB_GATEWAY_ALLOW_LIMIT_ORDERS', true),
        'max_order_quantity' => (int) env('IB_GATEWAY_MAX_ORDER_QUANTITY', 10000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Redis Configuration
    |--------------------------------------------------------------------------
    |
    | Redis keys and TTL for WebSocket connection state.
    |
    */

    'redis' => [
        'connection_prefix' => 'ibgateway:connection:',
        'request_prefix' => 'ibgateway:request:',
        'ttl' => 7200, // 2 hours
    ],

];
