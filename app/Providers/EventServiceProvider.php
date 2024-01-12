<?php

namespace App\Providers;

use App\Events\ReceivedCartToCartPhotoEvent;
use App\Events\TelegramUpdateEvent;
use App\Listeners\ReceivedCartToCartPhotoListener;
use App\Listeners\TelegramUpdateListener;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
        TelegramUpdateEvent::class => [
            TelegramUpdateListener::class,
        ],
        ReceivedCartToCartPhotoEvent::class => [
            ReceivedCartToCartPhotoListener::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
