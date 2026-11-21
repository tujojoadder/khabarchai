@if(auth($pushRole === 'user' ? 'web' : 'restaurant')->check())
<script type="application/json" id="kc-push-config">{!! json_encode(['enabled'=>\App\Services\NotificationDelivery::ready(),'publicKey'=>config('push.public_key'),'endpoint'=>route($pushRole.'.push.store')],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
<script src="{{ asset('assets/js/push-client.js') }}?v=20261030" defer></script>
@endif
