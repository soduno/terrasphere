<?php

declare(strict_types=1);

use TerraSphere\Core\Database\Seeders\LocalContentSeeder;

/*
 * Demo login. Only enable this on an installation that is meant as a public
 * demo: guests are signed in without a password, and content they create is
 * deleted (and the seeded demo content restored) when the demo window expires.
 */
return [
    'enabled' => (bool) env('DEMO_LOGIN', false),

    // A demo window starts at the first demo login after a reset. When it
    // expires, demo sessions are signed out and the content is reset.
    'session_minutes' => (int) env('DEMO_SESSION_MINUTES', 120),

    'users' => [
        'demo-1' => [
            'name' => 'Demo bruger 1',
            'username' => 'demo1',
            'email' => 'demo1@terrasphere.test',
        ],
        'demo-2' => [
            'name' => 'Demo bruger 2',
            'username' => 'demo2',
            'email' => 'demo2@terrasphere.test',
        ],
    ],

    // Seeders that restore the demo content on reset, in order.
    'seeders' => [
        LocalContentSeeder::class,
    ],
];
