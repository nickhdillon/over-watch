<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Allowed Custom Schemes
    |--------------------------------------------------------------------------
    |
    | Web and localhost redirects are allowed by the package's defaults, which
    | are merged into this file. Cursor also sends a cursor:// redirect when it
    | registers, and is turned away altogether unless the scheme is listed.
    |
    */

    'custom_schemes' => [
        'cursor',
    ],

];
