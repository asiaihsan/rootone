<?php

// Which websites may call this API from a browser.
// Only the Rootone web app is allowed. Postman, curl and the CLI are not browsers, so CORS does not affect them.
return [

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    // Comma-separated list, for example "http://localhost:3000,https://rootone.example".
    'allowed_origins' => explode(',', env('CORS_ALLOWED_ORIGINS', 'http://localhost:3000')),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
