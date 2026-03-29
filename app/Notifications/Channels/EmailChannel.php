<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;

class EmailChannel implements NotificationChannelInterface
{
    public function send(User $user, Notification $notification): void
    {
        // Concrete Email logic (e.g., Mail::to($user->email)->send(...))
        Log::debug("Strategy Dispatch [Email]: Sending to {$user->email}");
    }
}
