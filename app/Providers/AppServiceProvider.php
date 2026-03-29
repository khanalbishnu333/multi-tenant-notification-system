<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            \App\Repositories\Contracts\NotificationRepositoryInterface::class,
            \App\Repositories\NotificationRepository::class
        );

        $this->app->singleton(\App\Channels\ChannelRegistry::class, function ($app) {
            return new \App\Channels\ChannelRegistry([
                $app->make(\App\Channels\EmailChannel::class),
                $app->make(\App\Channels\SmsChannel::class),
                $app->make(\App\Channels\PushChannel::class),
                new class implements \App\Channels\Contracts\NotificationChannel {
                    public function send(\App\Models\Notification $notification): void
                    {
                        \Illuminate\Support\Facades\Log::info("[SystemChannel] Logged system notification ID: " . $notification->id);
                    }
                    public function supports(string $type): bool
                    {
                        return $type === \App\Enums\NotificationType::SYSTEM->value;
                    }
                }
            ]);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
