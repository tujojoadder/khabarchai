<?php

namespace App\Services;

use App\Models\PushSubscription;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class WebPushTransport implements PushTransport
{
    public function __construct(private array $clientOptions = []) {}

    public function send(PushSubscription $subscription, array $payload, int $ttl): array
    {
        $client = new WebPush(['VAPID' => ['subject' => config('push.subject'), 'publicKey' => config('push.public_key'), 'privateKey' => config('push.private_key')]], [], 5, array_merge(['allow_redirects' => false, 'connect_timeout' => 3], $this->clientOptions));
        $report = $client->sendOneNotification(Subscription::create(['endpoint' => $subscription->endpoint, 'keys' => ['p256dh' => $subscription->public_key, 'auth' => $subscription->auth_token], 'contentEncoding' => 'aes128gcm']), json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), ['TTL' => max(1, min(3600, $ttl))]);
        $code = $report->getResponse()?->getStatusCode();
        if ($report->isSuccess()) {
            return ['status' => 'sent'];
        }
        if (in_array($code, [404, 410], true)) {
            return ['status' => 'expired', 'error' => 'subscription_expired'];
        }
        $retryAfter = $report->getResponse()?->getHeaderLine('Retry-After') ?? '';
        $delay = ctype_digit($retryAfter) ? (int) $retryAfter : max(0, (int) (strtotime($retryAfter) ?: 0) - time());

        return ['status' => $code === null || $code === 429 || $code >= 500 ? 'retry' : 'failed', 'error' => 'http_'.($code ?? 'network'), 'retry_after' => min(86400,$delay)];
    }
}
