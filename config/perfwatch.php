<?php

return [

    /*
    | Which frontend draws the pages: auto, blade, livewire, inertia, filament or none.
    | "auto" picks the first of these that is installed: Filament, Inertia, Livewire, Blade.
    | "none" adds no pages; the client, Blade components and Livewire components still work.
    */
    'ui' => env('PERFWATCH_UI', 'auto'),

    /*
    | The PerfWatch installs to read from. Add more to show several on one page.
    | Tokens are made in PerfWatch under API access, and start with "pwi_".
    | Never put a token in this file: keep it in .env.
    */
    'default' => 'main',

    'servers' => [
        'main' => [
            'label' => env('PERFWATCH_LABEL', 'PerfWatch'),
            'url' => env('PERFWATCH_URL'),
            'token' => env('PERFWATCH_TOKEN'),
            // Plain http sends the token unencrypted. Only for a private network.
            'allow_http' => env('PERFWATCH_ALLOW_HTTP', false),
        ],
    ],

    // Seconds.
    'timeout' => 10,
    'connect_timeout' => 3,

    'cache' => [
        // A store from config/cache.php, or null for the default one.
        'store' => env('PERFWATCH_CACHE_STORE'),
        // How long figures are reused before asking PerfWatch again, in seconds.
        'ttl' => 300,
        // How long the last known figures can stand in while PerfWatch can't be reached, in seconds. 0 turns this off.
        'keep' => 86400,
        // How long to leave PerfWatch alone after it couldn't be reached, in seconds.
        'retry_after' => 30,
    ],

    /*
    | The pages. They stay closed to everyone until you define the "viewPerfWatch" gate.
    | Filament uses its panel's address and middleware instead of these.
    */
    'path' => 'perfwatch',
    'domain' => null,
    'middleware' => ['web', 'auth'],

    // The period shown first: 24h, 7d, 28d or 90d.
    'range' => '28d',

    // Blade and Livewire pages extend this view. To use your own, it needs a "content" section.
    'layout' => 'perfwatch::layout',

    // auto follows the visitor's system, class follows a "dark" class on a parent element; or light or dark.
    'theme' => 'auto',

];
