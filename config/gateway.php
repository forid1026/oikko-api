<?php

return [
    /*
    | Secret shared with the Nuxt server (NUXT_GATEWAY_KEY). When set, every /v1 request must carry it in the
    | X-Gateway-Key header, so only your own website (through its server) can use the API.
    | Leave empty to keep the API open (local development).
    */
    'key' => env('API_GATEWAY_KEY'),

    // /v1 addresses that a visitor's browser opens directly , so they cannot carry the key
    'open_paths' => [],

    // Cloudflare Turnstile secret. When set, public forms must send a valid "turnstile_token".
    'turnstile_secret' => env('TURNSTILE_SECRET'),
];
