<?php

namespace App\Notifications\Channels;

use App\Enums\NotificationType;
use InvalidArgumentException;

class ChannelManager
{
    protected array $channels = [
        'email' => EmailChannel::class,
        'sms'   => SmsChannel::class,
        'push'  => PushChannel::class,
    ];

    /**
     * Resolve a channel instance for the given notification.
     *
     * @param  string|NotificationType  $type
     * @return NotificationChannelInterface
     */
    public function resolve(string|NotificationType $type): NotificationChannelInterface
    {
        $key = $type instanceof NotificationType ? $type->value : $type;

        if (!isset($this->channels[$key])) {
            throw new InvalidArgumentException("Unsupported notification channel: {$key}");
        }

        return app($this->channels[$key]);
    }

    /**
     * Extend the manager with a custom channel. Useful for future-proofing.
     */
    public function extend(string $key, string $class)
    {
        $this->channels[$key] = $class;
        return $this;
    }
}
