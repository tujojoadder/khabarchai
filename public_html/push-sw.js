'use strict';
// Retire the former push-only worker when an existing installation updates it.
self.addEventListener('install',()=>self.skipWaiting());
self.addEventListener('activate',event=>event.waitUntil((async()=>{const subscription=await self.registration.pushManager.getSubscription();if(subscription)await subscription.unsubscribe();const notifications=await self.registration.getNotifications();notifications.forEach(notification=>notification.close());await self.registration.unregister();})()));
