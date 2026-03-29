<?php

namespace App\Jobs;

use App\Models\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;
    public int $maxExceptions = 3;

    public function __construct(public $id, public $tenantId) {}

    public function handle(
        \App\Repositories\Contracts\NotificationRepositoryInterface $repository,
        \App\Services\NotificationEventService $eventService,
    ) {
        $notification = $repository->findById($this->id);

        if (!$notification || $notification->status === \App\Enums\NotificationStatus::SENT) {
            return;
        }

        $repository->updateStatus($this->id, \App\Enums\NotificationStatus::PROCESSING->value);
        $repository->incrementAttempts($this->id);

        $eventService->record($this->id, 'processing', [
            'attempt'   => $this->attempts(),
            'is_public' => $notification->is_public
        ]);

        Log::info("[Queue] Processing Notification #{$this->id}", [
            'channel'   => $notification->channel->value,
            'is_public' => $notification->is_public,
            'recipients' => $notification->is_public ? 'all' : $notification->recipientUsers()->count()
        ]);

        try {
            $channelManager = app(\App\Notifications\Channels\ChannelManager::class);
            $channel = $channelManager->resolve($notification->channel);

            if ($notification->is_public) {
                // For public alerts, we process all users in the tenant
                \App\Models\User::where('tenant_id', $this->tenantId)->chunk(100, function ($users) use ($notification, $channel) {
                    foreach ($users as $user) {
                        $channel->send($user, $notification);

                        $notification->recipientUsers()->syncWithoutDetaching([$user->id => ['status' => 'sent', 'processed_at' => now()]]);
                    }
                });
            } else {
                foreach ($notification->recipientUsers as $user) {
                    $channel->send($user, $notification);

                    $notification->recipientUsers()->updateExistingPivot($user->id, [
                        'status' => 'sent',
                        'processed_at' => now()
                    ]);
                }
            }

            $repository->updateStatus($this->id, \App\Enums\NotificationStatus::SENT->value);
            Log::info("[Queue] Notification Sent Successfully: #{$this->id}");

            $eventService->record($this->id, 'sent');
            \App\Events\NotificationSent::dispatch($notification);
        } catch (Throwable $e) {
            Log::warning("[Queue] Notification Failed (Attempt {$this->attempts()}): " . $e->getMessage());

            $eventService->record($this->id, 'retrying', [
                'error' => $e->getMessage(),
                'attempt' => $this->attempts()
            ]);

            if ($this->attempts() < $this->tries) {
                $repository->updateStatus($this->id, \App\Enums\NotificationStatus::RETRYING->value);
            }

            if ($this->attempts() >= $this->tries) {
                $this->failed($e);
            }

            throw $e;
        }
    }

    public function failed(Throwable $exception): void
    {
        $repository = app(\App\Repositories\Contracts\NotificationRepositoryInterface::class);
        $eventService = app(\App\Services\NotificationEventService::class);

        $repository->updateStatus($this->id, \App\Enums\NotificationStatus::FAILED->value, $exception->getMessage());

        $eventService->record($this->id, 'failed_permanently', [
            'error' => $exception->getMessage()
        ]);

        $notification = $repository->findById($this->id);
        if ($notification) {
            \App\Events\NotificationFailed::dispatch($notification, $exception->getMessage());
        }

        Log::error("Notification permanently failed: {$this->id}", [
            'error' => $exception->getMessage()
        ]);
    }

    /**
     * Calculate the backoff times for retries.
     *
     * @return array
     */
    public function backoff(): array
    {
        return [30, 60, 120, 300, 600];
    }
}
