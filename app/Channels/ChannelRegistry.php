<?php

namespace App\Channels;

use App\Channels\Contracts\NotificationChannel;
use InvalidArgumentException;

class ChannelRegistry
{
    /** @var NotificationChannel[] */
    private array $channels;

    public function __construct(array $channels)
    {
        $this->channels = $channels;
    }

    /**
     * Resolve the channel for the given type.
     */
    public function resolve(string $type): NotificationChannel
    {
        foreach ($this->channels as $channel) {
            if ($channel->supports($type)) {
                return $channel;
            }
        }

        throw new InvalidArgumentException("No channel registered for type: {$type}");
    }
}
