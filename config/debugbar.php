<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Show the debugbar
    |--------------------------------------------------------------------------
    |
    | DEBUGBAR_ENABLED decides when it is set. Otherwise APP_DEBUG does.
    |
    */
    'enabled' => env('DEBUGBAR_ENABLED', env('APP_DEBUG', false)),
];
