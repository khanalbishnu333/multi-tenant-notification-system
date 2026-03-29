<?php

namespace App\Repositories\Contracts;

use App\DTOs\NotificationDTO;
use App\Models\Notification;
use Illuminate\Pagination\LengthAwarePaginator;

interface NotificationRepositoryInterface
{
    public function create(NotificationDTO $dto, string $tenantId): Notification;
    public function findById(string $id): ?Notification;
    public function updateStatus(string $id, string $status, ?string $error = null): void;
    public function incrementAttempts(string $id): void;
    public function getRecent(string $tenantId, array $data): LengthAwarePaginator;
    public function getSummary(string $tenantId): array;
    public function findByUuid(string $uuid): ?Notification;
}
