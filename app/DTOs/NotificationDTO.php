<?php

namespace App\DTOs;

use App\Enums\NotificationType;

readonly class NotificationDTO
{
    /**
     * Create a new NotificationDTO instance.
     *
     * @param int $sender_id
     * @param string $recipient
     * @param string $content
     * @param NotificationType $channel
     * @param int|null $recipient_id
     * @param array $metadata
     */
    public function __construct(
        public int $sender_id,
        public string $content,
        public NotificationType $channel = NotificationType::EMAIL,
        public bool $is_public = false,
        public array $recipient_ids = [],
        public array $metadata = [],
        public ?string $scheduled_at = null
    ) {}

    public static function fromRequest(array $data): self
    {
        $isPublic = (bool) ($data['is_public'] ?? false);

        // If is_public is true, we don't care about IDs.
        // Otherwise, collect from both recipient_id and recipient_ids.
        $recipientIds = [];
        if (!$isPublic) {
            if (isset($data['recipient_id'])) {
                $recipientIds[] = $data['recipient_id'];
            }
            if (isset($data['recipient_ids']) && is_array($data['recipient_ids'])) {
                $recipientIds = array_merge($recipientIds, $data['recipient_ids']);
            }
        }

        return new self(
            sender_id: (int) ($data['sender_id'] ?? 0),
            content: $data['content'] ?? $data['message'] ?? '',
            channel: NotificationType::tryFrom($data['channel'] ?? $data['type'] ?? 'email') ?? NotificationType::EMAIL,
            is_public: $isPublic,
            recipient_ids: array_unique(array_filter($recipientIds)),
            metadata: $data['metadata'] ?? [],
            scheduled_at: $data['scheduled_at'] ?? null
        );
    }

    /**
     * Convert the DTO to an array.
     *
     * @return array
     */
    public function toArray(): array
    {
        return [
            'sender_id'    => $this->sender_id,
            'is_public'    => $this->is_public,
            'recipient_ids' => $this->recipient_ids,
            'content'      => $this->content,
            'channel'      => $this->channel->value,
            'metadata'     => $this->metadata,
            'scheduled_at' => $this->scheduled_at,
        ];
    }
}
