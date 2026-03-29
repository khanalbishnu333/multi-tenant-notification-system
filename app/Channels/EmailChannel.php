<?php

namespace App\Channels;

use App\Channels\Contracts\NotificationChannel;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;

class EmailChannel implements NotificationChannel
{
    public function send(Notification $notification): void
    {
        Log::info("[EmailChannel] Sending email notification ID: " . $notification->id, [
            'to' => $notification->user->email ?? 'unknown',
            'message' => $notification->message
        ]);
    }

    public function supports(string $type): bool
    {
        return $type === \App\Enums\NotificationType::EMAIL->value;
    }
}
