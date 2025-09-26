<?php

return [
    /*
    |--------------------------------------------------------------------------
    | WorkOS SDK Configuration
    |--------------------------------------------------------------------------
    |
    | This file is for configuring the WorkOS SDK
    |
    */

    'api_key' => env('WORKOS_API_KEY'),
    'client_id' => env('WORKOS_CLIENT_ID'),
    'redirect_uri' => env('WORKOS_REDIRECT_URL', 'http://email.test/authenticate'),
];