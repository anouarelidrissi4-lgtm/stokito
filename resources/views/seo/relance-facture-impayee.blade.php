{{-- SEO tool page (FR), 2026-12-14 — Semrush FR: « relance facture impayée » 1 600 (KD 28), « lettre de relance » 720 (KD 10) + variants.
     Sources read on 2026-12-14 (all Service-Public Entreprendre; Légifrance and economie.gouv.fr return 403 to our fetcher, so the law articles are cited from Service-Public only):
     F23211 « Délais de paiement entre professionnels et pénalités de retard » (vérifié 07 août 2026), F38586 « Recouvrement amiable : relance et mise en demeure de payer » (vérifié 27 novembre 2024),
     F38156 « Recouvrement judiciaire : injonction de payer en France et en Europe » (vérifié 01 septembre 2026).
     Not verified, so not claimed: prescription durations, the exact length of a « délai de grâce » in a mise en demeure (the 8 days of the model are an editable usage, not a legal rule), how penalties are computed on a TTC amount.
     Stokito facts checked in app/Support/Relance.php, DocumentSender::relance, RelancerFactures (J+7 / J+30, option « Relances automatiques » in Ma Société). --}}
@php
    $url = route('seo.relance');
    $sp1 = 'https://entreprendre.service-public.gouv.fr/vosdroits/F23211';
    $sp2 = 'https://entreprendre.service-public.gouv.fr/vosdroits/F38586';
    $sp3 = 'https://entreprendre.service-public.gouv.fr/vosdroits/F38156';
    $faqs = [
        ['Comment relancer une facture impayée ?', 'Commencez par un rappel simple, par téléphone ou par écrit : il suffit quand l’impayé vient d’un oubli ou d’une difficulté passagère. Si ce rappel reste sans effet, envoyez une mise en demeure, puis, en dernier recours, saisissez le tribunal (injonction de payer par exemple). Service-Public précise que la relance et la mise en demeure ne sont pas obligatoires.'],
        ['Quand relancer un client qui n’a pas payé ?', 'Le paiement devient exigible à la fin du délai de paiement, et Service-Public conseille de réagir rapidement. Aucune règle ne fixe de date pour le premier rappel : beaucoup d’entreprises le font dès l’échéance dépassée.'],
        ['La mise en demeure est-elle obligatoire avant d’aller au tribunal ?', 'Non, sauf cas particuliers (Service-Public). Par exemple, le sous-traitant doit mettre en demeure l’entrepreneur principal avant de pouvoir réclamer son paiement au maître d’ouvrage. En pratique, la lettre de mise en demeure fait partie des pièces à joindre à une demande d’injonction de payer.'],
        ['Faut-il envoyer la mise en demeure en recommandé ?', 'Service-Public cite trois façons de mettre en demeure : une sommation par commissaire de justice, une lettre recommandée avec accusé de réception rédigée en termes assez clairs et formels, ou une clause du contrat qui prévoit que le débiteur est mis en demeure par la seule exigibilité du paiement. La lettre recommandée est la plus courante pour une petite créance.'],
        ['Quelles pénalités de retard et quelle indemnité réclamer à un client professionnel ?', 'Les pénalités de retard courent chaque jour à partir du lendemain de la date de règlement indiquée sur la facture, sans relance ni mise en demeure. Leur taux ne peut pas être inférieur à 3 fois le taux de l’intérêt légal ; le Code de commerce recommande le taux directeur de la BCE majoré de 10 points. S’y ajoute une indemnité forfaitaire de 40 € par facture impayée. Les deux doivent figurer dans vos conditions générales de vente, et l’indemnité aussi sur vos factures.'],
        ['Que faire si le client conteste la facture ?', 'Quand l’impayé vient d’un différend, Service-Public indique qu’il n’est pas nécessaire de relancer : il faut d’abord trouver une solution au litige avec le client, avant de lancer un recouvrement amiable.'],
        ['Ce modèle de lettre est-il gratuit ?', 'Oui : vous remplissez le formulaire, puis vous copiez le texte ou téléchargez le PDF, sans inscription et sans limite. La lettre est fabriquée dans votre navigateur : ce que vous saisissez n’est pas envoyé à notre serveur.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Générateur de facture PDF', 'item' => route('seo.generateur-facture')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => 'Relance facture impayée', 'item' => $url],
            ],
        ],
        [
            '@type' => 'WebApplication',
            'name' => 'Générateur de lettre de relance de facture impayée',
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
    'title' => 'Relance facture impayée : lettre de relance et mise en demeure (PDF)',
    'description' => 'Relance de facture impayée : générez gratuitement la lettre de rappel, de 2e relance ou de mise en demeure en PDF. Délais, pénalités et indemnité de 40 € expliqués.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    <script>
(function () {
    /* Relance de facture impayée : formulaire + lettre PDF dans le navigateur (jsPDF). Rien n'est envoyé au serveur. */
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

    function aujourdhui() {
        var d = new Date();
        return d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate());
    }

    var KEY = 'stk_relance_facture_v1';
    var SAVED = ['vendeur', 'vendeurAdresse', 'lieu'];

    /* days between two ISO dates (yyyy-mm-dd), or null */
    function jours(a, b) {
        var m1 = /^(\d{4})-(\d{2})-(\d{2})$/.exec(a || ''), m2 = /^(\d{4})-(\d{2})-(\d{2})$/.exec(b || '');
        if (!m1 || !m2) { return null; }
        return Math.round((Date.UTC(+m2[1], +m2[2] - 1, +m2[3]) - Date.UTC(+m1[1], +m1[2] - 1, +m1[3])) / 86400000);
    }

    function plur(n, mot) { return n + ' ' + mot + (n > 1 ? 's' : ''); }

    function vide(v, defaut) { return String(v || '').trim() || defaut; }

    var NIVEAUX = {
        1: { nom: 'Rappel de paiement', fichier: 'rappel-paiement' },
        2: { nom: 'Deuxième relance', fichier: 'relance-2' },
        3: { nom: 'Mise en demeure de payer', fichier: 'mise-en-demeure' }
    };

    /* the sentences of the letter, shared by the preview, the copy button, the PDF and the tests.
       Empty fields show « … » so the preview is readable while the form is being filled. */
    function textes(s) {
        var niv = +s.niveau === 3 ? 3 : +s.niveau === 2 ? 2 : 1;
        var pro = s.clientType !== 'particulier';
        var reste = cents(s.reste);
        var montant = reste === null ? '… €' : argent(reste);
        var num = vide(s.numero, '…');
        var df = frDate(s.dateFacture) || '…';
        var ech = frDate(s.echeance) || '…';
        var nj = jours(s.echeance, s.dateCourrier);
        var retard = nj !== null && nj > 0 ? ' (' + plur(nj, 'jour') + ' de retard)' : '';
        var delai = Math.max(1, Math.min(60, parseInt(s.delai, 10) || 8));
        var prec = frDate(s.precedente);
        var facture = 'la facture n° ' + num + ' du ' + df + ', d’un reste à payer de ' + montant + ', échue le ' + ech;
        var paras = [];

        if (niv === 1) {
            paras.push('Sauf erreur de notre part, ' + facture + ', n’a pas encore été réglée' + retard + '.');
            paras.push('Si votre règlement est déjà parti, merci de ne pas tenir compte de ce courrier. Dans le cas contraire, pourriez-vous nous indiquer la date à laquelle il sera effectué ? Une copie de la facture est jointe.');
            paras.push('Nous restons à votre disposition pour toute question.');
        } else if (niv === 2) {
            paras.push('Malgré notre précédent rappel' + (prec ? ' du ' + prec : '') + ', ' + facture + ', n’a toujours pas été réglée' + retard + '.');
            paras.push('Nous vous demandons de procéder au règlement sous ' + plur(delai, 'jour') + ' à compter de la réception de ce courrier.');
            if (pro && s.cgv) {
                paras.push('Nous vous rappelons qu’entre professionnels, tout retard de paiement entraîne des pénalités de retard et une indemnité forfaitaire de 40 € pour frais de recouvrement, comme le prévoient nos conditions générales de vente et nos factures.');
            }
            paras.push('Si le règlement est déjà parti, merci de ne pas tenir compte de ce courrier. À défaut de paiement dans ce délai, nous vous adresserons une mise en demeure. Une copie de la facture est jointe.');
        } else {
            paras.push('Malgré ' + (prec ? 'nos relances, dont la dernière du ' + prec : 'nos demandes de paiement') + ', ' + facture + ', demeure impayée à ce jour' + retard + '.');
            paras.push('Par la présente, nous vous mettons en demeure de nous régler la somme de ' + montant + (reste ? ' (' + enLettres(parts(reste)) + ')' : '') + ' dans un délai de ' + plur(delai, 'jour') + ' à compter de la réception de ce courrier.');
            if (pro && s.cgv) {
                paras.push('À cette somme s’ajoutent les pénalités de retard, calculées à partir du lendemain de la date d’échéance, ainsi que l’indemnité forfaitaire de 40 € pour frais de recouvrement, prévues par nos conditions générales de vente et par nos factures.');
            }
            paras.push('À défaut de paiement dans ce délai, nous saisirons la juridiction compétente pour obtenir le règlement de cette créance, sans nouvel avis.');
            paras.push('Cette lettre vaut mise en demeure. Une copie de la facture est jointe.');
        }

        var out = {
            niveau: niv,
            nom: NIVEAUX[niv].nom,
            mention: niv === 3 ? 'Lettre recommandée avec accusé de réception' : '',
            objet: 'Objet : ' + (niv === 1 ? 'rappel de paiement' : niv === 2 ? 'deuxième relance' : 'mise en demeure de payer') + ' – facture n° ' + num,
            salutation: 'Madame, Monsieur,',
            paragraphes: paras,
            clotur: niv === 3 ? 'Veuillez agréer, Madame, Monsieur, l’expression de nos salutations distinguées.' : 'Cordialement,',
            pj: 'Pièce jointe : copie de la facture n° ' + num,
            lieuDate: 'Fait à ' + vide(s.lieu, '…………') + ', le ' + (frDate(s.dateCourrier) || '…'),
            signature: vide(s.vendeur, '…'),
            retard: nj,
            delai: delai
        };
        out.fichier = NIVEAUX[niv].fichier + '-facture-' + (String(s.numero || '').replace(/[^A-Za-z0-9_-]+/g, '-').replace(/^-+|-+$/g, '') || 'impayee') + '.pdf';
        var exp = vide(s.vendeur, '[Votre nom ou raison sociale]') + (String(s.vendeurAdresse || '').trim() ? '\n' + String(s.vendeurAdresse).trim() : '');
        var dest = vide(s.client, '[Nom du client]') + (String(s.clientAdresse || '').trim() ? '\n' + String(s.clientAdresse).trim() : '');
        out.texte = [exp, dest, out.lieuDate, (out.mention ? out.mention + '\n' : '') + out.objet, out.salutation].join('\n\n') + '\n\n' +
            paras.join('\n\n') + '\n\n' + out.clotur + '\n' + out.signature + '\n\n' + out.pj;
        return out;
    }

    function missing(s) {
        var out = [], nj = jours(s.echeance, s.dateCourrier);
        if (!String(s.vendeur || '').trim()) { out.push(['vendeur', 'votre nom ou raison sociale']); }
        if (!String(s.client || '').trim()) { out.push(['client', 'le nom du client']); }
        if (!String(s.numero || '').trim()) { out.push(['numero', 'le numéro de la facture']); }
        if (!frDate(s.dateFacture)) { out.push(['dateFacture', 'la date de la facture']); }
        if (!frDate(s.echeance)) { out.push(['echeance', 'la date d’échéance']); }
        else if (nj !== null && nj < 1) { out.push(['echeance', 'une date d’échéance déjà passée']); }
        if (cents(s.reste) === null || cents(s.reste) === 0) { out.push(['reste', 'le reste à payer (par exemple 1 250 ou 1250,50)']); }
        return out;
    }

    /* Windows-1252 only in the standard PDF fonts: anything else is replaced and reported */
    var EXTRA = '€‚ƒ„…†‡ˆ‰Š‹ŒŽ‘’“”•–—˜™š›œžŸ';
    function clean(str, report) {
        return String(str == null ? '' : str).replace(/[  -​ ]/g, ' ').replace(/\t/g, ' ').replace(/\r/g, '')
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
        var W = 210, M = 20, R = W - M, y = 0;
        var INK = [24, 24, 27], GREY = [113, 113, 122];

        function font(size, bold, color) {
            doc.setFont('helvetica', bold ? 'bold' : 'normal');
            doc.setFontSize(size);
            doc.setTextColor.apply(doc, color || INK);
        }
        function block(text, px, py, width, size, bold, color, step) {
            font(size, bold, color);
            var out = doc.splitTextToSize(x(text), width);
            out.forEach(function (l, i) { doc.text(l, px, py + i * step); });
            return out.length * step;
        }

        var h1 = block(vide(s.vendeur, ''), M, 24, 80, 11, true, INK, 5);
        h1 += block(s.vendeurAdresse, M, 24 + h1, 80, 10, false, INK, 4.6);
        var cx = 112;
        var h2 = block(vide(s.client, ''), cx, 46, R - cx, 11, true, INK, 5);
        h2 += block(s.clientAdresse, cx, 46 + h2, R - cx, 10, false, INK, 4.6);
        y = Math.max(24 + h1, 46 + h2) + 12;

        font(10.5, false, GREY); doc.text(x(t.lieuDate), R, y, { align: 'right' });
        y += 12;
        if (t.mention) { font(10.5, true); doc.text(x(t.mention), M, y); y += 7; }
        font(11, true); doc.text(x(t.objet), M, y);
        y += 12;
        font(10.5, false); doc.text(x(t.salutation), M, y);
        y += 9;
        t.paragraphes.forEach(function (p) {
            var h = block(p, M, y, R - M, 10.5, false, INK, 5.4);
            y += h + 4;
        });
        y += 4;
        font(10.5, false); doc.text(x(t.clotur), M, y);
        y += 18;
        font(10.5, true); doc.text(x(t.signature), M, y);
        y += 14;
        font(9, false, GREY); doc.text(x(t.pj), M, y);

        font(8, false, GREY);
        doc.text('Modèle gratuit : stokito.com/relance-facture-impayee', R, 285, { align: 'right' });

        return { doc: doc, file: t.fichier, lost: report.lost };
    }

    function copier(texte, fin) {
        function repli() {
            var ta = document.createElement('textarea');
            ta.value = texte; ta.setAttribute('readonly', ''); ta.style.position = 'fixed'; ta.style.opacity = '0';
            document.body.appendChild(ta); ta.select();
            var ok = false;
            try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
            document.body.removeChild(ta);
            fin(ok);
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(texte).then(function () { fin(true); }, repli);
        } else {
            repli();
        }
    }

    if (typeof window !== 'undefined') {
        window.stkRelanceApp = function () {
            var base = { vendeur: '', vendeurAdresse: '', lieu: '' };
            try {
                var saved = JSON.parse(localStorage.getItem(KEY) || '{}');
                SAVED.forEach(function (k) { if (typeof saved[k] === 'string') { base[k] = saved[k]; } });
            } catch (e) { /* private mode: nothing is kept */ }
            return {
                vendeur: base.vendeur, vendeurAdresse: base.vendeurAdresse, lieu: base.lieu,
                client: '', clientAdresse: '', clientType: 'pro', numero: '', dateFacture: '', echeance: '', reste: '',
                niveau: '1', precedente: '', delai: '8', cgv: true, dateCourrier: aujourdhui(),
                message: '', erreur: false,
                get lettre() { return textes(this.etat()); },
                etat: function () {
                    return { vendeur: this.vendeur, vendeurAdresse: this.vendeurAdresse, lieu: this.lieu, client: this.client, clientAdresse: this.clientAdresse,
                        clientType: this.clientType, numero: this.numero, dateFacture: this.dateFacture, echeance: this.echeance, reste: this.reste,
                        niveau: this.niveau, precedente: this.precedente, delai: this.delai, cgv: this.cgv, dateCourrier: this.dateCourrier };
                },
                verifier: function () {
                    var m = missing(this.etat());
                    if (m.length) {
                        this.erreur = true;
                        this.message = 'Il manque : ' + m.map(function (a) { return a[1]; }).join(', ') + '.';
                        var el = document.getElementById('r-' + m[0][0]);
                        if (el) { el.focus(); }
                        return false;
                    }
                    return true;
                },
                garder: function () {
                    try {
                        var keep = {}, self = this;
                        SAVED.forEach(function (k) { keep[k] = self[k]; });
                        localStorage.setItem(KEY, JSON.stringify(keep));
                    } catch (e) { /* ignore */ }
                },
                telecharger: function () {
                    if (!this.verifier()) { return; }
                    if (!window.jspdf) {
                        this.erreur = true;
                        this.message = 'Le module PDF n’a pas fini de charger : réessayez dans une seconde.';
                        return;
                    }
                    try {
                        var r = pdf(this.etat());
                        r.doc.save(r.file);
                        this.erreur = false;
                        this.message = r.lost ? 'PDF téléchargé. Attention : certains caractères (arabe, emoji…) ne sont pas pris en charge et ont été remplacés par « ? ».' : 'PDF téléchargé : ' + r.file;
                        this.garder();
                        if (window.dataLayer) { window.dataLayer.push({ event: 'relance_pdf_download' }); }
                    } catch (e) {
                        if (window.console) { console.error(e); }
                        this.erreur = true;
                        this.message = 'Le PDF n’a pas pu être créé. Rechargez la page et réessayez.';
                    }
                },
                copier: function () {
                    if (!this.verifier()) { return; }
                    var self = this;
                    copier(this.lettre.texte, function (ok) {
                        self.erreur = !ok;
                        self.message = ok ? 'Texte copié : collez-le dans un e-mail ou un traitement de texte.' : 'La copie n’a pas fonctionné : sélectionnez le texte à la main.';
                        if (ok) { self.garder(); }
                    });
                },
                effacer: function () {
                    try { localStorage.removeItem(KEY); } catch (e) { /* ignore */ }
                    this.vendeur = this.vendeurAdresse = this.lieu = this.client = this.clientAdresse = this.numero = this.reste = this.precedente = '';
                    this.dateFacture = this.echeance = '';
                    this.message = '';
                }
            };
        };
    }

    if (typeof module !== 'undefined') { module.exports = { cents: cents, argent: argent, jours: jours, textes: textes, missing: missing, enLettres: enLettres, lire: lire, parts: parts }; }
})();
    </script>

    <section class="bg-zinc-900 text-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400">
                <a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span>
                <a href="{{ route('seo.generateur-facture') }}" class="hover:text-white">Générateur de facture PDF</a> <span aria-hidden="true">/</span>
                <span class="text-zinc-300">Relance facture impayée</span>
            </nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">Gratuit · sans inscription · texte à copier ou PDF</p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Relance facture impayée : <span class="text-amber-300">lettre de relance gratuite</span></h1>
            <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Choisissez le niveau : <strong class="text-white">rappel amical, deuxième relance ou mise en demeure</strong>. Renseignez la facture, la lettre se rédige sous vos yeux. Copiez-la ou téléchargez-la en PDF.</p>
        </div>
    </section>

    <section id="generateur" class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 scroll-mt-24" x-data="stkRelanceApp()">
        <form class="rounded-2xl border border-zinc-200 bg-white p-4 sm:p-8 shadow-lg" @submit.prevent="telecharger()" novalidate>
            <h2 class="text-xl font-bold text-zinc-900">Rédiger ma lettre de relance</h2>
            <p class="mt-1 text-sm text-zinc-500">Vos informations restent dans votre navigateur. Votre nom, votre adresse et la ville sont gardés sur cet appareil pour la prochaine lettre ; « Effacer » les supprime.</p>

            <fieldset class="mt-5">
                <legend class="text-sm font-semibold text-zinc-700">Niveau de la lettre</legend>
                <div class="mt-2 grid sm:grid-cols-3 gap-2 text-sm">
                    <label class="flex items-start gap-2 rounded-lg border p-3 cursor-pointer" :class="niveau === '1' ? 'border-zinc-900 bg-[#fff8db]' : 'border-zinc-300'"><input type="radio" name="niveau" value="1" x-model="niveau" class="mt-1"><span><strong class="text-zinc-900">1. Rappel</strong><br><span class="text-zinc-600">Ton aimable : un oubli est possible.</span></span></label>
                    <label class="flex items-start gap-2 rounded-lg border p-3 cursor-pointer" :class="niveau === '2' ? 'border-zinc-900 bg-[#fff8db]' : 'border-zinc-300'"><input type="radio" name="niveau" value="2" x-model="niveau" class="mt-1"><span><strong class="text-zinc-900">2. Deuxième relance</strong><br><span class="text-zinc-600">Ferme, avec un délai.</span></span></label>
                    <label class="flex items-start gap-2 rounded-lg border p-3 cursor-pointer" :class="niveau === '3' ? 'border-zinc-900 bg-[#fff8db]' : 'border-zinc-300'"><input type="radio" name="niveau" value="3" x-model="niveau" class="mt-1"><span><strong class="text-zinc-900">3. Mise en demeure</strong><br><span class="text-zinc-600">En recommandé, avant le tribunal.</span></span></label>
                </div>
            </fieldset>

            <div class="mt-5 grid sm:grid-cols-2 gap-3 text-sm font-semibold text-zinc-700">
                <label class="block">Votre nom ou raison sociale<input id="r-vendeur" type="text" x-model="vendeur" maxlength="80" autocomplete="off" class="{{ $input }}"></label>
                <label class="block">Nom du client<input id="r-client" type="text" x-model="client" maxlength="80" autocomplete="off" class="{{ $input }}"></label>
                <label class="block">Votre adresse <span class="font-normal text-zinc-500">(facultatif)</span><textarea x-model="vendeurAdresse" rows="2" maxlength="160" class="{{ $area }}"></textarea></label>
                <label class="block">Adresse du client <span class="font-normal text-zinc-500">(facultatif)</span><textarea x-model="clientAdresse" rows="2" maxlength="160" class="{{ $area }}"></textarea></label>
            </div>

            <div class="mt-3 grid grid-cols-2 sm:grid-cols-3 gap-3 text-sm font-semibold text-zinc-700">
                <label class="block">Le client est
                    <select x-model="clientType" class="{{ $input }}">
                        <option value="pro">Un professionnel</option>
                        <option value="particulier">Un particulier</option>
                    </select>
                </label>
                <label class="block">N° de la facture<input id="r-numero" type="text" x-model="numero" maxlength="40" placeholder="F-2026-014" autocomplete="off" class="{{ $input }}"></label>
                <label class="block col-span-2 sm:col-span-1">Date de la facture<input id="r-dateFacture" type="date" x-model="dateFacture" class="{{ $input }}"></label>
                <label class="block">Date d’échéance<input id="r-echeance" type="date" x-model="echeance" class="{{ $input }}"></label>
                <label class="block">Reste à payer (€)<input id="r-reste" type="text" inputmode="decimal" x-model="reste" placeholder="1 250,50" autocomplete="off" class="{{ $input }}"></label>
                <label class="block col-span-2 sm:col-span-1">Date de la lettre<input type="date" x-model="dateCourrier" class="{{ $input }}"></label>
                <label class="block">Fait à<input type="text" x-model="lieu" maxlength="40" placeholder="Lyon" autocomplete="off" class="{{ $input }}"></label>
                <label class="block" x-show="niveau !== '1'" x-cloak>Date de la relance précédente <span class="font-normal text-zinc-500">(facultatif)</span><input type="date" x-model="precedente" class="{{ $input }}"></label>
                <label class="block" x-show="niveau !== '1'" x-cloak>Délai accordé (jours)<input type="number" min="1" max="60" x-model="delai" class="{{ $input }}"></label>
            </div>

            <label class="mt-4 flex items-start gap-2 text-sm text-zinc-700" x-show="clientType === 'pro' && niveau !== '1'" x-cloak><input type="checkbox" x-model="cgv" class="mt-1 rounded border-zinc-400"><span><strong class="text-zinc-900">Mes CGV et mes factures indiquent les pénalités de retard et l’indemnité de 40 €.</strong> La lettre les rappelle. Décochez si ce n’est pas le cas.</span></label>

            <div class="mt-6">
                <p class="text-sm font-bold text-zinc-900">Votre lettre <span class="font-normal text-zinc-500" x-text="'(' + lettre.nom.toLowerCase() + ')'">(rappel de paiement)</span></p>
                <pre class="mt-2 max-h-[34rem] overflow-auto whitespace-pre-wrap break-words rounded-xl border border-zinc-200 bg-zinc-50 p-4 font-sans text-[15px] leading-relaxed text-zinc-800" aria-live="polite" x-text="lettre.texte"></pre>
                <p class="mt-2 text-sm text-zinc-500" x-show="lettre.mention" x-cloak>À envoyer en <strong class="text-zinc-700">lettre recommandée avec accusé de réception</strong>, avec une copie de la facture.</p>
            </div>

            <div class="mt-5 flex flex-wrap items-center gap-3">
                <button type="submit" class="h-12 px-6 rounded-lg bg-zinc-900 text-white font-semibold hover:bg-zinc-700">Télécharger la lettre (PDF)</button>
                <button type="button" @click="copier()" class="h-12 px-5 rounded-lg border border-zinc-900 font-semibold text-zinc-900 hover:bg-zinc-100">Copier le texte</button>
                <button type="button" @click="effacer()" class="h-12 px-4 rounded-lg border border-zinc-300 font-semibold text-zinc-700 hover:bg-zinc-100">Effacer</button>
            </div>
            <p class="mt-3 text-sm font-semibold" :class="erreur ? 'text-red-600' : 'text-green-700'" x-show="message" x-text="message" role="status" x-cloak></p>
            <p class="mt-3 text-sm text-zinc-500">Ce modèle aide à rédiger la lettre ; vous restez responsable de son contenu. Le délai accordé est un usage courant, pas une durée fixée par la loi.</p>
        </form>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700">

        <h2 id="etapes" class="mt-4 mb-5 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24">Facture impayée : les étapes pour être payé</h2>
        <p class="mb-5">Face à une facture non payée, <a href="{{ $sp2 }}" class="{{ $a }}" rel="noopener" target="_blank">Service-Public</a> conseille de réagir rapidement et décrit un recouvrement amiable en deux étapes, <strong class="text-zinc-900">qui ne sont pas obligatoires</strong> : la relance, puis la mise en demeure. Si elles échouent, le recouvrement passe devant un juge.</p>
        <ol class="mb-6 list-decimal ps-6 space-y-3">
            <li><strong class="text-zinc-900">La relance</strong>, par téléphone ou par écrit. Elle est efficace quand l’impayé vient d’un oubli ou d’une difficulté passagère. Si elle ne marche pas, inutile d’en faire d’autres : passez à la mise en demeure. La relance n’est pas un préalable obligatoire à la mise en demeure ni à l’assignation en paiement.</li>
            <li><strong class="text-zinc-900">La mise en demeure</strong> : une demande formelle de payer. Elle n’est pas obligatoire, sauf cas particuliers.</li>
            <li><strong class="text-zinc-900">Le recouvrement judiciaire</strong> : injonction de payer, référé-provision ou assignation en paiement.</li>
        </ol>
        <div class="{{ $box }}"><strong class="text-zinc-900">Un litige sur la facture ?</strong> Si le client conteste la prestation ou le montant, la relance ne sert pas : Service-Public indique qu’il faut d’abord trouver une solution au différend.</div>

        <h2 id="delais" class="{{ $h2 }}">À partir de quand une facture est-elle en retard ?</h2>
        <p class="mb-5">Cela dépend du client. Un <strong class="text-zinc-900">particulier</strong> paie en principe comptant : il n’y a pas de délai spécifique. Entre <strong class="text-zinc-900">professionnels</strong>, <a href="{{ $sp1 }}" class="{{ $a }}" rel="noopener" target="_blank">le délai est en principe de 30 jours</a> à partir de la réception de la marchandise ou de la réalisation de la prestation. Les professionnels peuvent convenir d’un délai plus long, dans certaines limites : 45 jours fin de mois à compter de l’émission de la facture, ou 60 jours à compter de l’émission, si c’est écrit dans le contrat ou les conditions générales de vente. Des délais spécifiques existent pour certains secteurs (transport, produits alimentaires…).</p>
        <p class="mb-5">Le délai de paiement doit figurer dans vos conditions générales de vente et sur vos factures. Le paiement n’est exigible qu’à l’issue de ce délai.</p>

        <h2 id="penalites" class="{{ $h2 }}">Pénalités de retard et indemnité de 40 € : ce que dit Service-Public</h2>
        <p class="mb-3">Entre professionnels, <a href="{{ $sp1 }}" class="{{ $a }}" rel="noopener" target="_blank">en cas de retard de paiement</a> :</p>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li>les <strong class="text-zinc-900">pénalités de retard</strong> s’appliquent pour chaque jour de retard, à partir du lendemain de la date de règlement indiquée sur la facture, <strong class="text-zinc-900">sans rappel ni mise en demeure</strong> ;</li>
            <li>leur taux ne peut pas être inférieur à <strong class="text-zinc-900">3 fois le taux de l’intérêt légal</strong> (8,25 % à la date de vérification de la fiche) ; le Code de commerce recommande le taux directeur de la BCE majoré de 10 points, soit 12,15 % pour le 1er semestre 2026 et 12,40 % pour le 2nd semestre 2026 ;</li>
            <li>une <strong class="text-zinc-900">indemnité forfaitaire de 40 €</strong> s’ajoute, pour chaque facture non payée dans les délais (une seule fois, pas chaque jour) ; elle est due même en cas de paiement partiel, et ne s’applique qu’aux actes de commerce ;</li>
            <li>si vos frais de recouvrement dépassent 40 €, vous pouvez demander une indemnisation complémentaire sur justificatifs ;</li>
            <li>le taux des pénalités, les conditions d’application et l’indemnité de 40 € doivent figurer dans vos CGV ; l’indemnité doit aussi apparaître sur vos factures.</li>
        </ul>
        <p class="mb-5 text-[15px] text-zinc-500">Ces règles concernent les relations entre professionnels. Le taux de référence change : vérifiez le taux en vigueur sur la fiche officielle avant de l’écrire dans vos CGV.</p>

        <h2 id="modeles" class="{{ $h2 }}">Les trois niveaux de lettre, et quand les utiliser</h2>
        <div class="mb-6 overflow-x-auto rounded-xl border border-zinc-200">
            <table class="w-full min-w-[34rem] text-left text-[15px]">
                <thead class="bg-[#ffcc00] text-zinc-900"><tr><th class="px-4 py-3">Lettre</th><th class="px-4 py-3">Quand</th><th class="px-4 py-3">Envoi</th></tr></thead>
                <tbody class="divide-y divide-zinc-200 bg-white">
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900">Rappel</td><td class="px-4 py-3">L’échéance est dépassée : un oubli est possible.</td><td class="px-4 py-3">E-mail ou courrier, facture jointe.</td></tr>
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900">Deuxième relance</td><td class="px-4 py-3">Le rappel est resté sans réponse.</td><td class="px-4 py-3">E-mail ou courrier, avec un délai.</td></tr>
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900">Mise en demeure</td><td class="px-4 py-3">Les relances ont échoué, avant une action en justice.</td><td class="px-4 py-3">Lettre recommandée avec accusé de réception.</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mb-5">Pour une mise en demeure, <a href="{{ $sp2 }}" class="{{ $a }}" rel="noopener" target="_blank">Service-Public</a> cite trois formes : la <strong class="text-zinc-900">sommation</strong> par un commissaire de justice (efficace mais payante, peu adaptée à une petite créance), la <strong class="text-zinc-900">lettre recommandée avec accusé de réception</strong> « portant interpellation suffisante », donc rédigée en termes clairs et formels, ou une clause du contrat qui met le débiteur en demeure par la seule exigibilité du paiement. Le modèle de cette page suit la deuxième forme.</p>

        <h2 id="apres" class="{{ $h2 }}">Si le client ne paie toujours pas</h2>
        <p class="mb-5">Après l’échec du recouvrement amiable, la <a href="{{ $sp3 }}" class="{{ $a }}" rel="noopener" target="_blank">procédure d’injonction de payer</a> permet d’obtenir du tribunal une ordonnance obligeant le débiteur à payer, quel que soit le montant, pour une facture impayée par exemple. La créance doit être certaine, liquide et exigible (le débiteur ne peut pas raisonnablement la contester) et ne pas être prescrite.</p>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li>Le <strong class="text-zinc-900">tribunal de commerce</strong> est compétent quand le créancier et le débiteur sont tous les deux commerçants (formulaire Cerfa n° 12946) ; le <strong class="text-zinc-900">tribunal judiciaire</strong> dans les autres cas, par exemple un débiteur particulier (Cerfa n° 12948).</li>
            <li>Le dossier joint les justificatifs de la créance : bon de commande ou contrat, copie de la facture impayée, lettre de mise en demeure.</li>
            <li>Le débiteur peut faire opposition dans le mois qui suit la signification de l’ordonnance.</li>
            <li>Pour une <strong class="text-zinc-900">petite créance de moins de 5 000 €</strong>, une procédure simplifiée de recouvrement par un commissaire de justice existe, sans passer par le tribunal. Une nouvelle procédure simplifiée pour les créances commerciales, par un commissaire de justice, doit être opérationnelle au plus tard le 31 décembre 2026, selon Service-Public.</li>
        </ul>
        <p class="mb-5">Pour votre situation précise, le service gratuit « Conseillers entreprises » de Service-Public peut vous rappeler.</p>

        <h2 id="stokito" class="{{ $h2 }}">Relancer ses clients sans rien retaper avec Stokito</h2>
        <p class="mb-5">Ce générateur rédige une lettre à la fois. Si vous émettez des factures toute l’année, le plus long est de savoir <em>qui</em> n’a pas payé. Dans Stokito, chaque facture est suivie : <strong class="text-zinc-900">payée, partiellement payée ou en retard</strong>, avec le reste à encaisser.</p>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li>Sur une facture en retard, le bouton « Relancer » ouvre WhatsApp avec le message déjà écrit : numéro de facture, reste à payer, échéance et lien vers le PDF.</li>
            <li>En option (« Relances automatiques » dans Ma Société), un rappel part par e-mail 7 jours après l’échéance, puis une deuxième relance après 30 jours.</li>
            <li>Les pénalités de retard et l’indemnité de 40 € se saisissent une fois dans Ma Société et s’impriment sur chaque facture.</li>
        </ul>
        <p class="mb-5">La mise en demeure en recommandé reste une lettre à préparer : le modèle ci-dessus est là pour ça.</p>
        <p class="mb-5"><a href="{{ route('register') }}" class="inline-flex items-center h-12 px-6 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold hover:bg-[#ffd633]">Créer mon compte gratuit</a></p>

        <p class="mb-5">Pour approfondir : <a href="{{ route('blog.show', 'retard-de-paiement-penalites-indemnite-40-euros') }}" class="{{ $a }}">retard de paiement : pénalités et indemnité de 40 €</a> et <a href="{{ route('blog.show', 'mentions-obligatoires-facture-2026') }}" class="{{ $a }}">mentions obligatoires sur une facture</a>. Voir aussi : <a href="{{ route('blog.show', 'delai-moyen-paiement-clients-dso-formule') }}" class="{{ $a }}">délai moyen de paiement des clients (DSO)</a>.</p>

        <h2 id="faq" class="{{ $h2 }}">Questions fréquentes sur la relance d’une facture impayée</h2>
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
        <p class="mt-8 text-sm text-zinc-500">Informations vérifiées en décembre 2026 sur Service-Public Entreprendre (fiches <a href="{{ $sp1 }}" class="underline" rel="noopener" target="_blank">F23211</a>, <a href="{{ $sp2 }}" class="underline" rel="noopener" target="_blank">F38586</a> et <a href="{{ $sp3 }}" class="underline" rel="noopener" target="_blank">F38156</a>), pour les ventes entre professionnels en France. Cette page ne remplace pas l’avis d’un professionnel du droit.</p>
    </article>
</div>
<script src="/js/jspdf-4.2.1.min.js" defer></script>
@endcomponent
