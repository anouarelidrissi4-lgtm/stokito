{{-- SEO tool page (FR), 2026-12-07 — cluster "cump" (2 400, KD 28), "méthode cump" (140, KD 15), "calcul cump" (110, KD 15),
     "valorisation des stocks" (210, KD 22), Semrush FR. "fifo" (3 600, navigational intent) is a section only.
     Sources read on 2026-12-07: PCG (ANC, version au 1er janvier 2026) art. 213-31, 213-34, 121-5.
     App fact: CommandeFournisseur::applyPurchasePrices keeps the LAST received price, no average. --}}
@php
    $url = route('seo.cump');
    $pcg = 'https://www.anc.gouv.fr/plan-comptable-general-0';
    $faqs = [
        ['Comment calculer le CUMP ?', 'CUMP = (valeur du stock + valeur des entrées) ÷ (quantité en stock + quantité entrée). Avec 100 unités à 10 € et une entrée de 200 unités à 11,50 € : (1 000 + 2 300) ÷ 300 = 11 € l’unité.'],
        ['Quelle différence entre CUMP et CMUP ?', 'Aucune dans le calcul : on dit coût unitaire moyen pondéré (CUMP) ou coût moyen unitaire pondéré (CMUP).'],
        ['Faut-il choisir le CUMP après chaque entrée ou en fin de période ?', 'Les deux sont prévus. Après chaque entrée, le coût des sorties est connu tout de suite. En fin de période, il n’y a qu’un calcul, mais la période ne doit pas dépasser la durée moyenne de stockage.'],
        ['CUMP ou FIFO : quelle méthode choisir ?', 'Le CUMP lisse les variations de prix, le FIFO suit l’ordre des achats. Choisissez avec votre expert-comptable, puis gardez la même méthode d’un exercice à l’autre.'],
        ['La méthode LIFO est-elle autorisée ?', 'L’article 213-34 du Plan comptable général prévoit le coût moyen pondéré et le premier entré, premier sorti. Le LIFO (dernier entré, premier sorti) n’en fait pas partie.'],
        ['Faut-il compter la TVA dans le coût d’achat ?', 'La TVA que vous récupérez n’entre pas dans le coût. Seules les taxes non récupérables en font partie, avec le prix d’achat net des remises et les frais directement liés à l’achat.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Logiciel de gestion de stock gratuit', 'item' => route('seo.logiciel-gratuit')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => 'Calcul du CUMP', 'item' => $url],
            ],
        ],
        [
            '@type' => 'WebApplication',
            'name' => 'Calculatrice CUMP et FIFO',
            'url' => $url,
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web',
            'inLanguage' => 'fr',
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
            'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => url('/')],
        ],
        [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs),
        ],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $a = 'font-semibold text-zinc-900 underline decoration-amber-400 decoration-2 underline-offset-4';
    $h2 = 'mt-16 mb-5 pt-4 border-t border-zinc-200 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24';
    $box = 'my-5 rounded-xl border-l-4 border-amber-300 bg-[#fff8db] px-5 py-4 text-[16px]';
    $code = 'block mb-3 overflow-x-auto whitespace-nowrap rounded-lg border border-zinc-200 bg-white px-4 py-3 text-sm';
    $input = 'mt-1 w-full min-w-0 h-11 rounded-lg border border-zinc-300 bg-white px-3 text-zinc-900';
    $wrap = 'my-6 overflow-x-auto rounded-xl border border-zinc-200 bg-white';
    $th = 'text-start font-semibold px-3 py-3';
    $td = 'px-3 py-3 align-top';
@endphp
@component('layouts.public', [
    'title' => 'CUMP : calcul, formule et calculatrice gratuite (+ FIFO)',
    'description' => 'Calculez le CUMP (coût unitaire moyen pondéré) : calculatrice gratuite, formule, exemple de fiche de stock, comparaison avec FIFO et modèle Excel.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    <script>
// CUMP / FIFO calculator of /calcul-cump. Pure computation + the Alpine component. Embedded in the view by patch_cump.py.
var stkCump = {
    compute: function (init, lines) {
        var EPS = 1e-9;
        var q = init.qty, v = init.qty * init.cost, avg = init.qty > 0 ? init.cost : 0;
        var layers = init.qty > 0 ? [[init.qty, init.cost]] : [];
        var totalQ = init.qty, totalV = v, outQ = 0, avgOut = 0, fifoOut = 0, error = null, rows = [];
        var value = function () { return layers.reduce(function (s, l) { return s + l[0] * l[1]; }, 0); };

        lines.forEach(function (line, i) {
            if (error !== null || !(line.qty > 0)) { rows.push(null); return; }
            if (line.type === 'in') {
                q += line.qty; v += line.qty * line.cost; avg = v / q;
                layers.push([line.qty, line.cost]);
                totalQ += line.qty; totalV += line.qty * line.cost;
                rows.push({ qty: q, value: v, avg: avg, out: null });
                return;
            }
            if (line.qty > q + EPS) { error = i; rows.push(null); return; }
            var cost = line.qty * avg;
            q -= line.qty; v -= cost; avgOut += cost; outQ += line.qty;
            if (q < EPS) { q = 0; v = 0; }
            var rest = line.qty;
            while (rest > EPS && layers.length) {
                var take = Math.min(rest, layers[0][0]);
                fifoOut += take * layers[0][1];
                layers[0][0] -= take; rest -= take;
                if (layers[0][0] <= EPS) layers.shift();
            }
            rows.push({ qty: q, value: v, avg: avg, out: cost });
        });

        var periodAvg = totalQ > 0 ? totalV / totalQ : 0;

        return {
            error: error, rows: rows, qty: q,
            entry: { avg: avg, out: avgOut, value: v },
            period: { avg: periodAvg, out: outQ * periodAvg, value: q * periodAvg },
            fifo: { out: fifoOut, value: value() },
        };
    },

    number: function (v) {
        var x = parseFloat(String(v).replace(/\s/g, '').replace(',', '.'));
        return isFinite(x) && x >= 0 ? x : 0;
    },
};

if (typeof window !== 'undefined') {
    window.stkCumpApp = function () {
        return {
            q0: '100', c0: '10', next: 5,
            lines: [
                { id: 1, type: 'in', qty: '200', cost: '11,5' },
                { id: 2, type: 'out', qty: '150', cost: '' },
                { id: 3, type: 'in', qty: '100', cost: '12' },
                { id: 4, type: 'out', qty: '180', cost: '' },
            ],
            get r() {
                return stkCump.compute({ qty: stkCump.number(this.q0), cost: stkCump.number(this.c0) }, this.lines.map(function (l) {
                    return { type: l.type, qty: stkCump.number(l.qty), cost: stkCump.number(l.cost) };
                }));
            },
            add: function (type) { this.lines.push({ id: this.next++, type: type, qty: '', cost: '' }); },
            remove: function (i) { this.lines.splice(i, 1); },
            reset: function () { this.q0 = ''; this.c0 = ''; this.lines = []; this.add('in'); this.add('out'); },
            money: function (v) { return v.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €'; },
            amount: function (v) { return v.toLocaleString('fr-FR', { maximumFractionDigits: 3 }); },
            after: function (i) {
                var row = this.r.rows[i];
                if (!row) return '';
                var head = row.out === null ? '' : 'Coût de la sortie (CUMP) : ' + this.money(row.out) + ' · ';
                return head + 'Stock : ' + this.amount(row.qty) + ' · CUMP : ' + this.money(row.avg);
            },
        };
    };
}

if (typeof module !== 'undefined') module.exports = stkCump;
    </script>

    <section class="bg-zinc-900 text-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400">
                <a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span>
                <a href="{{ route('seo.logiciel-gratuit') }}" class="hover:text-white">Logiciel de gestion de stock gratuit</a> <span aria-hidden="true">/</span>
                <span class="text-zinc-300">Calcul du CUMP</span>
            </nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">Gratuit · sans inscription · CUMP et FIFO</p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">CUMP : <span class="text-amber-300">calcul du coût unitaire moyen pondéré</span></h1>
            <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Le CUMP donne <strong class="text-white">un seul coût moyen</strong> à des articles identiques achetés à des prix différents. Formule : <strong class="text-white">valeur totale ÷ quantité totale</strong>, stock existant et entrées réunis.</p>
        </div>
    </section>

    <section id="calculatrice" class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 scroll-mt-24" x-data="stkCumpApp()">
        <div class="rounded-2xl border border-zinc-200 bg-white p-4 sm:p-8 shadow-lg">
            <h2 class="text-xl font-bold text-zinc-900">Calculatrice CUMP et FIFO</h2>
            <p class="mt-1 text-sm text-zinc-500">Un exemple est déjà rempli. Changez les chiffres ou videz tout. Les lignes se lisent dans l’ordre des dates.</p>

            <div class="mt-5 grid grid-cols-2 gap-3 text-sm font-semibold text-zinc-700">
                <label class="block">Stock initial (quantité)<input type="text" inputmode="decimal" x-model="q0" class="{{ $input }}"></label>
                <label class="block">Coût unitaire HT (€)<input type="text" inputmode="decimal" x-model="c0" class="{{ $input }}"></label>
            </div>

            <div class="mt-5 space-y-3">
                <template x-for="(line, i) in lines" :key="line.id">
                    <div class="rounded-xl border p-3" :class="r.error === i ? 'border-red-400 bg-red-50' : 'border-zinc-200'">
                        <div class="flex items-end gap-2 text-xs font-semibold text-zinc-600">
                            <label class="block flex-1 min-w-0" style="flex-grow:1.45">Mouvement
                                <select x-model="line.type" class="{{ $input }}">
                                    <option value="in">Entrée</option>
                                    <option value="out">Sortie</option>
                                </select>
                            </label>
                            <label class="block flex-1 min-w-0">Quantité<input type="text" inputmode="decimal" x-model="line.qty" class="{{ $input }}"></label>
                            <label class="block flex-1 min-w-0">Coût HT (€)<input type="text" inputmode="decimal" x-model="line.cost" :disabled="line.type === 'out'" :placeholder="line.type === 'out' ? '—' : ''" class="{{ $input }} disabled:bg-zinc-100"></label>
                            <button type="button" @click="remove(i)" class="h-11 w-9 shrink-0 rounded-lg border border-zinc-300 text-zinc-500 hover:bg-zinc-100" aria-label="Supprimer la ligne">×</button>
                        </div>
                        <p class="mt-2 text-sm text-zinc-600" x-show="after(i)" x-text="after(i)"></p>
                        <p class="mt-2 text-sm font-semibold text-red-600" x-show="r.error === i">La sortie dépasse le stock disponible à cette ligne.</p>
                    </div>
                </template>
            </div>

            <div class="mt-4 flex flex-wrap gap-2">
                <button type="button" @click="add('in')" class="h-11 px-4 rounded-lg bg-[#16a34a] text-white font-semibold">+ Entrée</button>
                <button type="button" @click="add('out')" class="h-11 px-4 rounded-lg bg-zinc-900 text-white font-semibold">+ Sortie</button>
                <button type="button" @click="reset()" class="h-11 px-4 rounded-lg border border-zinc-300 font-semibold text-zinc-700">Tout vider</button>
            </div>

            <div class="mt-6 grid sm:grid-cols-3 gap-4" aria-live="polite" x-show="r.error === null">
                <div class="rounded-xl bg-[#ffcc00] p-4 text-zinc-900">
                    <p class="text-sm font-bold">CUMP à chaque entrée</p>
                    <p class="mt-2 text-xs">Dernier CUMP</p><p class="text-2xl font-extrabold" x-text="money(r.entry.avg)">11,40 €</p>
                    <p class="mt-2 text-xs">Coût des sorties</p><p class="font-bold" x-text="money(r.entry.out)">3 702,00 €</p>
                    <p class="mt-2 text-xs">Valeur du stock final</p><p class="font-bold" x-text="money(r.entry.value)">798,00 €</p>
                </div>
                <div class="rounded-xl border border-zinc-300 p-4 text-zinc-900">
                    <p class="text-sm font-bold">CUMP de fin de période</p>
                    <p class="mt-2 text-xs">CUMP de la période</p><p class="text-2xl font-extrabold" x-text="money(r.period.avg)">11,25 €</p>
                    <p class="mt-2 text-xs">Coût des sorties</p><p class="font-bold" x-text="money(r.period.out)">3 712,50 €</p>
                    <p class="mt-2 text-xs">Valeur du stock final</p><p class="font-bold" x-text="money(r.period.value)">787,50 €</p>
                </div>
                <div class="rounded-xl bg-zinc-900 p-4 text-white">
                    <p class="text-sm font-bold">FIFO</p>
                    <p class="mt-2 text-xs">Stock final</p><p class="text-2xl font-extrabold" x-text="amount(r.qty) + ' unités'">70 unités</p>
                    <p class="mt-2 text-xs">Coût des sorties</p><p class="font-bold" x-text="money(r.fifo.out)">3 660,00 €</p>
                    <p class="mt-2 text-xs">Valeur du stock final</p><p class="font-bold" x-text="money(r.fifo.value)">840,00 €</p>
                </div>
            </div>
            <p class="mt-3 text-sm text-zinc-500">Montants affichés au centime. Vos chiffres restent dans votre navigateur.</p>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700">

        <h2 id="definition" class="mt-4 mb-5 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24">Qu’est-ce que le CUMP ?</h2>
        <p class="mb-5">Le <strong class="text-zinc-900">coût unitaire moyen pondéré</strong> (CUMP, aussi écrit CMUP) sert à la <strong class="text-zinc-900">valorisation des stocks</strong> : dire combien vaut ce qui reste en magasin et combien a coûté ce qui est sorti. « Pondéré » veut dire que chaque prix compte selon la quantité achetée à ce prix.</p>
        <div class="{{ $box }}"><strong class="text-zinc-900">CUMP = (valeur du stock + valeur des entrées) ÷ (quantité en stock + quantité entrée)</strong></div>
        <p class="mb-5">Deux achats de 100 unités à 10 € et 200 unités à 11,50 € ne donnent pas 10,75 € (la moyenne simple) mais 3 300 ÷ 300 = <strong class="text-zinc-900">11 €</strong>.</p>

        <h2 id="chaque-entree" class="{{ $h2 }}">CUMP après chaque entrée : la fiche de stock</h2>
        <p class="mb-5">Le coût moyen est recalculé à chaque réception. Les sorties sont valorisées au dernier CUMP connu et ne le changent pas.</p>
        <div class="{{ $wrap }}">
            <table class="w-full text-[15px]">
                <thead class="bg-zinc-50 text-zinc-500 text-sm"><tr><th class="{{ $th }}">Mouvement</th><th class="{{ $th }}">Coût de la sortie</th><th class="{{ $th }}">Stock</th><th class="{{ $th }}">Valeur</th><th class="{{ $th }}">CUMP</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">Stock initial, 100 à 10 €</td><td class="{{ $td }}">—</td><td class="{{ $td }}">100</td><td class="{{ $td }}">1 000 €</td><td class="{{ $td }}">10,00 €</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">Entrée 200 à 11,50 €</td><td class="{{ $td }}">—</td><td class="{{ $td }}">300</td><td class="{{ $td }}">3 300 €</td><td class="{{ $td }}">11,00 €</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">Sortie 150</td><td class="{{ $td }}">1 650 €</td><td class="{{ $td }}">150</td><td class="{{ $td }}">1 650 €</td><td class="{{ $td }}">11,00 €</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">Entrée 100 à 12 €</td><td class="{{ $td }}">—</td><td class="{{ $td }}">250</td><td class="{{ $td }}">2 850 €</td><td class="{{ $td }}">11,40 €</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">Sortie 180</td><td class="{{ $td }}">2 052 €</td><td class="{{ $td }}">70</td><td class="{{ $td }}">798 €</td><td class="{{ $td }}">11,40 €</td></tr>
                </tbody>
            </table>
        </div>

        <h2 id="fin-de-periode" class="{{ $h2 }}">CUMP de fin de période</h2>
        <p class="mb-5">Un seul calcul avec le stock initial et toutes les entrées : (1 000 + 2 300 + 1 200) ÷ (100 + 200 + 100) = 4 500 ÷ 400 = <strong class="text-zinc-900">11,25 €</strong>. Les 330 unités sorties coûtent 3 712,50 € et les 70 restantes valent 787,50 €.</p>
        <p class="mb-5">L’<a href="{{ $pcg }}" class="{{ $a }}" rel="noopener" target="_blank">article 213-34 du Plan comptable général</a> admet un coût moyen calculé à chaque entrée, ou sur une période qui ne dépasse pas la durée moyenne de stockage.</p>

        <h2 id="fifo" class="{{ $h2 }}">La méthode FIFO (premier entré, premier sorti)</h2>
        <p class="mb-5">Avec le FIFO, en français PEPS, on considère que les unités les plus anciennes sortent en premier. Sur le même exemple :</p>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li>sortie de 150 : 100 × 10 € + 50 × 11,50 € = <strong class="text-zinc-900">1 575 €</strong> ;</li>
            <li>sortie de 180 : 150 × 11,50 € + 30 × 12 € = <strong class="text-zinc-900">2 085 €</strong> ;</li>
            <li>stock final : 70 × 12 € = <strong class="text-zinc-900">840 €</strong>.</li>
        </ul>
        <p class="mb-5">Le même article du Plan comptable général prévoit le FIFO. Il s’agit d’une règle de calcul : au magasin, faire partir les plus anciens d’abord reste une bonne habitude, quelle que soit la méthode comptable.</p>

        <h2 id="comparaison" class="{{ $h2 }}">Valorisation des stocks : CUMP ou FIFO ?</h2>
        <div class="{{ $wrap }}">
            <table class="w-full text-[15px]">
                <thead class="bg-zinc-50 text-zinc-500 text-sm"><tr><th class="{{ $th }}">Méthode</th><th class="{{ $th }}">Coût des sorties</th><th class="{{ $th }}">Stock final</th><th class="{{ $th }}">Total</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">CUMP à chaque entrée</td><td class="{{ $td }}">3 702,00 €</td><td class="{{ $td }}">798,00 €</td><td class="{{ $td }}">4 500 €</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">CUMP de fin de période</td><td class="{{ $td }}">3 712,50 €</td><td class="{{ $td }}">787,50 €</td><td class="{{ $td }}">4 500 €</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">FIFO</td><td class="{{ $td }}">3 660,00 €</td><td class="{{ $td }}">840,00 €</td><td class="{{ $td }}">4 500 €</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mb-5">Le total acheté est le même : seul le <strong class="text-zinc-900">partage entre ce qui est sorti et ce qui reste</strong> change. Ici les prix montent, donc le FIFO donne le stock le plus élevé et le coût des sorties le plus faible. Quand les prix baissent, c’est l’inverse.</p>
        <p class="mb-5">Une fois choisie, la méthode se garde : le Plan comptable général demande la permanence des méthodes d’un exercice à l’autre (article 121-5), sauf exceptions prévues. Voyez ce choix avec votre expert-comptable.</p>

        <h2 id="cout" class="{{ $h2 }}">Quel coût d’achat mettre dans le calcul ?</h2>
        <p class="mb-5">Selon l’article 213-31, le coût d’acquisition comprend le <strong class="text-zinc-900">prix d’achat</strong> (avec les droits de douane et taxes non récupérables), <strong class="text-zinc-900">moins</strong> les remises et escomptes, <strong class="text-zinc-900">plus</strong> le transport, la manutention et les autres frais directement liés à l’achat.</p>
        <div class="{{ $box }}">200 unités à 11 € HT, remise de 100 €, transport de 400 € :<br><strong class="text-zinc-900">(2 200 − 100 + 400) ÷ 200 = 12,50 € l’unité</strong>, et non 11 €.</div>

        <h2 id="excel" class="{{ $h2 }}">Calculer le CUMP sur Excel (modèle gratuit)</h2>
        <p class="mb-5"><a href="{{ asset('docs/fiche-de-stock-cump.xlsx') }}" class="{{ $a }}">Télécharger la fiche de stock CUMP (.xlsx)</a> : saisissez les entrées et les sorties, le coût des sorties, le stock, sa valeur et le CUMP se calculent.</p>
        <p class="mb-3">Dans ce fichier, la ligne 5 contient (Excel en français) :</p>
        <code class="{{ $code }}">Coût de la sortie F5 : =E5*I4</code>
        <code class="{{ $code }}">Stock G5 : =G4+C5-E5</code>
        <code class="{{ $code }}">Valeur H5 : =H4+C5*D5-F5</code>
        <code class="{{ $code }}">CUMP I5 : =SI(G5&gt;0;H5/G5;I4)</code>

        <h2 id="stokito" class="{{ $h2 }}">Et dans Stokito ?</h2>
        <p class="mb-5">Stokito <strong class="text-zinc-900">ne calcule pas le CUMP ni le FIFO</strong>. Chaque produit garde un prix d’achat, mis à jour avec celui du dernier bon de commande reçu, et c’est ce prix qui sert à la marge et à la valeur du stock. Pour une valorisation comptable en CUMP, utilisez la calculatrice ou le fichier ci-dessus.</p>
        <p class="mb-5">Stokito suit en revanche les entrées et les sorties : le stock monte à la réception d’un <a href="{{ route('seo.bon-de-commande') }}" class="{{ $a }}">bon de commande</a> et baisse à la livraison. Voir aussi l’<a href="{{ route('seo.inventaire') }}" class="{{ $a }}">inventaire de stock</a>, le <a href="{{ route('seo.calcul-marge') }}" class="{{ $a }}">calcul de marge</a>, le <a href="{{ route('seo.stock-securite') }}" class="{{ $a }}">stock de sécurité</a> et le <a href="{{ route('seo.logiciel-gratuit') }}" class="{{ $a }}">logiciel de gestion de stock gratuit</a>.</p>
        <p class="mb-5"><a href="{{ route('register') }}" class="inline-flex items-center h-12 px-6 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold hover:bg-[#ffd633]">Créer mon compte gratuit</a></p>

        <p class="mb-5">Pour approfondir : <a href="{{ route('blog.show', 'rotation-des-stocks-formule-calcul') }}" class="{{ $a }}">taux de rotation des stocks</a> et <a href="{{ route('blog.show', 'stock-dormant-surstock-comment-reduire') }}" class="{{ $a }}">stock dormant et surstock</a>. Pour piloter votre stock : <a href="{{ route('blog.show', 'indicateurs-gestion-de-stock-kpi-formules') }}" class="{{ $a }}">les 8 indicateurs de gestion de stock (KPI)</a>. Voir aussi : <a href="{{ route('blog.show', 'bfr-besoin-en-fonds-de-roulement-commerce-calcul') }}" class="{{ $a }}">BFR d’un commerce</a>.</p>

        <h2 id="faq" class="{{ $h2 }}">Questions fréquentes sur le CUMP</h2>
        <div class="divide-y divide-zinc-200 rounded-xl border border-zinc-200 bg-white" x-data="{ open: 0 }">
            @foreach ($faqs as $i => [$q, $ans])
                <div>
                    <button type="button" @click="open = open === {{ $i }} ? null : {{ $i }}" class="w-full flex items-center gap-4 px-5 py-4 text-start font-semibold text-zinc-900">
                        <span class="flex-1">{{ $q }}</span><span class="text-xl leading-none text-zinc-400" x-text="open === {{ $i }} ? '−' : '+'">+</span>
                    </button>
                    <div x-show="open === {{ $i }}" @if ($i !== 0) x-cloak @endif class="px-5 pb-5 text-[16px] text-zinc-600">{{ $ans }}</div>
                </div>
            @endforeach
        </div>
        <p class="mt-8 text-sm text-zinc-500">Informations générales vérifiées en décembre 2026, pour la comptabilité française. Cette page ne remplace pas l’avis d’un expert-comptable.</p>
    </article>
</div>
@endcomponent
