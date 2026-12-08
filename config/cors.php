<?php

return [

    /*
    | Routes that should send CORS headers.
    | The API has no /api prefix, so allow every path.
    */
    'paths' => ['*'],

    // POST is needed for the public forms (contact, assessment, consultation, career apply).
    'allowed_methods' => ['GET', 'HEAD', 'POST', 'OPTIONS'],

    /*
    | Frontend origins that may call the API from the browser.
    | Set FRONTEND_URL in .env. Several origins: separate them with commas,
    | e.g. FRONTEND_URL=https://example.com,https://www.example.com
    */
    'allowed_origins' => array_values(array_filter(array_map(
        fn ($url) => rtrim(trim($url), '/'),
        explode(',', (string) env('FRONTEND_URL', 'http://localhost:3000'))
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];