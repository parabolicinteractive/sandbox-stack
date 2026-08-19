<?php

namespace App\Providers;

use App\Application\Listeners\QueueOrderConfirmation;
use App\Domain\Orders\Events\OrderPlaced;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Event wiring lives here, explicitly, instead of relying on
        // auto-discovery: our listeners sit in App\Application\Listeners
        // (outside the default app/Listeners scan path), and one greppable
        // line per event answers "what reacts to this?" without tooling.
        Event::listen(OrderPlaced::class, QueueOrderConfirmation::class);
    }
}
