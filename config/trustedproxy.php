<?php

return [

    /*
    | The proxies whose X-Forwarded-* headers are trusted, separated by commas.
    | Use "*" only when the app cannot be reached without going through one.
    */
    'proxies' => env('TRUSTED_PROXIES'),

];
