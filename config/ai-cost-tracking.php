<?php

return [
    'enabled' => env('AI_COST_TRACKING_ENABLED', true),

    'pricing_file' => env('AI_COST_TRACKING_PRICING_FILE', null),

    'broadcast_channel' => env('AI_COST_TRACKING_BROADCAST_CHANNEL', 'global.spend.updated'),

    'user_resolver' => fn () => auth()->id(),

    'layout' => env('AI_COST_TRACKING_LAYOUT', 'components.layouts.app.sidebar'),

    'middleware' => ['web', 'auth'],

    'route_prefix' => 'spend',

    'route_name_prefix' => 'spend.',

    'poll_interval' => (int) env('AI_COST_TRACKING_POLL_INTERVAL', 30),
];
