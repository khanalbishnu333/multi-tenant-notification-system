<?php

namespace App\Channels;

use App\Channels\Contracts\NotificationChannel;
use App\Models\Notification;
use App\Enums\NotificationType;
use Illuminate\Support\Facades\Log;

class PushChannel implements NotificationChannel
{
    /**
     * Send notification via Push.
     *
     * @param Notification $notification
     * @return void
     */
    public function send(Notification $notification): void
    {
        // Integration with push service (e.g., Firebase, OneSignal)
        Log::info("[PushChannel] Dispatching Push notification to ID: {$notification->id}", [
            'user_id' => $notification->user_id,
            'title' => 'New Notification',
            'body' => $notification->message
        ]);

        // Mocking behavior
    }

    /**
     * Determine if the channel supports the notification type.
     *
     * @param string $type
     * @return bool
     */
    public function supports(string $type): bool
    {
        return $type === NotificationType::PUSH->value;
    }
}
