<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationEventResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->uuid,
            'notification_id' => $this->notification->uuid,
            'event'           => $this->event,
            'metadata'        => $this->metadata,
            'occurred_at'     => $this->occurred_at?->diffForHumans(),
        ];
    }
}
