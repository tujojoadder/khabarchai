<?php

namespace App\Notifications;

use App\Services\NotificationInboxChannel;
use Illuminate\Notifications\Notification;

class MarketplaceMessage extends Notification
{
    public function __construct(public string $eventKey, public string $title, public string $message, public string $path) {}

    public function via(object $notifiable): array
    {
        return [NotificationInboxChannel::class];
    }
}
