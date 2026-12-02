<?php

return [

    // Your Airbox API key. A test key sends to the simulator, a live key to your connected channels.
    'key' => env('AIRBOX_API_KEY', env('WHATSAPP_API_KEY')),

    // Another API address, such as a staging one. Empty means the production API.
    'base_url' => env('AIRBOX_BASE_URL'),

];
