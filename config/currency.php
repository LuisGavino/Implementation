<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Currency
    |--------------------------------------------------------------------------
    |
    | Single source of truth for the currency displayed across the app.
    | Amounts stored in the database are never converted; this only controls
    | how they are labelled and formatted. See App\Support\Currency.
    |
    */

    'name' => env('APP_CURRENCY_NAME', 'Philippine Peso'),
    'code' => env('APP_CURRENCY_CODE', 'PHP'),
    'symbol' => env('APP_CURRENCY_SYMBOL', '₱'),
    'decimals' => 2,
];
