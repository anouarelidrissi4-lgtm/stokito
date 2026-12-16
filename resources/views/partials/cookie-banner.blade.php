{{-- Cookie banner (2026-11-26): Accepter / Refuser with the same weight. The choice is kept in localStorage (stk_consent).
     "Gérer les cookies" in the footer calls stkConsent.open(). Needs partials.analytics in <head>. --}}
@if (app()->environment('production'))
@php
    $loc = app()->getLocale();
    $t = [
        'fr' => ['Nous aimerions mesurer l’audience du site (Google Analytics, Microsoft Clarity) et l’efficacité de nos publicités (Meta : Facebook, Instagram). Rien n’est déposé sans votre accord.', 'En savoir plus', 'Refuser', 'Accepter'],
        'ar' => ['نود قياس عدد زوار الموقع (Google Analytics وMicrosoft Clarity) وفعالية إعلاناتنا (Meta: فيسبوك، إنستغرام). لا شيء يُحفظ دون موافقتكم.', 'اعرف المزيد', 'رفض', 'قبول'],
        'en' => ['We would like to measure the site audience (Google Analytics, Microsoft Clarity) and how well our ads work (Meta: Facebook, Instagram). Nothing is stored without your consent.', 'Learn more', 'Refuse', 'Accept'],
    ][$loc] ?? null;
    $t ??= ['Nous aimerions mesurer l’audience du site (Google Analytics, Microsoft Clarity) et l’efficacité de nos publicités (Meta : Facebook, Instagram). Rien n’est déposé sans votre accord.', 'En savoir plus', 'Refuser', 'Accepter'];
@endphp
@if (! empty($compact))
<div id="stk-cookie" hidden role="dialog" aria-live="polite" aria-label="Cookies" style="position:fixed;z-index:60;left:8px;right:8px;bottom:8px;max-width:420px;margin-left:auto;background:#fff;color:#27272a;border:1px solid #e4e4e7;border-radius:12px;padding:10px 12px;box-shadow:0 10px 30px rgba(0,0,0,.25)">
    <p style="font-size:12px;line-height:1.4">Mesure d’audience (Google, Microsoft) et de nos publicités (Meta), seulement avec votre accord. <a href="{{ route('legal.privacy') }}#cookies" style="text-decoration:underline;font-weight:600">En savoir plus</a></p>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:8px">
        <button type="button" onclick="stkConsent.set('denied')" style="height:36px;border-radius:8px;border:1px solid #a1a1aa;background:#fff;color:#18181b;font-weight:600;font-size:13px">Refuser</button>
        <button type="button" onclick="stkConsent.set('granted')" style="height:36px;border-radius:8px;border:1px solid #18181b;background:#18181b;color:#fff;font-weight:600;font-size:13px">Accepter</button>
    </div>
</div>
@else
<div id="stk-cookie" hidden role="dialog" aria-live="polite" aria-label="Cookies" class="fixed z-[60] bottom-3 inset-x-3 sm:inset-x-auto sm:end-4 sm:bottom-4 sm:max-w-sm rounded-xl border border-zinc-200 bg-white p-4 text-zinc-800 shadow-2xl">
    <p class="text-sm leading-relaxed">{{ $t[0] }} <a href="{{ route('legal.privacy') }}#cookies" class="font-semibold text-zinc-900 underline decoration-[#ffcc00] decoration-2 underline-offset-2">{{ $t[1] }}</a></p>
    <div class="mt-3 grid grid-cols-2 gap-2">
        <button type="button" onclick="stkConsent.set('denied')" class="h-10 rounded-lg border border-zinc-300 bg-white text-sm font-semibold text-zinc-900 hover:border-zinc-900">{{ $t[2] }}</button>
        <button type="button" onclick="stkConsent.set('granted')" class="h-10 rounded-lg border border-zinc-900 bg-zinc-900 text-sm font-semibold text-white hover:bg-zinc-700">{{ $t[3] }}</button>
    </div>
</div>
@endif
<script>
    window.stkConsent = {
        get: function () { try { return localStorage.getItem('stk_consent_v2'); } catch (e) { return null; } },
        set: function (v) {
            try { localStorage.setItem('stk_consent_v2', v); } catch (e) {}
            document.getElementById('stk-cookie').hidden = true;
            if (v !== 'granted') document.cookie = 'stk_consent=; Max-Age=0; path=/';   // read by the server for the Conversions API
            if (v === 'granted') { window.stkLoadGtm && window.stkLoadGtm(); return; }
            if (window.gtag) gtag('consent', 'update', { analytics_storage: 'denied', ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied' });
            document.cookie.split(';').forEach(function (c) {            // remove Google Analytics and Meta cookies already set
                var n = c.split('=')[0].trim();
                if (/^(_ga|_fbp|_fbc|_clck|_clsk)/.test(n)) ['', '.' + location.hostname.replace(/^www\./, '')].forEach(function (d) {
                    document.cookie = n + '=; Max-Age=0; path=/' + (d ? '; domain=' + d : '');
                });
            });
        },
        open: function () { document.getElementById('stk-cookie').hidden = false; }
    };
    if (!window.stkConsent.get()) document.getElementById('stk-cookie').hidden = false;
</script>
@endif
