<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Rebuild the large dataset
    |--------------------------------------------------------------------------
    |
    | BigOrderSeeder returns early when its rows are already present, so that
    | booting the stack reseeds nothing. Setting this truncates the orders and
    | order_lines tables first and rebuilds them. `make seed-big` sets it; the
    | boot sequence in compose.yaml deliberately does not.
    |
    | It lives here rather than being read from the environment at the point of
    | use because config files are the only place env() is allowed — see the
    | 'no debug output or raw env reads in shipped code' arch test.
    |
    */

    'big_fresh' => (bool) env('BIG_SEED_FRESH', false),

];
