<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Models\Notification;

interface NotificationChannelInterface
{
    /**
     * Send the notification to the given user.
     *
     * @param  User  $user
     * @param  Notification  $notification
     * @return void
     */
    public function send(User $user, Notification $notification): void;
}
