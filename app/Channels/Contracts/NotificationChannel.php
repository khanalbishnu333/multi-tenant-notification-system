<?php

namespace App\Channels\Contracts;

use App\Models\Notification;

interface NotificationChannel
{
    /**
     * Send the notification.
     */
    public function send(Notification $notification): void;

    /**
     * Check if the channel supports the notification type.
     */
    public function supports(string $type): bool;
}
