{{-- Google Tag Manager (GA4 + Meta Pixel, 2026-11-28) with consent (2026-11-26). GTM is loaded ONLY after the visitor accepts in the cookie banner
     (CNIL: no audience cookies before consent). Production only. Events pushed with session()->flash('gtm_event', [...]). --}}
<meta name="facebook-domain-verification" content="v5ax3k8fw47h9xkc65535tappixwbv" />
@if (app()->environment('production'))
<script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){ dataLayer.push(arguments); }
    gtag('consent', 'default', { ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: 'denied' });
    @if (is_array(session('gtm_event')))
    window.stkPending = @json(session('gtm_event'));   // pushed after gtm.js so GA4 is ready
    @endif
    // Meta Pixel (dataset « Stokito », 2026-11-29): loaded here, NOT through GTM, and only after « Accepter » (ad_storage granted).
    window.stkLoadMeta = function () {
        if (window.stkMetaLoaded || window.stkAndroid) return;
        window.stkMetaLoaded = true;
        !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
        fbq('init', '1151442737472030');
        fbq('track', 'PageView');
    };
    // Microsoft Clarity (project zu3e8kpzxl, 2026-12-16): heatmaps + session replays of the PUBLIC pages, only after « Accepter ».
    // Skipped inside the app (the page shown right after sign-up carries gtm_event) and in the Android app; form fields are masked.
    window.stkLoadClarity = function () {
        if (window.stkClarityLoaded || window.stkAndroid || window.stkPending) return;
        window.stkClarityLoaded = true;
        (function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src='https://www.clarity.ms/tag/'+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window,document,'clarity','script','zu3e8kpzxl');
    };
    window.stkLoadGtm = function () {
        if (window.stkGtmLoaded || window.stkAndroid) return;
        window.stkGtmLoaded = true;
        document.cookie = 'stk_consent=granted; Max-Age=31536000; path=/; SameSite=Lax; Secure';   // lets the server (Conversions API) know about the consent
        gtag('consent', 'update', { analytics_storage: 'granted', ad_storage: 'granted', ad_user_data: 'granted', ad_personalization: 'granted' });   // the banner covers audience + ads (Meta) since 2026-11-28
        (function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','GTM-53K7JBJH');
        window.stkLoadMeta();
        window.stkLoadClarity();
        if (window.stkPending) {
            var metaEventId = window.stkPending.meta_event_id; delete window.stkPending.meta_event_id;   // not for GA4
            dataLayer.push(window.stkPending);
            if (window.stkPending.event === 'sign_up' && window.fbq) fbq('track', 'CompleteRegistration', {}, metaEventId ? { eventID: metaEventId } : undefined);   // same event_id as the server (Conversions API) = counted once
            window.stkPending = null;
        }
    };
    try { if (localStorage.getItem('stk_consent_v2') === 'granted') window.stkLoadGtm(); } catch (e) {}   // v2 = consent that includes ads: visitors who only agreed to Analytics are asked again
</script>
@endif
