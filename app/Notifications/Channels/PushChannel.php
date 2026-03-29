<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;

class PushChannel implements NotificationChannelInterface
{
    public function send(User $user, Notification $notification): void
    {
        // Concrete Push logic (e.g., Firebase FCM Call)
        Log::debug("Strategy Dispatch [PUSH]: Sending to {$user->id}");
    }
}
