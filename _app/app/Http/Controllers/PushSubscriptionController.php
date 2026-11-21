<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\NotificationDelivery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PushSubscriptionController extends Controller
{
    private function actor(Request $r): array
    {
        $role = $r->route('pushRole');
        abort_unless(in_array($role, ['user', 'restaurant'], true), 404);
        $actor = $r->user($role === 'user' ? 'web' : 'restaurant');
        abort_unless($actor && ! $actor->is_blocked && ($role !== 'restaurant' || $actor->status === 'approved'), 403);

        return [$role, $actor];
    }

    public function store(Request $r)
    {
        [$role,$actor] = $this->actor($r);
        abort_unless(NotificationDelivery::ready(), 503, 'Push configuration is not ready.');
        $data = $r->validate(['endpoint' => ['required', 'string', 'max:2000'], 'keys' => ['required', 'array:p256dh,auth'], 'keys.p256dh' => ['required', 'string', 'max:100'], 'keys.auth' => ['required', 'string', 'max:30']]);
        $url = parse_url($data['endpoint']);
        $host = strtolower($url['host'] ?? '');
        $allowed = in_array($host, ['fcm.googleapis.com', 'updates.push.services.mozilla.com'], true) || str_ends_with($host, '.push.services.mozilla.com') || str_ends_with($host, '.push.apple.com') || str_ends_with($host, '.notify.windows.com') || $host === 'web.push.apple.com';
        abort_unless($allowed && ($url['scheme'] ?? '') === 'https' && (! isset($url['port']) || $url['port'] === 443) && ! isset($url['user']) && ! isset($url['pass']) && ! isset($url['fragment']), 422, 'Unsupported push endpoint.');
        $decode = fn ($v) => base64_decode(strtr($v, '-_', '+/'), true);
        $key = $decode($data['keys']['p256dh']);
        $auth = $decode($data['keys']['auth']);
        abort_unless($key !== false && strlen($key) === 65 && ord($key[0]) === 4 && $auth !== false && strlen($auth) === 16, 422, 'Invalid subscription keys.');
        DB::transaction(function () use ($role, $actor, $data) {
            $hash = hash('sha256', $data['endpoint']);
            $existing = PushSubscription::where('endpoint_hash', $hash)->lockForUpdate()->first();
            if ($existing && ($existing->role !== $role || (int) $existing->actor_id !== (int) $actor->id)) {
                abort_unless(hash_equals($existing->auth_token, $data['keys']['auth']) && hash_equals($existing->public_key, $data['keys']['p256dh']), 403);
            }
            $model = $role === 'user' ? User::class : Restaurant::class;
            $model::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            if (! $existing || $existing->role !== $role || (int)$existing->actor_id !== (int)$actor->id) {
                abort_if(PushSubscription::where('role', $role)->where('actor_id', $actor->id)->count() >= 5, 422, 'At most five devices are supported.');
            }
            if ($existing && ($existing->role !== $role || (int) $existing->actor_id !== (int) $actor->id)) {
                DB::table('push_deliveries')->where('subscription_id', $existing->id)->delete();
                $existing->created_at = now();
            }
            ($existing ?? new PushSubscription)->fill(['role' => $role, 'actor_id' => $actor->id, 'auth_version'=>hash('sha256',$actor->getAuthPassword()), 'endpoint_hash' => $hash, 'endpoint' => $data['endpoint'], 'public_key' => $data['keys']['p256dh'], 'auth_token' => $data['keys']['auth']])->save();
        }, 3);
        $r->session()->put('push_endpoint_hash.'.$role, hash('sha256', $data['endpoint']));

        return response()->json(['message' => 'এই ডিভাইসে push চালু হয়েছে।']);
    }

    public function destroy(Request $r)
    {
        [$role,$actor] = $this->actor($r);
        $data = $r->validate(['endpoint' => ['required', 'string', 'max:2000']]);
        PushSubscription::where('role', $role)->where('actor_id', $actor->id)->where('endpoint_hash', hash('sha256',$data['endpoint']))->delete();

        return response()->json(['message' => 'এই ডিভাইসে push বন্ধ হয়েছে।']);
    }
}
