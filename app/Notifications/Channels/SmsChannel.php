<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;

class SmsChannel implements NotificationChannelInterface
{
    public function send(User $user, Notification $notification): void
    {
        // Concrete SMS logic (e.g., Twilio API Call)
        Log::debug("Strategy Dispatch [SMS]: Sending to {$user->email}");
    }
}
