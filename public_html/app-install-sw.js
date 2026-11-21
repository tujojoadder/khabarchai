'use strict';
// Installation only; no offline cache, push or interception of account/payment requests.
self.addEventListener('install',()=>self.skipWaiting());
self.addEventListener('activate',event=>event.waitUntil(self.clients.claim()));
