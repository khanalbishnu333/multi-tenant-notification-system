<?php

namespace App\Services;

use App\Models\NotificationEvent;
use Illuminate\Support\Facades\Log;

class NotificationEventService
{
    public function record(string $notificationId, string $event, array $metadata = []): void
    {
        try {
            NotificationEvent::create([
                'notification_id' => $notificationId,
                'event'           => $event,
                'metadata'        => $metadata,
                'occurred_at'     => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning("Failed to record notification event: {$notificationId} - {$event}", [
                'error' => $e->getMessage()
            ]);
        }
    }

    // Get the lifecycle timeline for a notification.
    public function getTimeline(string $notificationId): \Illuminate\Support\Collection
    {
        return NotificationEvent::whereHas('notification', function ($query) use ($notificationId) {
            $query->where('uuid', $notificationId);
        })
            ->orderBy('occurred_at', 'asc')
            ->get();
    }
}
