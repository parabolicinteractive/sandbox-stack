<?php

use App\Training\NPlusOne04\SlowOrdersController;
use App\Training\StateLeak06\WhoAmIController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Training Routes
|--------------------------------------------------------------------------
|
| Required from routes/api.php INSIDE the api group, so everything here is
| already prefixed with /api and wrapped in the stateless api middleware.
| Delete this file together with app/Training when the exercises retire;
| the conditional require in routes/api.php disappears silently with it.
|
| The require_once below exists because Training directories are numbered
| (04NPlusOne) and PHP forbids namespace segments that start with a digit,
| so composer's PSR-4 autoloader cannot see these classes. Production code
| never does this — it is the price of keeping the exercise ordering
| visible in the directory listing, paid only inside the throwaway tree.
|
*/

require_once __DIR__.'/../app/Training/04NPlusOne/SlowOrdersController.php';
require_once __DIR__.'/../app/Training/06StateLeak/CustomerContext.php';
require_once __DIR__.'/../app/Training/06StateLeak/WhoAmIController.php';

// Exercise 04: a correct, well-shaped, slow endpoint. Open Debugbar's
// query panel on it, or run `make exercise N=04` to see the count.
Route::get('/training/slow-orders', SlowOrdersController::class);

// Exercise 06: echoes the caller's identity back. Correct once, wrong the
// second time a different caller hits the same worker.
Route::get('/training/whoami', WhoAmIController::class);
