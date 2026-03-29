<?php

namespace App\Repositories;

use App\DTOs\NotificationDTO;
use App\Models\Notification;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class NotificationRepository implements NotificationRepositoryInterface
{
    private const SUMMARY_CACHE_TTL = 300; // 5 minutes

    public function create(NotificationDTO $dto, string $tenantId): Notification
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($dto, $tenantId) {
            $notification = Notification::create([
                'tenant_id'    => $tenantId,
                'sender_id'    => $dto->sender_id,
                'is_public'    => $dto->is_public,
                'channel'      => $dto->channel,
                'content'      => $dto->content,
                'scheduled_at' => $dto->scheduled_at,
                'metadata'     => $dto->metadata,
                'status'       => \App\Enums\NotificationStatus::PENDING
            ]);

            // If it's a targeted notification (not public), attach specific recipients
            if (!$dto->is_public && !empty($dto->recipient_ids)) {
                $notification->recipientUsers()->attach($dto->recipient_ids);
            }

            $this->invalidateSummaryCache($tenantId);
            return $notification;
        });
    }

    public function findById(string $id): ?Notification
    {
        return Notification::find($id);
    }

    public function findByUuid(string $uuid): ?Notification
    {
        return Notification::whereUuid($uuid)->first();
    }

    public function updateStatus(string $id, string $status, ?string $error = null): void
    {
        $notification = Notification::findOrFail($id);
        $notification->update([
            'status' => $status,
            'processed_at' => $status === \App\Enums\NotificationStatus::SENT->value ? now() : $notification->processed_at
        ]);

        $this->invalidateSummaryCache($notification->tenant_id);
    }

    public function incrementAttempts(string $id): void
    {
        Notification::where('id', $id)->increment('attempts');
    }

    public function getRecent(string $tenantId, array $data): LengthAwarePaginator
    {
        return Notification::where('tenant_id', $tenantId)
            ->filter($data['filters'] ?? [])
            ->latest()
            ->paginate($data['per_page'] ?? 15);
    }

    public function getSummary(string $tenantId): array
    {
        $cacheKey = "summary:{$tenantId}";
        $isCached = Cache::has($cacheKey);

        $data = Cache::remember($cacheKey, self::SUMMARY_CACHE_TTL, function () use ($tenantId) {
            $counts = Notification::where('tenant_id', $tenantId)
                ->selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status');

            return [
                'total'      => $counts->sum(),
                'pending'    => $counts->get(\App\Enums\NotificationStatus::PENDING->value, 0),
                'processing' => $counts->get(\App\Enums\NotificationStatus::PROCESSING->value, 0),
                'sent'       => $counts->get(\App\Enums\NotificationStatus::SENT->value, 0),
                'failed'     => $counts->get(\App\Enums\NotificationStatus::FAILED->value, 0),
            ];
        });

        $data['from_cache'] = $isCached;
        return $data;
    }

    private function invalidateSummaryCache(string $tenantId): void
    {
        Cache::forget("summary:{$tenantId}");
    }
}
