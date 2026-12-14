{{-- shared footer: landing page + blog (compact, grouped links since 2026-12-07; folded on phones). --}}
@php
    $wa = 'https://wa.me/212676035777';
    $home = url('/');
    $latest = \App\Models\BlogPost::published()->latest('published_at')->take(3)->get(['title', 'slug']);
    $groups = [
        'logiciel' => [__('Logiciel'), [
            [route('seo.logiciel-gratuit'), __('Logiciel de gestion de stock gratuit')],
            [route('seo.logiciel-inventaire'), __('Logiciel d’inventaire gratuit')],
            [route('seo.logiciel-devis-facture'), __('Logiciel devis facture gratuit')],
            [route('seo.caisse'), __('Logiciel de caisse gratuit')],
            [route('seo.scanner-facture'), __('Scanner de factures fournisseurs')],
            [route('seo.facturation-auto-entrepreneur'), __('Facturation auto-entrepreneur')],
            [route('seo.facturation-btp'), __('Facturation BTP')],
            [route('seo.devis-bl-stock'), __('Comparatif devis, BL et stock')],
            [route('seo.factur-x'), __('Facture électronique Factur-X')],
            [route('seo.annuaire-efacture'), __('Annuaire de la facturation électronique')],
            [route('seo.efacture-micro'), __('Facture électronique en micro-entreprise')],
        ]],
        'documents' => [__('Factures et bons'), [
            [route('seo.generateur-facture'), __('Créer une facture PDF')],
            [route('seo.generateur-facture-maroc'), __('Facture Maroc PDF')],
            [route('seo.generateur-facture-maroc-ar'), 'نموذج فاتورة المغرب'],
            [route('seo.pro-forma'), __('Facture pro forma')],
            [route('seo.facture-avoir'), __('Facture d’avoir')],
            [route('seo.facture-acompte'), __('Facture d’acompte')],
            [route('seo.bon-de-commande'), __('Modèle de bon de commande')],
            [route('seo.bon-de-livraison'), __('Modèle de bon de livraison')],
        ]],
        'outils' => [__('Outils gratuits'), [
            [route('seo.code-barre'), __('Générateur de code barre gratuit')],
            [route('seo.etiquette-code-barre'), __('Étiquette code barre')],
            [route('seo.scanner-code-barre'), __('Scanner code barre en ligne')],
            [route('seo.code-barre-pays'), __('Code barre pays')],
            [route('seo.calcul-marge'), __('Calcul de marge')],
            [route('seo.calcul-ht-ttc'), __('Calcul HT TTC')],
            [route('seo.stock-securite'), __('Calcul du stock de sécurité')],
            [route('seo.inventaire'), __('Inventaire de stock')],
            [route('seo.cump'), __('Calcul du CUMP')],
            [route('seo.remplir-cheque'), __('Remplir un chèque')],
            [route('seo.quittance'), __('Quittance de loyer')],
            [route('seo.relance'), __('Relance facture impayée')],
            [route('seo.seuil'), __('Calcul du seuil de rentabilité')],
            [route('seo.modele-devis'), __('Modèle de devis')],
            [route('seo.prix-revient'), __('Calcul du prix de revient')],
            [route('seo.stock-excel'), __('Gestion de stock Excel')],
        ]],
    ];
@endphp
<footer class="bg-[#0b0b0b] text-zinc-400 text-sm">
    <div class="max-w-6xl mx-auto px-5 sm:px-6">

        <div class="flex flex-col gap-5 border-b border-white/10 py-8 md:flex-row md:items-center md:justify-between">
            <div>
                <a href="{{ $home }}" class="inline-flex items-center gap-2.5 text-white">
                    <span class="grid place-items-center w-8 h-8 rounded-md bg-[#ffcc00] text-zinc-900"><x-sp-icon name="cube" class="w-5 h-5" /></span>
                    <span class="text-lg font-bold">Stokito</span>
                </a>
                <p class="mt-2 max-w-md">{{ __('Logiciel de gestion de stock, de devis et de facturation en ligne pour les PME.') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-x-5 gap-y-3">
                <a href="{{ route('register') }}" class="inline-flex h-10 items-center rounded-md bg-[#ffcc00] px-4 font-semibold text-zinc-900 hover:bg-[#ffd633]">{{ __('Créer un compte gratuit') }}</a>
                <a href="{{ route('demo.login') }}" rel="nofollow" class="text-white hover:underline">{{ __('Tester la démo') }}</a>
                <a href="{{ route('login') }}" class="text-white hover:underline">{{ __('Se connecter') }}</a>
            </div>
        </div>

        <nav class="grid md:grid-cols-3 md:gap-8 md:py-8">
            @foreach ($groups as $key => [$title, $links])
                <div class="border-b border-white/10 md:border-0">
                    <input type="checkbox" id="pied-{{ $key }}" class="peer sr-only md:hidden">
                    <label for="pied-{{ $key }}" class="flex cursor-pointer items-center justify-between py-3.5 font-semibold text-white md:cursor-default md:py-0">
                        {{ $title }} <span class="text-zinc-500 md:hidden" aria-hidden="true">+</span>
                    </label>
                    <ul class="hidden space-y-2 pb-4 peer-checked:block md:mt-3 md:block md:pb-0">
                        @foreach ($links as [$url, $label])
                            <li><a href="{{ $url }}" class="hover:text-white">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        @if ($latest->isNotEmpty())
            <div class="border-white/10 py-6 md:border-t">
                <div class="flex items-center justify-between gap-4">
                    <p class="font-semibold text-white">{{ __('Derniers articles') }}</p>
                    <a href="{{ route('blog.index') }}" class="text-[#ffcc00] hover:underline">{{ __('Tous les articles du blog') }}</a>
                </div>
                <ul class="mt-3 grid gap-2 md:grid-cols-3 md:gap-8">
                    @foreach ($latest as $p)
                        <li class="truncate"><a href="{{ route('blog.show', $p->slug) }}" title="{{ $p->title }}" class="hover:text-white">{{ $p->title }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="flex flex-col gap-3 border-t border-white/10 py-6 md:flex-row md:items-center md:justify-between">
            <p class="flex flex-wrap gap-x-4 gap-y-2">
                <span class="text-zinc-500">{{ __('Guide PDF') }}</span>
                <a href="/docs/guide-stokito-fr.pdf" target="_blank" rel="noopener" class="hover:text-white">Français</a>
                <a href="/docs/guide-stokito-ar.pdf" target="_blank" rel="noopener" class="hover:text-white">العربية</a>
                <a href="/docs/guide-stokito-en.pdf" target="_blank" rel="noopener" class="hover:text-white">English</a>
            </p>
            <p class="flex flex-wrap gap-x-4 gap-y-2">
                <a href="{{ $wa }}" target="_blank" rel="noopener" class="text-white hover:underline" dir="ltr">WhatsApp +212 676 035 777</a>
                <a href="https://www.facebook.com/stokitoapp" target="_blank" rel="noopener me" class="hover:text-white">Facebook</a>
                <a href="https://www.instagram.com/sto.kito/" target="_blank" rel="noopener me" class="hover:text-white">Instagram</a>
                <a href="https://www.youtube.com/@sto-kito" target="_blank" rel="noopener me" class="hover:text-white">YouTube</a>
                <a href="https://www.g2.com/products/stokito/reviews" target="_blank" rel="noopener me" class="hover:text-white">G2</a>
            </p>
        </div>

        <div class="flex flex-wrap gap-x-5 gap-y-2 border-t border-white/10 py-5 text-xs text-zinc-500">
            <span class="md:me-auto">&copy; {{ date('Y') }} Stokito · {{ __('Tous droits réservés.') }}</span>
            <a href="{{ route('legal.terms') }}" class="hover:text-white">{{ __('Conditions d’utilisation') }}</a>
            <a href="{{ route('legal.privacy') }}" class="hover:text-white">{{ __('Politique de confidentialité') }}</a>
            <a href="{{ route('seo.a-propos') }}" class="hover:text-white">{{ __('À propos') }}</a>
            <a href="{{ route('legal.mentions') }}" class="hover:text-white">{{ __('Mentions légales') }}</a>
            <button type="button" onclick="window.stkConsent && stkConsent.open()" class="hover:text-white">{{ __('Gérer les cookies') }}</button>
        </div>
    </div>
</footer>
