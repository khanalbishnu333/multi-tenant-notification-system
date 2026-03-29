<?php

namespace App\Enums;

enum NotificationType: string
{
    case SYSTEM = 'system';
    case EMAIL = 'email';
    case SMS = 'sms';
    case PUSH = 'push';
}
