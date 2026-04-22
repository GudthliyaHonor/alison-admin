<?php

namespace App\Providers;

use App\Support\ModuleRegistry;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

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
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        $this->registerModuleEvents();
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }

    protected function registerModuleEvents(): void
    {
        foreach (ModuleRegistry::all() as $module) {
            $eventsFile = $module['events'] ?? null;
            if (! $eventsFile) {
                continue;
            }

            $mapping = require $eventsFile;
            if (! is_array($mapping)) {
                continue;
            }

            foreach ($mapping as $event => $listeners) {
                foreach ((array) $listeners as $listener) {
                    Event::listen($event, $listener);
                }
            }
        }
    }
}
