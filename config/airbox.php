<?php

return [

    // Your Airbox API key. A test key sends to the simulator, a live key to your connected channels.
    'key' => env('AIRBOX_API_KEY', env('WHATSAPP_API_KEY')),

    // Your Airbox account key, starting with `abx_acct_`. Only the `AirboxAccount` facade uses it. Empty means it is off.
    'account_key' => env('AIRBOX_ACCOUNT_KEY'),

    // Another API address, such as a staging one. Empty means the production API.
    'base_url' => env('AIRBOX_BASE_URL'),

    'webhook' => [

        // The signing secret of your webhook, starting with `whsec_`. Without it every event is refused.
        'secret' => env('AIRBOX_WEBHOOK_SECRET'),

        // Where the app receives events, as `POST /{path}` named `airbox.webhook`. Empty turns the route off.
        'path' => env('AIRBOX_WEBHOOK_PATH', 'airbox/webhook'),

        // How many seconds a signed event may differ from now, in either direction.
        'tolerance' => 300,

    ],

];
