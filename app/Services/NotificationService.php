<?php

namespace App\Services;

use App\Models\Notification;
use App\Jobs\ProcessNotificationJob;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    public function __construct(
        protected \App\Repositories\Contracts\NotificationRepositoryInterface $noticationRepository,
        protected \App\Services\NotificationEventService $eventService
    ) {}

    public function create(\App\DTOs\NotificationDTO $dto, string $tenantId)
    {
        $notification = $this->noticationRepository->create($dto, $tenantId);

        $this->eventService->record($notification->id, 'queued', [
            'channel'      => $notification->channel->value,
            'sender_id'    => $notification->sender_id,
            'recipient_id' => $notification->recipient_id
        ]);

        $job = new ProcessNotificationJob($notification->id, $tenantId);
        if ($notification->scheduled_at) {
            $job->delay($notification->scheduled_at);
        }
        dispatch($job);

        return $notification;
    }

    public function getRecent(string $tenantId, array $data)
    {
        return $this->noticationRepository->getRecent($tenantId, $data);
    }

    public function getSummary(string $tenantId)
    {
        return $this->noticationRepository->getSummary($tenantId);
    }

    public function findById(string $id, string $tenantId, array $relations = [])
    {
        $notification = $this->noticationRepository->findByUuid($id);

        if (!$notification || (string) $notification->tenant_id !== (string) $tenantId) {
            return null;
        }

        if (!empty($relations)) {
            $notification->load($relations);
        }

        return $notification;
    }

    public function getTimeline(string $id)
    {
        return $this->eventService->getTimeline($id);
    }
}
