<?php

return [
    // The other connections keep the settings of the framework.
    'connections' => [
        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DB_URL'),
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
            // A transaction that reads, then writes, fails at once when another one is writing.
            // This one waits for its turn from the start.
            'transaction_mode' => 'IMMEDIATE',
        ],
    ],
];
