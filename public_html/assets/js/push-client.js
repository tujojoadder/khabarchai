(function(){'use strict';
 const configNode=document.getElementById('kc-push-config');if(!configNode)return;const config=JSON.parse(configNode.textContent);
 const enable=document.querySelector('[data-push-enable]'),disable=document.querySelector('[data-push-disable]'),status=document.querySelector('[data-push-status]');
 function tell(text){if(status)status.textContent=text;}
 function controls(on){if(enable)enable.hidden=on;if(disable)disable.hidden=!on;}
 function optedOut(){try{return localStorage.getItem('kc-push-disabled')==='1';}catch(_){return true;}}
 function preference(off){try{localStorage.setItem('kc-push-disabled',off?'1':'0');}catch(_){}}
 if(!config.enabled){if(enable)enable.hidden=true;tell('Push এখন চালু নেই। অ্যাপের বার্তা নিচে দেখতে পাবেন।');return;}
 if(!isSecureContext||!('serviceWorker'in navigator)||!('PushManager'in window)||!('Notification'in window)){if(enable)enable.hidden=true;tell('এই browser-এ push পাওয়া যাচ্ছে না। অ্যাপের ভেতরের বার্তা দেখতে পারবেন।');return;}
 async function save(sub,method){const controller=new AbortController(),timer=setTimeout(()=>controller.abort(),10000);try{const r=await fetch(config.endpoint,{method,credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body:JSON.stringify(method==='DELETE'?{endpoint:sub.endpoint}:sub.toJSON()),signal:controller.signal});if(!r.ok)throw Error('request_failed');}finally{clearTimeout(timer);}}
 function key(value){const raw=atob((value+'='.repeat((4-value.length%4)%4)).replace(/-/g,'+').replace(/_/g,'/'));return Uint8Array.from(raw,c=>c.charCodeAt(0));}
 async function registration(){const r=await navigator.serviceWorker.register('/push-sw.js',{scope:'/'});await navigator.serviceWorker.ready;return r;}
 if(Notification.permission==='denied')tell('Browser settings থেকে notification-এর অনুমতি দিতে হবে।');
 if(Notification.permission==='granted'&&!optedOut())registration().then(r=>r.pushManager.getSubscription()).then(async sub=>{if(sub){await save(sub,'POST');controls(true);tell('এই ডিভাইসে push চালু আছে।');}}).catch(()=>tell('Push সংযোগ যাচাই হয়নি। আবার চেষ্টা করুন।'));
 if(enable)enable.addEventListener('click',async()=>{enable.disabled=true;try{const permission=await Notification.requestPermission();if(permission!=='granted'){tell('অনুমতি দেওয়া হয়নি। অ্যাপের বার্তা নিচে দেখতে পাবেন।');return;}const r=await registration();const sub=await r.pushManager.getSubscription()||await r.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:key(config.publicKey)});await save(sub,'POST');preference(false);controls(true);tell('এই ডিভাইসে push চালু হয়েছে।');}catch(_){tell('Push চালু হয়নি। সংযোগ দেখে আবার চেষ্টা করুন।');}finally{enable.disabled=false;}});
 if(disable)disable.addEventListener('click',async()=>{disable.disabled=true;try{const r=await registration(),sub=await r.pushManager.getSubscription();if(sub){await save(sub,'DELETE');await sub.unsubscribe();}preference(true);controls(false);tell('এই ডিভাইসে push বন্ধ হয়েছে।');}catch(_){tell('Push বন্ধ করা যায়নি। আবার চেষ্টা করুন।');}finally{disable.disabled=false;}});
})();
