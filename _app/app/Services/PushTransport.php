<?php

namespace App\Services;

use App\Models\PushSubscription;

interface PushTransport
{
    public function send(PushSubscription $subscription, array $payload, int $ttl): array;
}
