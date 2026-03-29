<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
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
            // 'tenant_id'       => $this->tenant_id,
            // 'sender_id'       => $this->sender_id,
            'is_public'       => $this->is_public,
            'recipient_count' => $this->recipientUsers()->count(),
            'channel'         => $this->channel->value,
            'content'         => $this->content,
            'scheduled_at'    => $this->scheduled_at?->toIso8601String(),
            'status'          => $this->status->value,
            'attempts'        => (int) $this->attempts,
            'processed_at'    => $this->processed_at?->diffForHumans(),
            'metadata'        => $this->metadata,
            'created_at'      => $this->created_at?->diffForHumans(),
            // 'updated_at'      => $this->updated_at?->diffForHumans(),
        ];
    }
}
