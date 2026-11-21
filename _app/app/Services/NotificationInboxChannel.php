<?php

namespace App\Services;

use App\Models\Restaurant;
use App\Notifications\MarketplaceMessage;
use Illuminate\Support\Facades\DB;

class NotificationInboxChannel
{
    public function send(object $notifiable, MarketplaceMessage $notification): void
    {
        $restaurant = $notifiable instanceof Restaurant;
        $data = [($restaurant ? 'restaurant_id' : 'user_id') => $notifiable->id, 'event_key' => $notification->eventKey, 'title' => $notification->title, 'message' => $notification->message, 'action_path' => $notification->path, 'created_at' => now(), 'updated_at' => now()];
        if ($restaurant) {
            $data['type'] = 'system';
        }
        DB::table($restaurant ? 'restaurant_notifications' : 'user_notifications')->insertOrIgnore($data);
    }
}
