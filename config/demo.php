<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo mode
    |--------------------------------------------------------------------------
    |
    | On a public demo, visitors share the seeded accounts. Sign-ups, account
    | changes and image uploads are turned off, so that nobody can lock the
    | next visitor out or publish pictures there.
    |
    */

    'enabled' => (bool) env('DEMO_MODE', false),

    'password' => 'demo-password',

    'accounts' => [
        'editor' => 'editor@example.com',
        'contributor' => 'contributor@example.com',
    ],

];
