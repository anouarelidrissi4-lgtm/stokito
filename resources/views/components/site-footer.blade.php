{{-- shared footer: landing page + blog. Pro layout since 2026-12-14 (brand row, 4-column link grid, contact row, legal bar); folded on phones. --}}
@php
    $wa = 'https://wa.me/212676035777';
    $ma = \App\Support\Guides::visitorMorocco();
    $home = url('/');
    $latest = \App\Models\BlogPost::published()->forVisitor()->latest('published_at')->take(3)->get(['title', 'slug']);
    $groups = [
        'logiciel' => [__('Logiciel'), 'md:col-span-4', '', [
            [route('seo.logiciel-gratuit'), __('Logiciel de gestion de stock gratuit')],
            [route('seo.logiciel-inventaire'), __('Logiciel d’inventaire gratuit')],
            [route('seo.logiciel-devis-facture'), __('Logiciel devis facture gratuit')],
            [route('seo.gestion-commerciale'), __('Logiciel de gestion commerciale')],
            [route('seo.caisse'), __('Logiciel de caisse gratuit')],
            [route('seo.caisse-hors-ligne'), __('Caisse sans internet')],
            [route('seo.pos-droguerie'), __('POS droguerie et quincaillerie')],
            [route('seo.marchand-fer'), __('Logiciel marchand de fer')],
            [route('seo.marchand-bois'), __('Logiciel marchand de bois')],
            [route('seo.parapharmacie'), __('Logiciel parapharmacie')],
            [route('seo.superette'), __('Caisse pour supérette')],
            [route('seo.scanner-facture'), __('Scanner de factures fournisseurs')],
            [route('seo.facturation-auto-entrepreneur'), __('Facturation auto-entrepreneur')],
            [route('seo.facturation-btp'), __('Facturation BTP')],
            [route('seo.devis-bl-stock'), __('Comparatif devis, BL et stock')],
            [route('seo.factur-x'), __('Facture électronique Factur-X')],
            [route('seo.annuaire-efacture'), __('Annuaire de la facturation électronique')],
            [route('seo.efacture-micro'), __('Facture électronique en micro-entreprise')],
        ]],
        'documents' => [__('Factures et bons'), 'md:col-span-3', '', [
            [route('seo.generateur-facture'), __('Créer une facture PDF')],
            [route('seo.generateur-facture-maroc'), __('Facture Maroc PDF')],
            [route('seo.generateur-facture-maroc-ar'), 'نموذج فاتورة المغرب'],
            [route('seo.pro-forma'), __('Facture pro forma')],
            [route('seo.facture-avoir'), __('Facture d’avoir')],
            [route('seo.facture-acompte'), __('Facture d’acompte')],
            [route('seo.bon-de-commande'), __('Modèle de bon de commande')],
            [route('seo.bon-de-livraison'), __('Modèle de bon de livraison')],
        ]],
        'outils' => [__('Outils gratuits'), 'md:col-span-5', 'md:columns-2 md:gap-x-8', [
            [route('seo.code-barre'), __('Générateur de code barre gratuit')],
            [route('seo.etiquette-code-barre'), __('Étiquette code barre')],
            [route('seo.scanner-code-barre'), __('Scanner code barre en ligne')],
            [route('seo.code-barre-pays'), __('Code barre pays')],
            [route('seo.calcul-marge'), __('Calcul de marge')],
            [route('seo.calcul-ht-ttc'), __('Calcul HT TTC')],
            [route('seo.chiffre-lettre'), __('Chiffre en lettre')],
            [route('seo.stock-securite'), __('Calcul du stock de sécurité')],
            [route('seo.inventaire'), __('Inventaire de stock')],
            [route('seo.cump'), __('Calcul du CUMP')],
            [route('seo.remplir-cheque'), __('Remplir un chèque')],
            [route('seo.quittance'), __('Quittance de loyer')],
            [route('seo.relance'), __('Relance facture impayée')],
            [route('seo.seuil'), __('Calcul du seuil de rentabilité')],
            [route('seo.modele-devis'), __('Modèle de devis')],
            [route('seo.prix-revient'), __('Calcul du prix de revient')],
            [route('seo.debourse-sec'), __('Calcul du déboursé sec')],
            [route('seo.calcul-beton'), __('Calcul béton')],
            [route('seo.formation-excel'), __('Formation Excel')],
            [route('seo.stock-excel'), __('Gestion de stock Excel')],
        ]],
    ];
    $icon = 'h-[18px] w-[18px]';
    $social = 'grid h-9 w-9 place-items-center rounded-md border border-white/15 text-zinc-300 transition-colors hover:border-[#ffcc00] hover:text-[#ffcc00]';
    if (! $ma) {
        foreach ($groups as $gk => $g) {
            if (isset($g[3]) && is_array($g[3])) {
                $groups[$gk][3] = array_values(array_filter($g[3], fn ($l) => ! (is_array($l) && (str_contains((string) ($l[0] ?? ''), 'maroc') || preg_match('/\p{Arabic}/u', (string) ($l[1] ?? ''))))));
            }
        }
    }
@endphp
<footer class="border-t-2 border-[#ffcc00] bg-[#0b0b0b] text-sm text-zinc-400">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">

        <div class="flex flex-col gap-6 border-b border-white/10 py-9 md:flex-row md:items-center md:justify-between">
            <div>
                <a href="{{ $home }}" class="inline-flex items-center gap-3 text-white">
                    <span class="grid h-10 w-10 place-items-center rounded-lg bg-[#ffcc00] text-zinc-900"><x-sp-icon name="cube" class="h-6 w-6" /></span>
                    <span class="text-xl font-bold">Stokito</span>
                </a>
                <p class="mt-3 max-w-lg leading-relaxed">{{ __('Logiciel de gestion de stock, de devis et de facturation en ligne pour les PME.') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                <a href="{{ route('register') }}" class="inline-flex h-11 items-center rounded-lg bg-[#ffcc00] px-5 font-semibold text-zinc-900 transition-colors hover:bg-[#ffd633]">{{ __('Créer un compte gratuit') }}</a>
                <a href="{{ route('demo.login') }}" rel="nofollow" class="font-medium text-white hover:text-[#ffcc00]">{{ __('Tester la démo') }}</a>
                <a href="{{ route('login') }}" class="font-medium text-white hover:text-[#ffcc00]">{{ __('Se connecter') }}</a>
            </div>
        </div>

        <nav class="grid md:grid-cols-12 md:gap-x-8 md:py-10">
            @foreach ($groups as $key => [$title, $span, $cols, $links])
                <div class="border-b border-white/10 md:border-0 {{ $span }}">
                    <input type="checkbox" id="pied-{{ $key }}" class="peer sr-only md:hidden">
                    <label for="pied-{{ $key }}" class="flex cursor-pointer items-center justify-between py-4 font-semibold text-white md:cursor-default md:py-0">
                        <span>{{ $title }}<span class="mt-2 hidden h-0.5 w-6 bg-[#ffcc00] md:block" aria-hidden="true"></span></span>
                        <span class="text-lg leading-none text-zinc-500 md:hidden" aria-hidden="true">+</span>
                    </label>
                    <ul class="hidden pb-3 peer-checked:block md:mt-5 md:block md:pb-0 {{ $cols }}">
                        @foreach ($links as [$url, $label])
                            <li class="pb-2.5 md:break-inside-avoid"><a href="{{ $url }}" class="transition-colors hover:text-white">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        @if ($latest->isNotEmpty())
            <div class="border-white/10 py-7 md:border-t">
                <div class="flex items-center justify-between gap-4">
                    <p class="font-semibold text-white">{{ __('Derniers articles') }}</p>
                    <a href="{{ route('blog.index') }}" class="font-medium text-[#ffcc00] hover:underline">{{ __('Tous les articles du blog') }}</a>
                </div>
                <ul class="mt-4 grid gap-3 md:grid-cols-3 md:gap-8">
                    @foreach ($latest as $p)
                        <li class="truncate"><a href="{{ route('blog.show', $p->slug) }}" title="{{ $p->title }}" class="transition-colors hover:text-white">{{ $p->title }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="flex flex-col gap-5 border-t border-white/10 py-7 md:flex-row md:items-center md:justify-between">
            <p class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <span class="text-zinc-500">{{ __('Guide PDF') }}</span>
                <a href="{{ $ma ? '/docs/guide-stokito-fr.pdf' : \App\Support\Guides::FRANCE }}" target="_blank" rel="noopener" class="hover:text-white">Français</a>
                @if ($ma)
                <a href="/docs/guide-stokito-ar.pdf" target="_blank" rel="noopener" class="hover:text-white">العربية</a>
                <a href="/docs/guide-stokito-en.pdf" target="_blank" rel="noopener" class="hover:text-white">English</a>
                @endif
            </p>
            <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                @if ($ma)<a href="{{ $wa }}" target="_blank" rel="noopener" class="font-medium text-white hover:text-[#ffcc00]" dir="ltr">WhatsApp +212 676 035 777</a>@endif
                <p class="flex items-center gap-2">
                    <a href="https://www.facebook.com/stokitoapp" target="_blank" rel="noopener me" class="{{ $social }}" aria-label="Facebook">
                        <svg class="{{ $icon }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg><span class="sr-only">Facebook</span>
                    </a>
                    <a href="https://www.instagram.com/sto.kito/" target="_blank" rel="noopener me" class="{{ $social }}" aria-label="Instagram">
                        <svg class="{{ $icon }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><path d="M17.5 6.5h.01"/></svg><span class="sr-only">Instagram</span>
                    </a>
                    <a href="https://www.youtube.com/@sto-kito" target="_blank" rel="noopener me" class="{{ $social }}" aria-label="YouTube">
                        <svg class="{{ $icon }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/><path d="M9.75 15.02 15.5 11.75 9.75 8.48z"/></svg><span class="sr-only">YouTube</span>
                    </a>
                    <a href="https://www.g2.com/products/stokito/reviews" target="_blank" rel="noopener me" class="{{ $social }} text-xs font-bold" aria-label="G2">G2</a>
                </p>
            </div>
        </div>

        <div class="flex flex-wrap gap-x-6 gap-y-2 border-t border-white/10 py-6 text-xs text-zinc-500">
            <span class="md:me-auto">&copy; {{ date('Y') }} Stokito · {{ __('Tous droits réservés.') }}</span>
            <a href="{{ route('legal.terms') }}" class="hover:text-white">{{ __('Conditions d’utilisation') }}</a>
            <a href="{{ route('legal.privacy') }}" class="hover:text-white">{{ __('Politique de confidentialité') }}</a>
            <a href="{{ route('seo.tarifs') }}" class="hover:text-white">{{ __('Tarifs') }}</a>
            <a href="{{ route('seo.a-propos') }}" class="hover:text-white">{{ __('À propos') }}</a>
            <a href="{{ route('legal.mentions') }}" class="hover:text-white">{{ __('Mentions légales') }}</a>
            <button type="button" onclick="window.stkConsent && stkConsent.open()" class="hover:text-white">{{ __('Gérer les cookies') }}</button>
        </div>
    </div>
</footer>
