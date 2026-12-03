{{-- Shared form of the invoice PDF generator ($country = 'FR' | 'MA'). Everything runs in the browser (public/js/facture-pdf.js).
     Logo and colour are for subscribers only (paid plan or trial); the demo account does not unlock them.
     Classes used only in JS (Tailwind safelist): fp-row grid grid-cols-6 sm:grid-cols-[minmax(0,1fr)_64px_70px_96px_64px_74px_36px] gap-2 py-2 border-b border-zinc-100
     items-start col-span-6 col-span-2 sm:col-span-1 block min-w-0 sm:sr-only text-[11px] font-semibold text-zinc-500 w-full h-10 rounded-md border-zinc-300 text-sm
     focus:border-zinc-900 focus:ring-zinc-900 px-2 flex justify-end items-end w-9 text-zinc-400 hover:text-red-600 hover:bg-zinc-100 text-xl leading-none --}}
@php
    $ma = $country === 'MA';
    $user = auth()->user();
    $member = $user && ! $user->isDemo();
    $unlocked = $member && \App\Support\Plans::current() !== 'free';
    $price = \App\Support\Plans::PRICES['pro']['annee'][$ma ? 'MAD' : 'EUR'] . ($ma ? ' DH' : ' €');
    $trial = \App\Support\Plans::TRIAL_MONTHS;
    $company = [];
    if ($member) {
        $s = \App\Models\Societe::current();
        if ($s->exists && $s->country_code === $country) {
            $company = [
                'seller_name' => $s->name, 'seller_address' => trim($s->address . ' ' . $s->city), 'seller_email' => $s->email, 'seller_phone' => $s->phone,
                'seller_id' => $s->ice, 'iban' => $s->rib, 'insurance' => $s->assurance_pro,
            ] + ($ma
                ? ['seller_if' => $s->identifiant_fiscal, 'seller_rc' => $s->registre_commerce, 'seller_tp' => $s->patente, 'seller_cnss' => $s->cnss]
                : ['seller_vat' => $s->identifiant_fiscal]);
        }
        if ($s->exists && $unlocked) {
            $company['logo'] = $s->logoDataUri();
            $company['color'] = $s->pdfColors()['accent'];
        }
    }
    $input = 'w-full h-11 rounded-lg border-zinc-300 text-[15px] focus:border-zinc-900 focus:ring-zinc-900';
    $area = 'w-full rounded-lg border-zinc-300 text-[15px] focus:border-zinc-900 focus:ring-zinc-900';
    $label = 'block text-xs font-semibold text-zinc-500 mb-1';
    $step = 'text-base font-bold text-zinc-900';
    $block = 'p-5 sm:p-7 border-b border-zinc-200';
    $check = 'h-5 w-5 rounded border-zinc-300 text-zinc-900 focus:ring-zinc-900';
@endphp
<style>
    #fp-app[data-franchise="1"] .fp-vat, #fp-app[data-franchise="1"] .fp-vat-only, #fp-app[data-type="devis"] .fp-invoice-only { display: none !important; }
</style>
<div id="fp-app" data-franchise="0" data-type="facture" class="rounded-2xl bg-white text-zinc-900 shadow-2xl shadow-black/30 overflow-hidden text-start">

    <div class="{{ $block }}">
        <p class="{{ $step }}">1. Le document</p>
        <div class="mt-3 grid grid-cols-2 lg:grid-cols-6 gap-3">
            <div>
                <label class="{{ $label }}" for="fp-type">Type</label>
                <select id="fp-type" class="{{ $input }}">
                    <option value="facture">Facture</option>
                    <option value="devis">Devis</option>
                    <option value="proforma">Pro forma</option>
                </select>
            </div>
            <div><label class="{{ $label }}" for="fp-number">Numéro</label><input id="fp-number" maxlength="40" class="{{ $input }}"></div>
            <div><label class="{{ $label }}" for="fp-date">Date</label><input id="fp-date" type="date" class="{{ $input }}"></div>
            <div><label class="{{ $label }}" for="fp-due" id="fp-due-label">Échéance</label><input id="fp-due" type="date" class="{{ $input }}"></div>
            <div class="fp-invoice-only"><label class="{{ $label }}" for="fp-service">Date de vente / prestation</label><input id="fp-service" type="date" class="{{ $input }}"></div>
            <div>
                <label class="{{ $label }}" for="fp-currency">Devise</label>
                <select id="fp-currency" class="{{ $input }}">
                    @if ($ma)
                        <option value="MAD">Dirham (DH)</option>
                        <option value="EUR">Euro (€)</option>
                    @else
                        <option value="EUR">Euro (€)</option>
                        <option value="CHF">Franc suisse (CHF)</option>
                    @endif
                </select>
            </div>
        </div>
        <div class="mt-3"><label class="{{ $label }}" for="fp-object">Objet (facultatif)</label><input id="fp-object" maxlength="200" class="{{ $input }}"></div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 border-b border-zinc-200">
        <div class="p-5 sm:p-7 lg:border-e border-b lg:border-b-0 border-zinc-200 min-w-0">
            <p class="{{ $step }}">2. Vous (émetteur)</p>
            <div class="mt-3 grid grid-cols-2 gap-3">
                <div class="col-span-2"><label class="{{ $label }}" for="fp-seller_name">Nom ou raison sociale</label><input id="fp-seller_name" maxlength="120" autocomplete="organization" class="{{ $input }}"></div>
                <div class="col-span-2"><label class="{{ $label }}" for="fp-seller_address">Adresse</label><textarea id="fp-seller_address" rows="2" maxlength="300" class="{{ $area }}"></textarea></div>
                @if ($ma)
                    <div><label class="{{ $label }}" for="fp-seller_id">ICE</label><input id="fp-seller_id" maxlength="20" inputmode="numeric" class="{{ $input }}"></div>
                    <div><label class="{{ $label }}" for="fp-seller_if">Identifiant fiscal (IF)</label><input id="fp-seller_if" maxlength="30" class="{{ $input }}"></div>
                    <div><label class="{{ $label }}" for="fp-seller_tp">Taxe professionnelle (TP)</label><input id="fp-seller_tp" maxlength="30" class="{{ $input }}"></div>
                    <div><label class="{{ $label }}" for="fp-seller_rc">Registre de commerce (RC)</label><input id="fp-seller_rc" maxlength="30" class="{{ $input }}"></div>
                    <div class="col-span-2 sm:col-span-1"><label class="{{ $label }}" for="fp-seller_cnss">CNSS (facultatif)</label><input id="fp-seller_cnss" maxlength="30" class="{{ $input }}"></div>
                @else
                    <div><label class="{{ $label }}" for="fp-seller_id">SIRET</label><input id="fp-seller_id" maxlength="30" class="{{ $input }}"></div>
                    <div><label class="{{ $label }}" for="fp-seller_vat">N° TVA (facultatif)</label><input id="fp-seller_vat" maxlength="30" class="{{ $input }}"></div>
                @endif
                <div class="col-span-2 sm:col-span-1"><label class="{{ $label }}" for="fp-seller_email">Email</label><input id="fp-seller_email" type="email" maxlength="120" class="{{ $input }}"></div>
                <div class="col-span-2 sm:col-span-1"><label class="{{ $label }}" for="fp-seller_phone">Téléphone</label><input id="fp-seller_phone" type="tel" maxlength="40" class="{{ $input }}"></div>
            </div>
        </div>
        <div class="p-5 sm:p-7 min-w-0">
            <p class="{{ $step }}">3. Votre client</p>
            <div class="mt-3 grid grid-cols-2 gap-3">
                <div class="col-span-2"><label class="{{ $label }}" for="fp-client_name">Nom ou raison sociale</label><input id="fp-client_name" maxlength="120" class="{{ $input }}"></div>
                <div class="col-span-2"><label class="{{ $label }}" for="fp-client_address">Adresse</label><textarea id="fp-client_address" rows="2" maxlength="300" class="{{ $area }}"></textarea></div>
                @if ($ma)
                    <div class="col-span-2"><label class="{{ $label }}" for="fp-client_id">ICE du client</label><input id="fp-client_id" maxlength="20" inputmode="numeric" class="{{ $input }}"></div>
                @else
                    <div><label class="{{ $label }}" for="fp-client_id">SIREN / SIRET</label><input id="fp-client_id" maxlength="30" class="{{ $input }}"></div>
                    <div><label class="{{ $label }}" for="fp-client_vat">N° TVA (facultatif)</label><input id="fp-client_vat" maxlength="30" class="{{ $input }}"></div>
                    <div class="col-span-2"><label class="{{ $label }}" for="fp-delivery">Adresse de livraison (si différente)</label><input id="fp-delivery" maxlength="200" class="{{ $input }}"></div>
                @endif
            </div>
        </div>
    </div>

    <div class="{{ $block }}">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="{{ $step }}">4. Les lignes</p>
            <label class="flex items-center gap-2 text-sm text-zinc-700 cursor-pointer">
                <input id="fp-franchise" type="checkbox" class="{{ $check }}">
                {{ $ma ? 'Facture sans TVA' : 'Franchise en base de TVA (293 B)' }}
            </label>
        </div>
        <div class="mt-3 hidden sm:grid grid-cols-[minmax(0,1fr)_64px_70px_96px_64px_74px_36px] gap-2 text-xs font-semibold text-zinc-500" aria-hidden="true"><span>Désignation</span><span>Qté</span><span>Unité</span><span>Prix unit. HT</span><span>Remise %</span><span class="fp-vat">TVA %</span><span></span></div>
        <div id="fp-rows"></div>
        <button id="fp-add" type="button" class="mt-3 h-10 px-4 rounded-lg border border-zinc-300 text-sm font-semibold hover:border-zinc-900">+ Ajouter une ligne</button>

        <div class="mt-5 ms-auto max-w-sm rounded-xl border border-zinc-200 bg-zinc-50 p-4 text-[15px]">
            <div class="flex justify-between gap-3 fp-vat-only"><span class="text-zinc-500">Total HT</span><span id="fp-t-ht" class="font-semibold"></span></div>
            <div class="flex justify-between gap-3 fp-vat-only"><span class="text-zinc-500">TVA</span><span id="fp-t-tva" class="font-semibold"></span></div>
            <div class="flex justify-between gap-3"><span class="text-zinc-500">Total TTC</span><span id="fp-t-ttc" class="font-semibold"></span></div>
            <label class="fp-invoice-only mt-2 flex items-center justify-between gap-3"><span class="text-zinc-500">Déjà versé</span><input id="fp-paid" inputmode="decimal" placeholder="0" class="w-32 h-9 rounded-md border-zinc-300 text-sm text-end focus:border-zinc-900 focus:ring-zinc-900"></label>
            <div class="fp-invoice-only mt-3 pt-3 border-t border-zinc-200 flex justify-between gap-3 text-lg font-bold"><span>Net à payer</span><span id="fp-t-due"></span></div>
            <p id="fp-t-words" class="mt-2 text-xs leading-snug text-zinc-500 first-letter:uppercase"></p>
        </div>
    </div>

    <div class="{{ $block }}">
        <p class="{{ $step }}">5. Paiement et mentions</p>
        <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
            @if ($ma)
                <div>
                    <label class="{{ $label }}" for="fp-payment_mode">Mode de paiement</label>
                    <select id="fp-payment_mode" class="{{ $input }}">
                        <option value="">—</option>
                        <option>Espèces</option>
                        <option selected>Virement bancaire</option>
                        <option>Chèque</option>
                        <option>Effet de commerce</option>
                        <option>Carte bancaire</option>
                    </select>
                </div>
                <div><label class="{{ $label }}" for="fp-iban">RIB (facultatif)</label><input id="fp-iban" maxlength="60" class="{{ $input }}"></div>
                <div class="sm:col-span-2"><label class="{{ $label }}" for="fp-terms">Conditions de paiement</label><input id="fp-terms" maxlength="200" value="Paiement à 30 jours." class="{{ $input }}"></div>
            @else
                <div>
                    <label class="{{ $label }}" for="fp-nature">Nature de l’opération</label>
                    <select id="fp-nature" class="{{ $input }}">
                        <option value="">—</option>
                        <option value="livraison de biens">Livraison de biens</option>
                        <option value="prestation de services" selected>Prestation de services</option>
                        <option value="livraison de biens et prestation de services">Les deux</option>
                    </select>
                </div>
                <div><label class="{{ $label }}" for="fp-iban">IBAN (facultatif)</label><input id="fp-iban" maxlength="60" class="{{ $input }}"></div>
                <div class="sm:col-span-2"><label class="{{ $label }}" for="fp-terms">Conditions de paiement</label><input id="fp-terms" maxlength="200" value="Paiement à 30 jours par virement." class="{{ $input }}"></div>
                <div class="sm:col-span-2 fp-invoice-only"><label class="{{ $label }}" for="fp-penalty">Pénalités de retard</label><input id="fp-penalty" maxlength="200" value="Trois fois le taux d’intérêt légal." class="{{ $input }}"></div>
                <div class="sm:col-span-2"><label class="{{ $label }}" for="fp-insurance">Assurance professionnelle (si obligatoire)</label><input id="fp-insurance" maxlength="250" class="{{ $input }}"></div>
            @endif
            <div class="sm:col-span-2"><label class="{{ $label }}" for="fp-notes">Notes (facultatif)</label><textarea id="fp-notes" rows="2" maxlength="600" class="{{ $area }}"></textarea></div>
        </div>
        <div class="mt-4 flex flex-col sm:flex-row sm:flex-wrap gap-x-6 gap-y-2 text-sm text-zinc-700">
            <label class="flex items-center gap-2 cursor-pointer"><input id="fp-words" type="checkbox" checked class="{{ $check }}"> Montant en toutes lettres</label>
            @unless ($ma)
                <label class="fp-invoice-only flex items-center gap-2 cursor-pointer"><input id="fp-indemnity" type="checkbox" checked class="{{ $check }}"> Indemnité de 40 € (clients professionnels)</label>
                <label class="fp-invoice-only flex items-center gap-2 cursor-pointer"><input id="fp-noescompte" type="checkbox" checked class="{{ $check }}"> Pas d’escompte</label>
                <label class="fp-vat-only flex items-center gap-2 cursor-pointer"><input id="fp-debits" type="checkbox" class="{{ $check }}"> TVA sur les débits</label>
            @endunless
        </div>
    </div>

    <div id="personnalisation" class="{{ $block }} bg-amber-50 scroll-mt-24">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="{{ $step }}">6. Votre logo et votre couleur</p>
            <span class="rounded-full bg-zinc-900 text-white text-xs font-semibold px-3 py-1">{{ $unlocked ? 'Débloqué' : 'Réservé aux abonnés' }}</span>
        </div>
        <div class="mt-3 flex flex-wrap items-end gap-4 {{ $unlocked ? '' : 'opacity-50' }}">
            <div class="min-w-0">
                <label class="{{ $label }}" for="fp-logo">Logo (PNG, JPG ou WebP)</label>
                <input id="fp-logo" type="file" accept="image/png,image/jpeg,image/webp" class="block max-w-full text-sm" @disabled(! $unlocked)>
            </div>
            <img id="fp-logo-preview" alt="Aperçu du logo" class="hidden h-12 w-auto max-w-[160px] object-contain bg-white border border-zinc-200 rounded-md p-1">
            @if ($unlocked)
                <button id="fp-logo-remove" type="button" class="hidden h-10 px-3 rounded-lg text-sm font-semibold text-zinc-500 hover:text-red-600">Retirer</button>
            @endif
            <div>
                <label class="{{ $label }}" for="fp-color">Couleur</label>
                <input id="fp-color" type="color" value="#ffcc00" class="h-11 w-20 rounded-lg border border-zinc-300 bg-white p-1" @disabled(! $unlocked)>
            </div>
        </div>
        @unless ($unlocked)
            <p class="mt-4 text-sm text-zinc-700">
                @if ($member)
                    Votre compte est au plan Free. Le logo et la couleur dans ce générateur font partie des abonnements (Pro : {{ $price }} par an).
                @else
                    Le logo et la couleur sont réservés aux abonnés : {{ $trial }} mois de Premium offerts à l’inscription, sans carte bancaire, puis Pro à {{ $price }} par an. Une fois connecté, revenez sur cette page : votre saisie est conservée dans ce navigateur.
                @endif
            </p>
            <div class="mt-3 flex flex-wrap gap-2">
                @if ($member)
                    <a href="{{ route('abonnement') }}" class="ind-btn bg-zinc-900 text-white">Voir les abonnements</a>
                @else
                    <a href="{{ route('register') }}" class="ind-btn bg-zinc-900 text-white">Créer mon compte et débloquer</a>
                    <a href="{{ route('login') }}" class="ind-btn bg-white text-zinc-900 border border-zinc-300">J’ai déjà un compte</a>
                @endif
            </div>
            <p class="mt-3 text-xs text-zinc-500">Dans l’application Stokito elle-même, un compte gratuit peut aussi mettre son logo, avec {{ \App\Support\Plans::FREE_INVOICES_PER_MONTH }} factures par mois.</p>
        @endunless
    </div>

    <div class="p-5 sm:p-7 flex flex-col sm:flex-row sm:items-center gap-3">
        <button id="fp-download" type="button" class="h-12 px-7 rounded-lg bg-[#ffcc00] text-zinc-900 font-bold hover:brightness-95">Télécharger le PDF</button>
        <button id="fp-reset" type="button" class="h-12 px-4 rounded-lg text-sm font-semibold text-zinc-500 hover:text-red-600">Tout effacer</button>
        <p id="fp-msg" role="status" class="text-sm data-[level=error]:text-red-600 data-[level=ok]:text-zinc-600"></p>
    </div>
</div>
<?php $stkConfig = ['country' => $country, 'unlocked' => $unlocked, 'company' => (object) $company]; ?>
<script>window.STK_FACTURE = @json($stkConfig);</script>
<script src="/js/jspdf-4.2.1.min.js" defer></script>
<script src="/js/jspdf-autotable-5.0.9.min.js" defer></script>
<script src="/js/facture-pdf.js?v=20261203c" defer></script>
