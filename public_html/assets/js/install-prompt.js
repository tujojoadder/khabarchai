(function(){
    'use strict';
    const key='kc-install-dismissed-session';
    let deferred=null,busy=false,dismissed=false;
    try{dismissed=sessionStorage.getItem(key)==='1';}catch(_){}
    const installed=()=>window.matchMedia('(display-mode: standalone)').matches||navigator.standalone===true;
    const ios=/iphone|ipad|ipod/i.test(navigator.userAgent);
    function hide(){const bar=document.getElementById('kc-install-banner');if(bar)bar.hidden=true;}
    function dismiss(){dismissed=true;try{sessionStorage.setItem(key,'1');}catch(_){}hide();}
    function show(){const bar=document.getElementById('kc-install-banner');if(bar&&!dismissed&&!installed()&&(deferred||ios)){bar.hidden=false;if(ios&&!deferred){document.getElementById('kc-install-description').textContent='Share মেনু থেকে Add to Home Screen বেছে নিন।';document.getElementById('kc-install-action').hidden=true;}}}
    window.addEventListener('beforeinstallprompt',function(event){event.preventDefault();deferred=event;show();});
    window.addEventListener('appinstalled',function(){deferred=null;hide();});
    function init(){
        document.getElementById('kc-install-dismiss')?.addEventListener('click',dismiss);
        document.getElementById('kc-install-action')?.addEventListener('click',async function(){
            if(!deferred||busy)return;busy=true;const event=deferred;deferred=null;
            try{await event.prompt();const result=await event.userChoice;if(result.outcome==='dismissed')dismiss();else hide();}catch(_){hide();}finally{busy=false;}
        });
        if('serviceWorker'in navigator&&window.isSecureContext){const prefix=location.pathname.split('/')[1];if(['user','admin','restaurant'].includes(prefix))navigator.serviceWorker.register('/app-install-sw.js',{scope:'/'+prefix}).catch(function(){});}
        show();
    }
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
