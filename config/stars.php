<?php

return [
    'profile_limits' => [
        'per_user' => (int) env('STAR_MAX_PROFILES_PER_USER', 50),
        'total' => (int) env('STAR_MAX_PROFILES_TOTAL', 10_000),
    ],

    'image_limits' => [
        'per_user_bytes' => (int) env('STAR_MAX_IMAGE_BYTES_PER_USER', 50 * 1024 * 1024),
        'total_bytes' => (int) env('STAR_MAX_IMAGE_BYTES_TOTAL', 1024 * 1024 * 1024),
    ],

    'history_limits' => [
        'per_user_bytes' => (int) env('STAR_MAX_HISTORY_BYTES_PER_USER', 16 * 1024 * 1024),
        'total_bytes' => (int) env('STAR_MAX_HISTORY_BYTES_TOTAL', 256 * 1024 * 1024),
    ],

    'mutation_rate_limits' => [
        'per_user' => (int) env('STAR_MUTATIONS_PER_MINUTE_PER_USER', 10),
        'per_ip' => (int) env('STAR_MUTATIONS_PER_MINUTE_PER_IP', 30),
    ],

    'sitemap' => [
        'cache_seconds' => 3600,
        'rate_limit_per_minute' => 10,
    ],
];
