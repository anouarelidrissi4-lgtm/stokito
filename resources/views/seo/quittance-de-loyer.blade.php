{{-- SEO tool page (FR), 2026-12-14 — Semrush FR: « quittance de loyer » 33 100 (KD 36) + ~80 variants (modèle 5 400, gratuit/pdf/en ligne/à remplir 2 900-1 600, KD 11-23),
     « combien de temps garder les quittances de loyer » 880 + 590 (KD 18). Volume tool: the audience is landlords, not Stokito's core trade customers.
     Sources read on 2026-12-14 (all Service-Public; Légifrance returned 403 so the law articles are cited from Service-Public only):
     F35247 « Quittance de loyer : comment l'obtenir ? » (vérifié 25 août 2025), F19134 « Durée de conservation des papiers » (vérifié 18 novembre 2026),
     F479 « délai de prescription d'une dette de loyer » (vérifié 10 avril 2025), R54103 (modèle, content is interactive, not read).
     Not verified, so not claimed: whether a quittance is accepted as proof of address; the exact list of mentions (only « loyer et charges distingués » is official). --}}
@php
    $url = route('seo.quittance');
    $sp = 'https://www.service-public.gouv.fr/particuliers/vosdroits/F35247';
    $sp2 = 'https://www.service-public.gouv.fr/particuliers/vosdroits/F19134';
    $sp3 = 'https://www.service-public.gouv.fr/particuliers/vosdroits/F479';
    $faqs = [
        ['Qu’est-ce qu’une quittance de loyer ?', 'C’est un document qui atteste que le locataire a payé intégralement le loyer et les charges (Service-Public). Elle précise le détail des sommes versées, en distinguant le loyer et les charges.'],
        ['Le propriétaire est-il obligé de donner une quittance de loyer ?', 'Oui, mais sur demande : le propriétaire, l’agence immobilière ou le bailleur social doit la remettre gratuitement quand le locataire la réclame (Service-Public, loi du 6 juillet 1989, article 21).'],
        ['Peut-on envoyer la quittance de loyer par e-mail ?', 'Oui, à condition que le locataire ait donné son accord (Service-Public).'],
        ['Que faire si le locataire ne paie qu’une partie du loyer ?', 'Le bailleur doit alors remettre un reçu, et non une quittance (Service-Public). Cochez « Paiement partiel » dans le générateur : le document devient un reçu de loyer avec le reste dû.'],
        ['Combien de temps faut-il garder les quittances de loyer ?', 'Pour une résidence principale louée vide ou meublée, Service-Public indique la durée de la location + 3 ans. Le bailleur peut réclamer les loyers et charges impayés pendant 3 ans, et le locataire peut récupérer un trop-versé de charges dans le même délai.'],
        ['Ce modèle est-il gratuit ?', 'Oui : vous remplissez le formulaire et téléchargez le PDF sans inscription et sans limite. Le document est fabriqué dans votre navigateur : ce que vous saisissez n’est pas envoyé à notre serveur.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Générateur de facture PDF', 'item' => route('seo.generateur-facture')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => 'Quittance de loyer', 'item' => $url],
            ],
        ],
        [
            '@type' => 'WebApplication',
            'name' => 'Générateur de quittance de loyer PDF',
            'url' => $url,
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Tous (navigateur web)',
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
    $input = 'mt-1 w-full min-w-0 h-11 rounded-lg border border-zinc-300 bg-white px-3 text-zinc-900';
    $area = 'mt-1 w-full min-w-0 rounded-lg border border-zinc-300 bg-white px-3 py-2 text-zinc-900';
@endphp
@component('layouts.public', [
    'title' => 'Quittance de loyer gratuite : modèle PDF à remplir en ligne',
    'description' => 'Quittance de loyer gratuite : remplissez le modèle en ligne, le montant s’écrit en lettres, téléchargez le PDF. Sans inscription. Règles et durée de conservation.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    <script>
(function () {
    /* Quittance de loyer : formulaire + PDF dans le navigateur (jsPDF). Rien n'est envoyé au serveur. */
    var U = ['zéro', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf', 'dix', 'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize'];
    var T = ['', '', 'vingt', 'trente', 'quarante', 'cinquante', 'soixante'];

    function sous20(n) {
        return n < 17 ? U[n] : 'dix-' + U[n - 10];
    }

    function sous100(n, pluriel) {
        if (n < 20) { return sous20(n); }
        var d = Math.floor(n / 10), u = n % 10;
        if (d === 7) { return u === 1 ? 'soixante-et-onze' : 'soixante-' + sous20(10 + u); }
        if (d === 9) { return 'quatre-vingt-' + sous20(10 + u); }
        if (d === 8) { return u === 0 ? (pluriel ? 'quatre-vingts' : 'quatre-vingt') : 'quatre-vingt-' + U[u]; }
        return T[d] + (u === 0 ? '' : u === 1 ? '-et-un' : '-' + U[u]);
    }

    // pluriel: « cents » and « quatre-vingts » take an s only when nothing follows, or when a noun (million, milliard) follows
    function sous1000(n, pluriel) {
        var h = Math.floor(n / 100), r = n % 100;
        if (h === 0) { return sous100(r, pluriel); }
        var cent = h === 1 ? 'cent' : U[h] + ' cent' + (r === 0 && pluriel ? 's' : '');
        return r === 0 ? cent : cent + ' ' + sous100(r, pluriel);
    }

    function nombre(n) {
        if (n === 0) { return 'zéro'; }
        var g = [Math.floor(n / 1e9) % 1000, Math.floor(n / 1e6) % 1000, Math.floor(n / 1e3) % 1000, n % 1000], out = [];
        if (g[0]) { out.push(g[0] === 1 ? 'un milliard' : sous1000(g[0], true) + ' milliards'); }
        if (g[1]) { out.push(g[1] === 1 ? 'un million' : sous1000(g[1], true) + ' millions'); }
        if (g[2]) { out.push(g[2] === 1 ? 'mille' : sous1000(g[2], false) + ' mille'); }
        if (g[3]) { out.push(sous1000(g[3], true)); }
        return out.join(' ');
    }

    // « 1250,5 », « 1 250.50 », « 1250 » -> { euros, cents } or null
    function lire(texte) {
        var t = String(texte || '').replace(/[\s\u00a0\u202f€]/g, '').replace(',', '.');
        if (!/^\d{1,12}(\.\d{1,2})?$/.test(t)) { return null; }
        var p = t.split('.');
        var c = p[1] ? parseInt((p[1] + '0').slice(0, 2), 10) : 0;
        return { euros: parseInt(p[0], 10), cents: c };
    }

    function enLettres(m) {
        var e = m.euros, unite = e > 1 ? 'euros' : 'euro';
        if (e >= 1e6 && e % 1e6 === 0) { unite = 'd’' + unite; }
        var s = nombre(e) + ' ' + unite;
        if (m.cents) { s += ' et ' + nombre(m.cents) + ' ' + (m.cents > 1 ? 'centimes' : 'centime'); }
        return s;
    }


    var KEY = 'stk_quittance_loyer_v1';
    var SAVED = ['bailleur', 'bailleurAdresse', 'locataire', 'logement', 'loyer', 'charges', 'mode', 'lieu'];

    /* "650", "650,50", "1 250.5" -> centimes (entier) ou null */
    function cents(texte) {
        var m = lire(texte);
        return m ? m.euros * 100 + m.cents : null;
    }

    function parts(total) {
        return { euros: Math.floor(total / 100), cents: total % 100 };
    }

    function argent(total) {
        var p = parts(total);
        return String(p.euros).replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ',' + (p.cents < 10 ? '0' : '') + p.cents + ' €';
    }

    function z(n) { return (n < 10 ? '0' : '') + n; }

    function frDate(iso) {
        var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
        return m ? m[3] + '/' + m[2] + '/' + m[1] : '';
    }

    /* "2026-11" -> { debut: "01/11/2026", fin: "30/11/2026" } ou null */
    function periode(mois) {
        var m = /^(\d{4})-(\d{2})$/.exec(mois || '');
        if (!m) { return null; }
        var y = +m[1], mo = +m[2];
        if (mo < 1 || mo > 12) { return null; }
        return { debut: '01/' + m[2] + '/' + m[1], fin: z(new Date(y, mo, 0).getDate()) + '/' + m[2] + '/' + m[1] };
    }

    function moisPrecedent() {
        var d = new Date();
        d.setDate(1);
        d.setMonth(d.getMonth() - 1);
        return d.getFullYear() + '-' + z(d.getMonth() + 1);
    }

    function aujourdhui() {
        var d = new Date();
        return d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate());
    }

    var MODES = { virement: 'par virement', cheque: 'par chèque', especes: 'en espèces', prelevement: 'par prélèvement' };

    /* the sentences of the document, shared by the PDF and the tests */
    function textes(s) {
        var p = periode(s.mois), loyer = cents(s.loyer), charges = s.charges === '' ? 0 : cents(s.charges);
        var total = loyer + charges, partiel = !!s.partiel, paye = partiel ? cents(s.paye) : total;
        var qui = partiel ? 'recu' : 'quittance';
        var out = {
            titre: partiel ? 'REÇU DE LOYER' : 'QUITTANCE DE LOYER',
            periode: 'Période : du ' + p.debut + ' au ' + p.fin,
            total: total, paye: paye, reste: total - paye,
            enLettres: enLettres(parts(paye))
        };
        out.declaration = 'Je soussigné(e) ' + s.bailleur + ', propriétaire du logement désigné ci-dessus, reconnais avoir reçu de ' + s.locataire +
            ' la somme de ' + out.enLettres + ' (' + argent(paye) + ')' + (s.datePaiement ? ' le ' + frDate(s.datePaiement) : '') + (MODES[s.mode] ? ', ' + MODES[s.mode] : '') +
            (partiel
                ? ', à valoir sur le loyer et les charges de la période du ' + p.debut + ' au ' + p.fin + '. Il reste dû ' + argent(total - paye) + ' sur cette période. Ce reçu ne vaut pas quittance du loyer de cette période.'
                : ', au titre du loyer et des charges de la période du ' + p.debut + ' au ' + p.fin + ', et lui en donne quittance.');
        out.fichier = qui + '-loyer-' + s.mois + '.pdf';

        return out;
    }

    /* Windows-1252 only in the standard PDF fonts: anything else is replaced and reported */
    var EXTRA = '€‚ƒ„…†‡ˆ‰Š‹ŒŽ‘’“”•–—˜™š›œžŸ';
    function clean(str, report) {
        return String(str == null ? '' : str).replace(/[\u00a0\u2000-\u200b\u202f]/g, ' ').replace(/\t/g, ' ').replace(/\r/g, '')
            .replace(/[^\n\x20-\x7e¡-ÿ]/g, function (ch) {
                if (EXTRA.indexOf(ch) > -1) { return ch; }
                if (report) { report.lost = true; }
                return '?';
            });
    }

    function pdf(s) {
        var t = textes(s), report = { lost: false };
        var x = function (v) { return clean(v, report); };
        var doc = new window.jspdf.jsPDF({ unit: 'mm', format: 'a4', compress: true });
        var W = 210, M = 18, R = W - M, y = 0;
        var INK = [24, 24, 27], GREY = [113, 113, 122], LINE = [212, 212, 216];

        function font(size, bold, color) {
            doc.setFont('helvetica', bold ? 'bold' : 'normal');
            doc.setFontSize(size);
            doc.setTextColor.apply(doc, color || INK);
        }
        function lines(text, width) { return doc.splitTextToSize(x(text), width); }
        function block(text, px, py, width, size, bold, color, step) {
            font(size, bold, color);
            var out = lines(text, width);
            out.forEach(function (l, i) { doc.text(l, px, py + i * step); });
            return out.length * step;
        }

        font(22, true);
        doc.text(t.titre, M, 28);
        doc.setDrawColor(24, 24, 27);
        doc.setLineWidth(0.8);
        doc.line(M, 32, M + 24, 32);
        font(11, false, GREY);
        doc.text(x(t.periode), M, 40);

        var colW = (R - M - 8) / 2, top = 52;
        font(8, true, GREY); doc.text('BAILLEUR (PROPRIÉTAIRE)', M, top);
        doc.text('LOCATAIRE', M + colW + 8, top);
        var h1 = block(s.bailleur, M, top + 6, colW, 11, true, INK, 5);
        h1 += block(s.bailleurAdresse, M, top + 6 + h1, colW, 10, false, INK, 4.6);
        var h2 = block(s.locataire, M + colW + 8, top + 6, colW, 11, true, INK, 5);
        y = top + 6 + Math.max(h1, h2) + 8;

        font(8, true, GREY); doc.text('LOGEMENT LOUÉ', M, y);
        y += 6 + block(s.logement, M, y + 6, R - M, 10, false, INK, 4.6) + 8;

        /* detail of the sums: rent and charges are shown separately */
        var rows = [['Loyer (hors charges)', cents(s.loyer)], ['Charges', s.charges === '' ? 0 : cents(s.charges)]];
        font(8, true, GREY); doc.text('DÉTAIL DES SOMMES', M, y); y += 4;
        doc.setDrawColor.apply(doc, LINE); doc.setLineWidth(0.3);
        rows.forEach(function (r) {
            y += 7;
            font(10.5, false); doc.text(r[0], M, y); doc.text(x(argent(r[1])), R, y, { align: 'right' });
            doc.line(M, y + 2.5, R, y + 2.5);
        });
        y += 8;
        font(11, true); doc.text(s.partiel ? 'Total dû pour la période' : 'Total du loyer et des charges', M, y); doc.text(x(argent(t.total)), R, y, { align: 'right' });
        if (s.partiel) {
            y += 7; font(10.5, false); doc.text('Montant reçu', M, y); doc.text(x(argent(t.paye)), R, y, { align: 'right' });
            y += 7; font(11, true); doc.text('Reste dû', M, y); doc.text(x(argent(t.reste)), R, y, { align: 'right' });
        }
        y += 12;

        y += block(t.declaration, M, y, R - M, 10.5, false, INK, 5.2) + 8;

        var fait = 'Fait à ' + (s.lieu ? s.lieu : '…………………') + ', le ' + frDate(s.dateQuittance);
        font(10.5, false); doc.text(x(fait), M, y);
        y += 8;
        doc.setDrawColor.apply(doc, LINE);
        doc.rect(R - 70, y, 70, 32);
        font(8, false, GREY); doc.text('Signature du bailleur', R - 67, y + 5);

        font(8, false, GREY);
        doc.text(x('À conserver pendant la durée de la location + 3 ans.'), M, 280);
        doc.text('Modèle gratuit : stokito.com/quittance-de-loyer', R, 280, { align: 'right' });

        return { doc: doc, file: t.fichier, lost: report.lost };
    }

    function missing(s) {
        var out = [];
        if (!s.bailleur.trim()) { out.push(['bailleur', 'le nom du bailleur']); }
        if (!s.locataire.trim()) { out.push(['locataire', 'le nom du locataire']); }
        if (!s.logement.trim()) { out.push(['logement', 'l’adresse du logement']); }
        if (!periode(s.mois)) { out.push(['mois', 'le mois']); }
        if (cents(s.loyer) === null || cents(s.loyer) === 0) { out.push(['loyer', 'le loyer (par exemple 650 ou 650,50)']); }
        if (s.charges !== '' && cents(s.charges) === null) { out.push(['charges', 'les charges (un nombre, ou rien)']); }
        if (s.partiel) {
            var tot = (cents(s.loyer) || 0) + (s.charges === '' ? 0 : (cents(s.charges) || 0)), p = cents(s.paye);
            if (p === null || p === 0 || p >= tot) { out.push(['paye', 'le montant reçu, inférieur au total dû']); }
        }
        return out;
    }

    if (typeof window !== 'undefined') {
        window.stkQuittanceApp = function () {
            var base = { bailleur: '', bailleurAdresse: '', locataire: '', logement: '', loyer: '', charges: '', mode: 'virement', lieu: '' };
            try {
                var saved = JSON.parse(localStorage.getItem(KEY) || '{}');
                SAVED.forEach(function (k) { if (typeof saved[k] === 'string') { base[k] = saved[k]; } });
            } catch (e) { /* private mode: nothing is kept */ }
            return {
                bailleur: base.bailleur, bailleurAdresse: base.bailleurAdresse, locataire: base.locataire, logement: base.logement,
                loyer: base.loyer, charges: base.charges, mode: base.mode, lieu: base.lieu,
                mois: moisPrecedent(), datePaiement: aujourdhui(), dateQuittance: aujourdhui(), partiel: false, paye: '',
                message: '', erreur: false,
                get t() {
                    var l = cents(this.loyer), c = this.charges === '' ? 0 : cents(this.charges);
                    return l === null || c === null ? null : l + c;
                },
                get totalTexte() { return this.t === null ? '—' : argent(this.t); },
                get lettres() { return this.t === null || this.t === 0 ? '' : enLettres(parts(this.t)); },
                etat: function () {
                    return { bailleur: this.bailleur, bailleurAdresse: this.bailleurAdresse, locataire: this.locataire, logement: this.logement,
                        loyer: this.loyer, charges: this.charges, mode: this.mode, lieu: this.lieu, mois: this.mois, datePaiement: this.datePaiement,
                        dateQuittance: this.dateQuittance, partiel: this.partiel, paye: this.paye };
                },
                telecharger: function () {
                    var s = this.etat(), m = missing(s), self = this;
                    if (m.length) {
                        this.erreur = true;
                        this.message = 'Il manque : ' + m.map(function (a) { return a[1]; }).join(', ') + '.';
                        var el = document.getElementById('q-' + m[0][0]);
                        if (el) { el.focus(); }
                        return;
                    }
                    if (!window.jspdf) {
                        this.erreur = true;
                        this.message = 'Le module PDF n’a pas fini de charger : réessayez dans une seconde.';
                        return;
                    }
                    try {
                        var r = pdf(s);
                        r.doc.save(r.file);
                        this.erreur = false;
                        this.message = r.lost ? 'PDF téléchargé. Attention : certains caractères (arabe, emoji…) ne sont pas pris en charge et ont été remplacés par « ? ».' : 'PDF téléchargé : ' + r.file;
                        try {
                            var keep = {};
                            SAVED.forEach(function (k) { keep[k] = self[k]; });
                            localStorage.setItem(KEY, JSON.stringify(keep));
                        } catch (e) { /* ignore */ }
                        if (window.dataLayer) { window.dataLayer.push({ event: 'quittance_pdf_download' }); }
                    } catch (e) {
                        if (window.console) { console.error(e); }
                        this.erreur = true;
                        this.message = 'Le PDF n’a pas pu être créé. Rechargez la page et réessayez.';
                    }
                },
                effacer: function () {
                    try { localStorage.removeItem(KEY); } catch (e) { /* ignore */ }
                    this.bailleur = this.bailleurAdresse = this.locataire = this.logement = this.loyer = this.charges = this.lieu = '';
                    this.message = '';
                }
            };
        };
    }

    if (typeof module !== 'undefined') { module.exports = { cents: cents, argent: argent, periode: periode, textes: textes, missing: missing, enLettres: enLettres, lire: lire, parts: parts }; }
})();
    </script>

    <section class="bg-zinc-900 text-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400">
                <a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span>
                <a href="{{ route('seo.generateur-facture') }}" class="hover:text-white">Générateur de facture PDF</a> <span aria-hidden="true">/</span>
                <span class="text-zinc-300">Quittance de loyer</span>
            </nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">Gratuit · sans inscription · PDF à télécharger</p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Quittance de loyer : <span class="text-amber-300">modèle gratuit à remplir</span></h1>
            <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Remplissez les informations du bailleur, du locataire et du loyer : la quittance se prépare avec le <strong class="text-white">montant en lettres</strong>, le loyer et les charges séparés. Téléchargez-la en PDF.</p>
        </div>
    </section>

    <section id="generateur" class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 scroll-mt-24" x-data="stkQuittanceApp()">
        <form class="rounded-2xl border border-zinc-200 bg-white p-4 sm:p-8 shadow-lg" @submit.prevent="telecharger()" novalidate>
            <h2 class="text-xl font-bold text-zinc-900">Générer ma quittance de loyer</h2>
            <p class="mt-1 text-sm text-zinc-500">Vos informations restent dans votre navigateur. Les noms et adresses sont gardés sur cet appareil pour le mois suivant ; « Effacer » les supprime.</p>

            <div class="mt-5 grid sm:grid-cols-2 gap-3 text-sm font-semibold text-zinc-700">
                <label class="block">Nom du bailleur (propriétaire)<input id="q-bailleur" type="text" x-model="bailleur" maxlength="80" autocomplete="off" class="{{ $input }}"></label>
                <label class="block">Nom du locataire<input id="q-locataire" type="text" x-model="locataire" maxlength="80" autocomplete="off" class="{{ $input }}"></label>
                <label class="block">Adresse du bailleur <span class="font-normal text-zinc-500">(facultatif)</span><textarea x-model="bailleurAdresse" rows="2" maxlength="160" class="{{ $area }}"></textarea></label>
                <label class="block">Adresse du logement loué<textarea id="q-logement" x-model="logement" rows="2" maxlength="160" class="{{ $area }}"></textarea></label>
            </div>

            <div class="mt-3 grid grid-cols-2 sm:grid-cols-3 gap-3 text-sm font-semibold text-zinc-700">
                <label class="block col-span-2 sm:col-span-1">Mois de la quittance<input id="q-mois" type="month" x-model="mois" class="{{ $input }}"></label>
                <label class="block">Loyer hors charges (€)<input id="q-loyer" type="text" inputmode="decimal" x-model="loyer" placeholder="650" autocomplete="off" class="{{ $input }}"></label>
                <label class="block">Charges (€)<input id="q-charges" type="text" inputmode="decimal" x-model="charges" placeholder="50" autocomplete="off" class="{{ $input }}"></label>
            </div>

            <div class="mt-3 grid grid-cols-2 sm:grid-cols-3 gap-3 text-sm font-semibold text-zinc-700">
                <label class="block">Date du paiement<input type="date" x-model="datePaiement" class="{{ $input }}"></label>
                <label class="block">Mode de paiement
                    <select x-model="mode" class="{{ $input }}">
                        <option value="virement">Virement</option>
                        <option value="cheque">Chèque</option>
                        <option value="especes">Espèces</option>
                        <option value="prelevement">Prélèvement</option>
                    </select>
                </label>
                <label class="block col-span-2 sm:col-span-1">Fait à<input type="text" x-model="lieu" maxlength="40" placeholder="Lyon" autocomplete="off" class="{{ $input }}"></label>
                <label class="block">Date de la quittance<input type="date" x-model="dateQuittance" class="{{ $input }}"></label>
            </div>

            <label class="mt-4 flex items-start gap-2 text-sm text-zinc-700"><input type="checkbox" x-model="partiel" class="mt-1 rounded border-zinc-400"><span><strong class="text-zinc-900">Paiement partiel</strong> : le locataire n’a payé qu’une partie. Le document devient un reçu de loyer.</span></label>
            <label class="mt-3 block text-sm font-semibold text-zinc-700 sm:max-w-xs" x-show="partiel" x-cloak>Montant reçu (€)<input id="q-paye" type="text" inputmode="decimal" x-model="paye" autocomplete="off" class="{{ $input }}"></label>

            <div class="mt-6 rounded-xl bg-[#ffcc00] p-4 text-zinc-900" aria-live="polite">
                <p class="text-sm font-bold">Total du loyer et des charges : <span x-text="totalTexte">700,00 €</span></p>
                <p class="mt-1 text-base font-extrabold leading-snug break-words" x-text="lettres || 'Entrez le loyer pour voir le montant en lettres.'">sept cents euros</p>
            </div>

            <div class="mt-5 flex flex-wrap items-center gap-3">
                <button type="submit" class="h-12 px-6 rounded-lg bg-zinc-900 text-white font-semibold hover:bg-zinc-700">Télécharger la quittance (PDF)</button>
                <button type="button" @click="effacer()" class="h-12 px-4 rounded-lg border border-zinc-300 font-semibold text-zinc-700 hover:bg-zinc-100">Effacer</button>
            </div>
            <p class="mt-3 text-sm font-semibold" :class="erreur ? 'text-red-600' : 'text-green-700'" x-show="message" x-text="message" role="status" x-cloak></p>
            <p class="mt-3 text-sm text-zinc-500">Ce modèle aide à mettre en forme le document ; le bailleur reste responsable de son contenu.</p>
        </form>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700">

        <h2 id="definition" class="mt-4 mb-5 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24">Qu’est-ce qu’une quittance de loyer ?</h2>
        <p class="mb-5">Une quittance de loyer est un document qui <strong class="text-zinc-900">atteste que le locataire a payé intégralement le loyer et les charges</strong> (<a href="{{ $sp }}" class="{{ $a }}" rel="noopener" target="_blank">Service-Public</a>). Elle sert de preuve de paiement : le locataire la garde, le bailleur en conserve la trace.</p>

        <h2 id="obligation" class="{{ $h2 }}">Le propriétaire doit-il donner une quittance de loyer ?</h2>
        <p class="mb-5">Oui, <strong class="text-zinc-900">quand le locataire la demande</strong>. Le propriétaire, l’agence immobilière ou le bailleur social doit la remettre <a href="{{ $sp }}" class="{{ $a }}" rel="noopener" target="_blank">gratuitement</a>. Le texte de référence est l’article 21 de la loi du 6 juillet 1989 sur les rapports locatifs.</p>
        <div class="{{ $box }}"><strong class="text-zinc-900">Par e-mail :</strong> le bailleur peut envoyer la quittance au format électronique, à condition que le locataire ait donné son accord.</div>

        <h2 id="mentions" class="{{ $h2 }}">Que doit contenir une quittance de loyer ?</h2>
        <p class="mb-5">Service-Public précise un point : la quittance doit <strong class="text-zinc-900">détailler les sommes versées, en distinguant le loyer et les charges</strong>. Le modèle de cette page le fait dans un tableau.</p>
        <p class="mb-3">Pour le reste, les modèles courants ajoutent :</p>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li>le nom et l’adresse du bailleur, le nom du locataire ;</li>
            <li>l’adresse du logement loué ;</li>
            <li>la période concernée (le mois) ;</li>
            <li>le montant payé, en chiffres et en lettres, et la date du paiement ;</li>
            <li>le lieu, la date et la signature du bailleur.</li>
        </ul>
        <p class="mb-5 text-[15px] text-zinc-500">Cette liste est un usage courant : aucune liste officielle de mentions n’est reprise ici.</p>

        <h2 id="partiel" class="{{ $h2 }}">Quittance ou reçu : si le locataire ne paie qu’une partie</h2>
        <p class="mb-5">Quand le loyer n’est payé qu’en partie, le bailleur doit remettre un <strong class="text-zinc-900">reçu</strong> et non une quittance (<a href="{{ $sp }}" class="{{ $a }}" rel="noopener" target="_blank">Service-Public</a>). Dans le générateur, cochez « Paiement partiel » : le titre devient « Reçu de loyer », avec le montant reçu et le reste dû. Quand le solde est payé, établissez la quittance du mois.</p>

        <h2 id="conservation" class="{{ $h2 }}">Combien de temps garder les quittances de loyer ?</h2>
        <p class="mb-5">Pour une résidence principale louée vide ou meublée, <a href="{{ $sp2 }}" class="{{ $a }}" rel="noopener" target="_blank">Service-Public indique</a> : <strong class="text-zinc-900">durée de la location + 3 ans</strong>. C’est aussi la durée pendant laquelle le propriétaire peut <a href="{{ $sp3 }}" class="{{ $a }}" rel="noopener" target="_blank">réclamer des loyers ou charges impayés</a>, et pendant laquelle le locataire peut récupérer un trop-versé de charges.</p>
        <p class="mb-5">Exemple : une location de janvier 2024 à juin 2026 se conserve jusqu’en juin 2029.</p>

        <h2 id="stokito" class="{{ $h2 }}">Vous encaissez des paiements de clients ?</h2>
        <p class="mb-5">Ce générateur fait un document à la fois et ne suit pas vos loyers. Si vous êtes commerçant ou artisan et que vous devez établir des <a href="{{ route('seo.generateur-facture') }}" class="{{ $a }}">factures</a>, des devis ou des bons de livraison, suivre les règlements et le stock, c’est le métier de Stokito. Stokito ne gère pas les baux ni les quittances de loyer.</p>
        <p class="mb-5"><a href="{{ route('register') }}" class="inline-flex items-center h-12 px-6 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold hover:bg-[#ffd633]">Créer mon compte gratuit</a></p>

        <h2 id="faq" class="{{ $h2 }}">Questions fréquentes sur la quittance de loyer</h2>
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
        <p class="mt-8 text-sm text-zinc-500">Informations vérifiées en décembre 2026 sur Service-Public (fiches <a href="{{ $sp }}" class="underline" rel="noopener" target="_blank">F35247</a>, <a href="{{ $sp2 }}" class="underline" rel="noopener" target="_blank">F19134</a> et <a href="{{ $sp3 }}" class="underline" rel="noopener" target="_blank">F479</a>), pour les logements d’habitation en France. Cette page ne remplace pas l’avis d’un professionnel du droit.</p>
    </article>
</div>
<script src="/js/jspdf-4.2.1.min.js" defer></script>
@endcomponent
