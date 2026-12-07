{{-- Android app (Google Play, TWA com.stokito.app, 2026-12-07). Inside the app only: no audience / ad trackers
     and no payment screens or links (Google Play billing rule). sessionStorage keeps it away from the normal browser. --}}
<script>
    (function () {
        try {
            if (new URLSearchParams(location.search).get('source') === 'android'
                || document.referrer.indexOf('android-app://com.stokito.app') === 0) sessionStorage.setItem('stk_android', '1');
            window.stkAndroid = sessionStorage.getItem('stk_android') === '1';
        } catch (e) { window.stkAndroid = false; }
        if (!window.stkAndroid) return;
        var apply = function () {
            document.documentElement.classList.add('stk-android');
            if (location.pathname.indexOf('/abonnement') === 0) location.replace('/dashboard');
        };
        apply();
        document.addEventListener('livewire:navigated', apply);
    })();
</script>
<style>
    .stk-android a[href*="/abonnement"], .stk-android a[href*="#tarifs"], .stk-android a[href*="/payer/"],
    .stk-android #tarifs, .stk-android #stk-cookie { display: none !important; }
</style>
