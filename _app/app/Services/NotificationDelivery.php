<?php

namespace App\Services;

use App\Models\FoodListing;
use App\Models\Order;
use App\Models\PushSubscription;
use App\Models\Restaurant;
use App\Models\User;
use App\Notifications\MarketplaceMessage;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class NotificationDelivery
{
    public function __construct(private PushTransport $transport) {}

    public static function ready(): bool
    {
        return (bool) config('push.enabled') && filled(config('push.public_key')) && filled(config('push.private_key')) && filled(config('push.subject'));
    }

    public function discoverListings(): void
    {
        foreach (FoodListing::whereNull('notification_announced_at')->where('is_draft', false)->where('status', 'active')->where('remaining_quantity', '>', 0)->whereDate('pickup_date', '>=', today())->whereHas('restaurant',fn($q)=>$q->where('status','approved')->where('is_blocked',false)->whereNull('restaurants.deleted_at'))->orderBy('id')->limit(10)->get() as $listing) {
            DB::transaction(function () use ($listing) {
                $food = FoodListing::lockForUpdate()->find($listing->id);
                if (! $food || $food->notification_announced_at || $food->is_draft || $food->status !== 'active') {
                    return;
                }
                $shop = Restaurant::whereKey($food->restaurant_id)->where('status', 'approved')->where('is_blocked', false)->first();
                if (! $shop) {
                    return;
                }
                DB::table('notification_campaigns')->insertOrIgnore(['event_key' => 'listing-'.$food->id, 'audience' => 'followers', 'restaurant_id' => $shop->id, 'listing_id' => $food->id, 'title' => Str::limit($shop->name.' নতুন খাবার দিয়েছে', 110, ''), 'message' => Str::limit($food->name.' — খাবার ও পিকআপের বিস্তারিত দেখুন।', 400, ''), 'action_path' => '/user/shop/'.rawurlencode($shop->user_name), 'max_recipient_id' => (int) User::max('id'), 'expires_at' => now()->addDay(), 'created_at' => now(), 'updated_at' => now()]);
                $food->forceFill(['notification_announced_at' => now()])->save();
            }, 3);
        }
    }

    public function fanout(): void
    {
        foreach (DB::table('notification_campaigns')->whereNull('finished_at')->orderBy('id')->limit(5)->pluck('id') as $id) {
            DB::transaction(function () use ($id) {
                $c = DB::table('notification_campaigns')->where('id', $id)->lockForUpdate()->first();
                if (! $c || $c->finished_at) {
                    return;
                }
                if (now()->greaterThanOrEqualTo($c->expires_at) || ! $this->listingStillAvailable($c)) {
                    DB::table('notification_campaigns')->where('id', $id)->update(['finished_at' => now(), 'updated_at' => now()]);

                    return;
                }
                $model = $c->audience === 'restaurants' ? Restaurant::class : User::class;
                $query = $model::where('id', '>', $c->last_recipient_id)->where('id', '<=', $c->max_recipient_id)->where('is_blocked', false)->where(function ($q) use ($c) {
                    $q->where('created_at', '<=', $c->created_at)->orWhereNull('created_at');
                });
                if ($model === Restaurant::class) {
                    $query->where('status', 'approved');
                }
                if ($c->audience === 'followers') {
                    $query->whereHas('followedRestaurants', fn ($q) => $q->where('restaurants.id', $c->restaurant_id)->where('restaurant_followers.created_at', '<=', $c->created_at));
                }
                $people = $query->orderBy('id')->limit(100)->get();
                foreach ($people as $person) {
                    $person->notify(new MarketplaceMessage('campaign-'.$id.'-'.$person->id, $c->title, $c->message, $c->action_path ?: ($model === Restaurant::class ? '/restaurant/notification' : '/user/notifications')));
                }
                DB::table('notification_campaigns')->where('id', $id)->update(['last_recipient_id' => $people->last()?->id ?? $c->last_recipient_id, 'inbox_count' => $c->inbox_count + $people->count(), 'finished_at' => $people->count() < 100 ? now() : null, 'updated_at' => now()]);
            }, 3);
        }
    }

    private function listingStillAvailable(object $campaign): bool
    {
        if (! $campaign->listing_id) {
            return true;
        }
        $f = FoodListing::whereKey($campaign->listing_id)->where('is_draft', false)->where('status', 'active')->where('remaining_quantity', '>', 0)->first();
        if (! $f || ! Restaurant::whereKey($campaign->restaurant_id)->where('status', 'approved')->where('is_blocked', false)->exists()) {
            return false;
        }

        return now()->lessThan(Carbon::parse($f->pickup_date->toDateString().' '.$f->pickup_end_time, config('app.timezone')));
    }

    public function preparePush(): void
    {
        foreach (['restaurant', 'user'] as $role) {
            $table = $role === 'user' ? 'user_notifications' : 'restaurant_notifications';
            $fk = $role === 'user' ? 'user_id' : 'restaurant_id';
            $inbox=DB::table($table)->whereNull('push_processed_at');
            if($role==='restaurant')$inbox->orderByRaw("CASE WHEN type='new_order' THEN 0 ELSE 1 END");
            foreach ($inbox->orderBy('id')->limit(200)->pluck('id') as $id) {
                DB::transaction(function () use ($table, $fk, $role, $id) {
                    $n = DB::table($table)->where('id', $id)->lockForUpdate()->first();
                    if (! $n || $n->push_processed_at) {
                        return;
                    }
                    $campaign = null;
                    $supported = false;
                    $path = $n->action_path ?: ($role === 'user' ? '/user/notifications' : '/restaurant/notification');
                    $ttl = now()->addDay();
                    if (preg_match('/^campaign-(\d+)-/', $n->event_key, $m)) {
                        $campaign = DB::table('notification_campaigns')->find($m[1]);
                        $supported = $campaign && $this->listingStillAvailable($campaign);
                        $ttl = $campaign ? Carbon::parse($campaign->expires_at) : $ttl;
                    } elseif ($role === 'restaurant' && preg_match('/^order-paid-(\d+)$/', $n->event_key, $m)) {
                        $supported = Order::whereKey($m[1])->where('restaurant_id', $n->$fk)->where('payment_status', 'paid')->where('status', 'confirmed')->exists();
                        $path = '/restaurant/orders';
                        $ttl = Carbon::parse($n->created_at)->addHour();
                    }
                    if ($supported && now()->lessThan($ttl)) {
                        foreach (PushSubscription::where('role', $role)->where('actor_id', $n->$fk)->where('created_at', '<=', $n->created_at)->limit(5)->get() as $sub) {
                            DB::table('push_deliveries')->insertOrIgnore(['subscription_id' => $sub->id, 'source_role' => $role, 'source_id' => $id, 'priority' => $role === 'restaurant' && str_starts_with($n->event_key, 'order-paid-') ? 0 : 10, 'payload' => json_encode(['title' => $n->title, 'body' => $n->message, 'url' => $path, 'tag' => 'kc-'.$role.'-'.$id], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'status' => 'pending', 'available_at' => now(), 'expires_at' => $ttl, 'created_at' => now(), 'updated_at' => now()]);
                        }
                    }
                    DB::table($table)->where('id', $id)->update(['push_processed_at' => now()]);
                }, 3);
            }
        }
    }

    public function sendPending(int $limit = 20, int $seconds = 35): int
    {
        DB::table('push_deliveries')->where('status', 'pending')->where('expires_at', '<=', now())->limit(1000)->update(['status' => 'skipped', 'last_error' => 'expired', 'updated_at' => now()]);
        if (! self::ready()) {
            return 0;
        }
        $start = microtime(true);
        $count = 0;
        while ($count < $limit && microtime(true) - $start < $seconds) {
            $row = DB::transaction(function () {
                $r = DB::table('push_deliveries')->where(function ($q) {
                    $q->where(function ($q) {
                        $q->where('status', 'pending')->where('available_at', '<=', now());
                    })->orWhere(function ($q) {
                        $q->where('status', 'sending')->where('lease_until', '<=', now());
                    });
                })->orderBy('priority')->orderBy('id')->lockForUpdate()->first();
                if (! $r) {
                    return null;
                }
                $r->lease_token = (string) Str::uuid();
                $r->attempts++;
                DB::table('push_deliveries')->where('id', $r->id)->update(['status' => 'sending', 'lease_token' => $r->lease_token, 'lease_until' => now()->addMinutes(2), 'attempts' => $r->attempts, 'updated_at' => now()]);

                return $r;
            }, 3);
            if (! $row) {
                break;
            }
            $count++;
            $sub = PushSubscription::find($row->subscription_id);
            $owner=$sub?($sub->role==='user'?User::whereKey($sub->actor_id)->where('is_blocked',false)->first():Restaurant::whereKey($sub->actor_id)->where('is_blocked',false)->where('status','approved')->first()):null;
            if($owner&&!hash_equals((string)$sub->auth_version,hash('sha256',$owner->getAuthPassword()))){$sub->delete();continue;}
            $alive=(bool)$owner;
            $table = $row->source_role === 'user' ? 'user_notifications' : 'restaurant_notifications';
            $n = DB::table($table)->find($row->source_id);
            $fk = $row->source_role === 'user' ? 'user_id' : 'restaurant_id';
            $valid = $alive && $n && $sub->role === $row->source_role && (int) $sub->actor_id === (int) $n->$fk;
            if ($valid && $row->source_role === 'restaurant' && preg_match('/^order-paid-(\d+)$/', $n->event_key, $orderMatch)) {
                $valid = Order::whereKey($orderMatch[1])->where('restaurant_id', $sub->actor_id)->where('payment_status', 'paid')->where('status', 'confirmed')->exists();
            }
            if ($valid && preg_match('/^campaign-(\d+)-/', $n->event_key, $m)) {
                $c = DB::table('notification_campaigns')->find($m[1]);
                $valid = $c && $this->listingStillAvailable($c);
                if ($valid && $c->audience === 'followers') {
                    $valid = DB::table('restaurant_followers')->where('user_id', $sub->actor_id)->where('restaurant_id', $c->restaurant_id)->exists();
                }
            }
            if ($valid && $sub->role === 'restaurant' && ($n->type ?? '') === 'new_order') {
                $prefs = Restaurant::find($sub->actor_id)?->notification_preferences;
                $valid = ($prefs['new_order'] ?? true) !== false;
            }
            if (! $valid || now()->greaterThanOrEqualTo($row->expires_at)) {
                $result = ['status' => 'skipped', 'error' => 'expired_or_recipient_unavailable'];
            } elseif ($row->attempts > 5) {
                $result = ['status' => 'failed', 'error' => 'attempt_limit'];
            } else {
                try {
                    $result = $this->transport->send($sub, json_decode($row->payload, true, 512, JSON_THROW_ON_ERROR), max(1, (int) now()->diffInSeconds(Carbon::parse($row->expires_at), false)));
                } catch (\Throwable $e) {
                    Log::warning('Push transport failed', ['delivery_id' => $row->id, 'exception' => get_class($e)]);
                    $result = ['status' => 'retry', 'error' => 'transport_error'];
                }
            }
            if ($result['status'] === 'expired') {
                $sub?->delete();

                continue;
            }
            $status = $result['status'];
            if ($status === 'retry') {
                $status = $row->attempts >= 5 ? 'failed' : 'pending';
            }
            $data = ['status' => $status, 'lease_until' => null, 'lease_token' => null, 'last_error' => $result['error'] ?? null, 'updated_at' => now()];
            if ($status === 'sent') {
                $data['accepted_at'] = now();
            }
            if ($status === 'pending') {
                $data['available_at'] = now()->addSeconds(max([60, 300, 900, 3600, 3600][min(4,$row->attempts - 1)],(int) ($result['retry_after'] ?? 0)));
            }
            DB::table('push_deliveries')->where('id',$row->id)->where('lease_token',$row->lease_token)->update($data);
        }

        return $count;
    }
}
