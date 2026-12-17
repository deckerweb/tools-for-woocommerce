/* Re-evaluate the current WooCommerce cart; no browser storage or tracking cookies. */
(() => {
    'use strict';
    let timer, sequence = 0, controller;
    const refresh = async () => {
        const wrappers = [...document.querySelectorAll('.tfwc-cart-notices')];
        if (!wrappers.length || document.visibilityState === 'hidden') return;
        controller?.abort(); controller = new AbortController(); const current = ++sequence;
        const url = new URL(tfwcCartNoticesView.url,location.href);
        url.searchParams.set('ids',[...new Set(wrappers.map(e=>e.dataset.notice).filter(Boolean))].slice(0,10).join(','));
        try { const ref=new URL(document.referrer); if(ref.hostname!==location.hostname)url.searchParams.set('referrer',ref.hostname); } catch (_) { /* No referring website. */ }
        try {
            const response=await fetch(url,{credentials:'same-origin',cache:'no-store',signal:controller.signal}); if(!response.ok)return;
            const result=await response.json();if(current!==sequence||!result.success)return;
            wrappers.forEach(e=>{const html=e.dataset.notice?result.data.items[e.dataset.notice]||'':result.data[e.dataset.place]||'';if(e.innerHTML!==html)e.innerHTML=html;});
        } catch (_) { /* Native page rendering remains available during a connection interruption. */ }
    };
    const schedule=()=>{clearTimeout(timer);timer=setTimeout(refresh,150);};
    if(window.jQuery)window.jQuery(document.body).on('added_to_cart removed_from_cart updated_wc_div updated_cart_totals updated_checkout wc_fragments_refreshed',schedule);
    if(window.wp?.data){let signature='';window.wp.data.subscribe(()=>{const cart=window.wp.data.select('wc/store/cart')?.getCartData?.();if(!cart)return;const next=JSON.stringify([cart.items?.map(i=>[i.key,i.quantity]),cart.totals,cart.coupons]);if(next!==signature){signature=next;schedule();}});}
    document.addEventListener('visibilitychange',schedule);
    setInterval(schedule,60000);
    schedule();
})();
