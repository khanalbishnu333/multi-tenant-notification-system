<?php

namespace App\Channels;

use App\Channels\Contracts\NotificationChannel;
use App\Models\Notification;
use App\Enums\NotificationType;
use Illuminate\Support\Facades\Log;

class SmsChannel implements NotificationChannel
{
    /**
     * Send notification via SMS.
     *
     * @param Notification $notification
     * @return void
     */
    public function send(Notification $notification): void
    {
        // Integration with SMS provider (e.g. Twilio)
        Log::info("[SmsChannel] Dispatching SMS to ID: {$notification->id}", [
            'to' => $notification->user->phone ?? 'unknown',
            'message_length' => strlen($notification->message)
        ]);

        // Mocking successful delivery
        // For production, we'd handle error cases and throw exceptions for the job to retry
    }

    /**
     * Determine if the channel supports the notification type.
     *
     * @param string $type
     * @return bool
     */
    public function supports(string $type): bool
    {
        return $type === NotificationType::SMS->value;
    }
}
