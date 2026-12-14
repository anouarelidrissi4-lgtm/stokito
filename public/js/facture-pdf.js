/* Générateur de facture PDF : France (/generateur-facture-pdf) et Maroc (/generateur-facture-maroc), cfg.country = 'FR' | 'MA'.
   Tout se passe dans le navigateur : rien n'est envoyé.
   Partie 1 : calculs (testables avec node). Partie 2 : formulaire. Partie 3 : PDF (jsPDF + autotable, hébergés sur le site). */
(function () {
    'use strict';

    /* ---------- 1. calculs ---------- */

    function num(v) {
        if (typeof v === 'number') return isFinite(v) ? v : 0;
        var s = String(v == null ? '' : v).replace(/[\s  %€]/g, '');
        if (s.indexOf(',') > -1) s = s.replace(/\./g, '').replace(',', '.');
        var n = parseFloat(s);
        return isFinite(n) ? n : 0;
    }

    function decimals(currency) { return currency === 'XOF' || currency === 'XAF' ? 0 : 2; }

    function round(v, d) {
        var f = Math.pow(10, d);
        return (v < 0 ? -1 : 1) * Math.round(Math.abs(v) * f + 1e-7) / f;
    }

    /* lines: [{qty, price, discount, vat}] ; returns line totals, VAT per rate, totals */
    function totals(lines, opts) {
        var d = decimals(opts.currency), franchise = !!opts.franchise, rates = {}, ht = 0;
        var out = lines.map(function (l) {
            var discount = Math.min(Math.max(num(l.discount), 0), 100);
            var total = round(num(l.qty) * num(l.price) * (1 - discount / 100), d);
            var vat = franchise ? 0 : Math.max(num(l.vat), 0);
            ht = round(ht + total, d);
            rates[vat] = round((rates[vat] || 0) + total, d);
            return { total: total, vat: vat, discount: discount };
        });
        var groups = Object.keys(rates).map(Number).sort(function (a, b) { return a - b; }).map(function (r) {
            return { rate: r, base: rates[r], amount: round(rates[r] * r / 100, d) };
        });
        var tva = groups.reduce(function (s, g) { return round(s + g.amount, d); }, 0);
        var ttc = round(ht + tva, d);
        var paid = round(Math.max(num(opts.paid), 0), d);
        return { lines: out, groups: groups, ht: ht, tva: tva, ttc: ttc, paid: paid, due: round(ttc - paid, d) };
    }

    var UNITS = ['zéro', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf', 'dix', 'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize'];
    var TENS = { 2: 'vingt', 3: 'trente', 4: 'quarante', 5: 'cinquante', 6: 'soixante' };

    function below100(n, final) {
        if (n < 17) return UNITS[n];
        if (n < 20) return 'dix-' + UNITS[n - 10];
        if (n < 70) {
            var t = Math.floor(n / 10), u = n % 10;
            return TENS[t] + (u === 0 ? '' : (u === 1 ? ' et un' : '-' + UNITS[u]));
        }
        if (n < 80) return 'soixante' + (n === 71 ? ' et onze' : '-' + below100(n - 60, false));
        if (n === 80) return 'quatre-vingt' + (final ? 's' : '');
        return 'quatre-vingt-' + below100(n - 80, false);
    }

    /* final = nothing numeric follows (so "cent" and "vingt" may take their plural s) */
    function below1000(n, final) {
        var h = Math.floor(n / 100), r = n % 100, parts = [];
        if (h === 1) parts.push('cent');
        else if (h > 1) parts.push(UNITS[h] + ' cent' + (r === 0 && final ? 's' : ''));
        if (r > 0) parts.push(below100(r, final));
        return parts.join(' ');
    }

    function words(n) {
        n = Math.floor(n);
        if (n === 0) return 'zéro';
        var parts = [];
        var billions = Math.floor(n / 1e9), millions = Math.floor(n / 1e6) % 1000, thousands = Math.floor(n / 1000) % 1000, rest = n % 1000;
        if (billions) parts.push(below1000(billions, true) + ' milliard' + (billions > 1 ? 's' : ''));
        if (millions) parts.push(below1000(millions, true) + ' million' + (millions > 1 ? 's' : ''));
        if (thousands) parts.push(thousands === 1 ? 'mille' : below1000(thousands, false) + ' mille');
        if (rest) parts.push(below1000(rest, true));
        return parts.join(' ');
    }

    var CUR = {
        EUR: { symbol: '€', one: 'euro', many: 'euros', cent: 'centime' },
        MAD: { symbol: 'DH', one: 'dirham', many: 'dirhams', cent: 'centime' },
        CHF: { symbol: 'CHF', one: 'franc suisse', many: 'francs suisses', cent: 'centime' },
        XOF: { symbol: 'FCFA', one: 'franc CFA', many: 'francs CFA', cent: null },
        XAF: { symbol: 'FCFA', one: 'franc CFA', many: 'francs CFA', cent: null },
        DZD: { symbol: 'DA', one: 'dinar algérien', many: 'dinars algériens', cent: 'centime' }
    };

    function amountInWords(amount, currency) {
        var c = CUR[currency] || CUR.EUR, d = decimals(currency);
        var cents = Math.round(Math.abs(amount) * Math.pow(10, d));
        var whole = d ? Math.floor(cents / 100) : cents, rest = d ? cents % 100 : 0;
        var name = whole > 1 ? c.many : c.one;
        var link = whole >= 1e6 && whole % 1e6 === 0 ? (/^[aeiouyéè]/.test(name) ? ' d’' : ' de ') : ' ';
        var s = words(whole) + link + name;
        if (rest && c.cent) s += ' et ' + words(rest) + ' ' + c.cent + (rest > 1 ? 's' : '');
        return s;
    }

    function fmt(v, currency) {
        var d = decimals(currency), n = round(v, d), neg = n < 0;
        var p = Math.abs(n).toFixed(d).split('.');
        p[0] = p[0].replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        return (neg ? '-' : '') + p.join(',');
    }

    function money(v, currency) { return fmt(v, currency) + ' ' + (CUR[currency] || CUR.EUR).symbol; }

    /* The standard PDF fonts only know Windows-1252 : anything else is replaced and reported. */
    var EXTRA = '€‚ƒ„…†‡ˆ‰Š‹ŒŽ‘’“”•–—˜™š›œžŸ';
    function clean(s, report) {
        return String(s == null ? '' : s).replace(/[  -  ]/g, ' ').replace(/\t/g, ' ').replace(/\r/g, '')
            .replace(/[^\n\x20-\x7e¡-ÿ]/g, function (ch) {
                if (EXTRA.indexOf(ch) > -1) return ch;
                if (report) report.lost = true;
                return '?';
            });
    }

    var CORE = { num: num, round: round, totals: totals, words: words, amountInWords: amountInWords, fmt: fmt, money: money, clean: clean };
    if (typeof module !== 'undefined' && module.exports) { module.exports = CORE; return; }
    window.StkFacture = CORE;

    /* ---------- 2. formulaire ---------- */

    var app = document.getElementById('fp-app');
    if (!app) return;
    var cfg = window.STK_FACTURE || { unlocked: false, company: null };
    var MA = cfg.country === 'MA';
    var AR = cfg.lang === 'ar' ? window.StkFactureAr : null;
    function L(key, french) { return AR ? AR.T[key] : french; }
    var KEY = cfg.key || (AR ? 'stk_facture_pdf_ma_ar_v1' : (MA ? 'stk_facture_pdf_ma_v1' : 'stk_facture_pdf_v1'));
    var PAGE = AR ? 'https://stokito.com/%D9%86%D9%85%D9%88%D8%B0%D8%AC-%D9%81%D8%A7%D8%AA%D9%88%D8%B1%D8%A9-%D8%A7%D9%84%D9%85%D8%BA%D8%B1%D8%A8' : 'https://stokito.com/' + (MA ? 'generateur-facture-maroc' : 'generateur-facture-pdf');
    var $ = function (id) { return document.getElementById(id); };
    var rowsBox = $('fp-rows');
    var logo = null; // {data, w, h}
    var logoImage = null; // loaded <img>, for the Arabic canvas drawing

    var FIELDS = ['type', 'number', 'date', 'due', 'service', 'currency', 'object', 'seller_name', 'seller_address', 'seller_id', 'seller_vat', 'seller_email', 'seller_phone',
        'invlang', 'seller_if', 'seller_rc', 'seller_tp', 'seller_cnss', 'client_name', 'client_address', 'client_id', 'client_vat', 'delivery', 'nature', 'paid', 'payment_mode', 'terms', 'penalty', 'iban', 'insurance', 'notes'];
    var CHECKS = ['franchise', 'indemnity', 'noescompte', 'debits', 'words'];

    function val(name) { var el = $('fp-' + name); return el ? el.value.trim() : ''; }
    function on(name) { var el = $('fp-' + name); return !!(el && el.checked); }

    function arabicInvoice() { return !!AR && val('invlang') === 'ar'; }

    var TERMS = { fr: 'Paiement à 30 jours.', ar: 'الأداء خلال 30 يوما.' };
    /* the default payment terms follow the invoice language, unless the user wrote their own */
    function syncTerms() {
        if (!AR) return;
        var el = $('fp-terms'), want = arabicInvoice() ? 'ar' : 'fr';
        if (el.value === TERMS.fr || el.value === TERMS.ar) el.value = TERMS[want];
    }

    /* a French invoice cannot print Arabic letters : first field that has some, or null */
    function arabicField() {
        var re = /[\u0600-\u06FF\u0750-\u077F\uFB50-\uFDFF\uFE70-\uFEFF]/;
        var names = ['number', 'object', 'seller_name', 'seller_address', 'seller_rc', 'client_name', 'client_address', 'terms', 'iban', 'notes'];
        for (var i = 0; i < names.length; i++) if (re.test(val(names[i]))) return $('fp-' + names[i]);
        var inputs = rowsBox.querySelectorAll('[data-k=label], [data-k=unit]');
        for (var j = 0; j < inputs.length; j++) if (re.test(inputs[j].value)) return inputs[j];
        return null;
    }

    function iso(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
    function frDate(s) { var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s || ''); return m ? m[3] + '/' + m[2] + '/' + m[1] : ''; }

    var ROW_CLASS = 'fp-row grid grid-cols-6 sm:grid-cols-[minmax(0,1fr)_64px_70px_96px_64px_74px_36px] gap-2 py-2 border-b border-zinc-100 items-start';
    var INPUT = 'w-full h-10 rounded-md border-zinc-300 text-sm focus:border-zinc-900 focus:ring-zinc-900 px-2';

    function input(key, label, span, value, extra) {
        return '<label class="' + span + ' block min-w-0"><span class="block sm:sr-only text-[11px] font-semibold text-zinc-500">' + label + '</span>' +
            '<input data-k="' + key + '" class="' + INPUT + '" value="' + String(value == null ? '' : value).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;') + '" ' + (extra || '') + '></label>';
    }

    function addRow(l) {
        l = l || {};
        var div = document.createElement('div');
        div.className = ROW_CLASS;
        div.innerHTML =
            input('label', L('label', 'Désignation'), 'col-span-6 sm:col-span-1', l.label, 'maxlength="300" dir="auto" placeholder="' + L('labelPh', 'Produit ou prestation') + '"') +
            input('qty', L('qty', 'Qté'), 'col-span-2 sm:col-span-1', l.qty == null ? '1' : l.qty, 'inputmode="decimal"') +
            input('unit', L('unit', 'Unité'), 'col-span-2 sm:col-span-1', l.unit, 'maxlength="12" dir="auto" placeholder="' + L('unitPh', 'u, h, m²') + '"') +
            input('price', L('price', 'Prix unit. HT'), 'col-span-2 sm:col-span-1', l.price, 'inputmode="decimal" placeholder="0,00"') +
            input('discount', L('discount', 'Remise %'), 'col-span-2 sm:col-span-1', l.discount, 'inputmode="decimal" placeholder="0"') +
            input('vat', L('vat', 'TVA %'), 'col-span-2 sm:col-span-1 fp-vat', l.vat == null ? '20' : l.vat, 'inputmode="decimal"') +
            '<div class="col-span-2 sm:col-span-1 flex justify-end items-end"><button type="button" class="fp-del w-9 h-10 rounded-md text-zinc-400 hover:text-red-600 hover:bg-zinc-100 text-xl leading-none" aria-label="' + L('remove', 'Supprimer la ligne') + '">×</button></div>';
        rowsBox.appendChild(div);
    }

    function readRows() {
        return Array.prototype.map.call(rowsBox.children, function (row) {
            var o = {};
            Array.prototype.forEach.call(row.querySelectorAll('[data-k]'), function (i) { o[i.getAttribute('data-k')] = i.value.trim(); });
            return o;
        });
    }

    function used(rows) { return rows.filter(function (r) { return r.label || num(r.price); }); }

    function state() {
        var s = { rows: readRows(), color: $('fp-color').value };
        FIELDS.forEach(function (f) { s[f] = val(f); });
        CHECKS.forEach(function (f) { s[f] = on(f); });
        return s;
    }

    function save() {
        try {
            var s = state();
            if (cfg.unlocked && logo && logo.data.length < 600000) s.logo = logo;
            localStorage.setItem(KEY, JSON.stringify(s));
        } catch (e) { /* private window or storage full : the form still works */ }
    }

    function load() { try { return JSON.parse(localStorage.getItem(KEY)) || null; } catch (e) { return null; } }

    function compute() { return totals(used(readRows()), { currency: val('currency'), franchise: on('franchise'), paid: val('paid') }); }

    function refresh() {
        var t = compute(), c = val('currency');
        var show = function (v) { return AR ? '\u2066' + fmt(v, c) + '\u2069 ' + (c === 'EUR' ? '€' : 'درهم') : money(v, c); };
        app.setAttribute('data-franchise', on('franchise') ? '1' : '0');
        app.setAttribute('data-type', val('type'));
        $('fp-t-ht').textContent = show(t.ht);
        $('fp-t-tva').textContent = show(t.tva);
        $('fp-t-ttc').textContent = show(t.ttc);
        $('fp-t-due').textContent = show(t.due);
        $('fp-due-label').textContent = val('type') === 'devis' ? L('validity', 'Valable jusqu’au') : L('due', 'Échéance');
        $('fp-t-words').textContent = on('words') && t.ttc > 0 ? (AR && arabicInvoice() ? AR.amountInWords : amountInWords)(t.ttc, c) : '';
        if (AR) $('fp-t-words').setAttribute('dir', arabicInvoice() ? 'rtl' : 'ltr');
    }

    function setLogo(data) {
        var img = new Image();
        img.onload = function () {
            var scale = Math.min(1, 600 / img.width, 300 / img.height);
            var cv = document.createElement('canvas');
            cv.width = Math.max(1, Math.round(img.width * scale));
            cv.height = Math.max(1, Math.round(img.height * scale));
            cv.getContext('2d').drawImage(img, 0, 0, cv.width, cv.height);
            logo = { data: cv.toDataURL('image/png'), w: cv.width, h: cv.height };
            logoImage = cv;
            $('fp-logo-preview').src = logo.data;
            $('fp-logo-preview').classList.remove('hidden');
            $('fp-logo-remove').classList.remove('hidden');
            save();
        };
        img.onerror = function () { message(L('badImage', 'Image illisible : choisissez un fichier PNG, JPG ou WebP.'), 'error'); };
        img.src = data;
    }

    function message(text, level) {
        var m = $('fp-msg');
        m.textContent = text;
        m.setAttribute('data-level', level || 'ok');
    }

    /* ---------- 3. PDF ---------- */

    function rgb(hex) { return [1, 3, 5].map(function (i) { return parseInt(hex.substr(i, 2), 16); }); }

    function textOn(c) {
        var l = c.map(function (v) { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); });
        return 0.2126 * l[0] + 0.7152 * l[1] + 0.0722 * l[2] > 0.4 ? [17, 17, 17] : [255, 255, 255];
    }

    function build() {
        var report = { lost: false };
        var s = state(), c = s.currency, rows = used(s.rows), t = totals(rows, { currency: c, franchise: s.franchise, paid: s.paid });
        var x = function (v) { return clean(v, report); };
        var devis = s.type === 'devis', proforma = s.type === 'proforma';
        var title = devis ? 'DEVIS' : (proforma ? 'FACTURE PRO FORMA' : 'FACTURE');
        var accent = rgb(cfg.unlocked && /^#[0-9a-f]{6}$/i.test(s.color) ? s.color : '#374151'), onAccent = textOn(accent);

        var doc = new window.jspdf.jsPDF({ unit: 'mm', format: 'a4', compress: true });
        var W = 210, H = 297, M = 14, R = W - M, y = M;

        function font(size, bold, color) {
            doc.setFont('helvetica', bold ? 'bold' : 'normal');
            doc.setFontSize(size);
            doc.setTextColor.apply(doc, color || [24, 24, 27]);
        }
        function wrap(text, width) { return text ? doc.splitTextToSize(text, width) : []; }
        function need(h) { if (y + h > H - 22) { doc.addPage(); y = M + 4; } }
        function para(text, opts) {
            opts = opts || {};
            font(opts.size || 8.5, opts.bold, opts.color || [63, 63, 70]);
            wrap(x(text), opts.width || W - 2 * M).forEach(function (line) {
                need(4.2);
                font(opts.size || 8.5, opts.bold, opts.color || [63, 63, 70]);
                doc.text(line, M, y);
                y += (opts.size || 8.5) * 0.47;
            });
        }

        /* header : logo or company name on the left, title and dates on the right */
        var left = M + 2;
        if (cfg.unlocked && logo) {
            var k = Math.min(60 / logo.w, 24 / logo.h);
            doc.addImage(logo.data, 'PNG', M, M, logo.w * k, logo.h * k);
            left = M + logo.h * k + 6;
        } else {
            font(15, true);
            var nameLines = wrap(x(s.seller_name), 100);
            doc.text(nameLines, M, M + 5);
            left = M + 5 + nameLines.length * 6;
        }
        font(proforma ? 16 : 22, true);
        doc.text(title, R, M + 6, { align: 'right' });
        var meta = [['N° ', s.number], ['Date : ', frDate(s.date)], [devis ? 'Valable jusqu’au : ' : 'Échéance : ', frDate(s.due)], [devis ? '' : 'Date de vente / prestation : ', devis ? '' : frDate(s.service)]];
        var my = M + 12;
        meta.forEach(function (m) {
            if (!m[1]) return;
            font(9.5, m[0] === 'N° ', [63, 63, 70]);
            doc.text(x(m[0] + m[1]), R, my, { align: 'right' });
            my += 4.8;
        });
        y = Math.max(left, my) + 3;
        doc.setDrawColor.apply(doc, accent);
        doc.setLineWidth(1);
        doc.line(M, y, R, y);
        y += 7;

        /* seller and client */
        function party(px, label, name, parts) {
            var py = y;
            font(7.5, true, [113, 113, 122]);
            doc.text(label, px, py);
            py += 4.6;
            font(10, true);
            wrap(x(name), 84).forEach(function (l) { doc.text(l, px, py); py += 4.6; });
            font(8.8, false, [63, 63, 70]);
            parts.forEach(function (part) {
                if (!part) return;
                wrap(x(part), 84).forEach(function (l) { doc.text(l, px, py); py += 4.1; });
            });
            return py;
        }
        var join = function (list) { return list.filter(Boolean).join(' · '); };
        var ids = MA
            ? [s.seller_id && 'ICE : ' + s.seller_id, join([s.seller_if && 'IF : ' + s.seller_if, s.seller_rc && 'RC : ' + s.seller_rc]), join([s.seller_tp && 'TP : ' + s.seller_tp, s.seller_cnss && 'CNSS : ' + s.seller_cnss])]
            : [s.seller_id && 'SIRET : ' + s.seller_id, s.seller_vat && 'N° TVA : ' + s.seller_vat];
        var sellerEnd = party(M, 'ÉMETTEUR', s.seller_name, [s.seller_address].concat(ids, [s.seller_email, s.seller_phone && 'Tél. : ' + s.seller_phone]));
        var clientEnd = party(112, devis ? 'DEVIS POUR' : 'FACTURÉ À', s.client_name, [s.client_address, s.client_id && (MA ? 'ICE : ' : 'SIREN / SIRET : ') + s.client_id, s.client_vat && 'N° TVA : ' + s.client_vat, s.delivery && 'Adresse de livraison : ' + s.delivery]);
        y = Math.max(sellerEnd, clientEnd) + 4;
        if (s.object) { para('Objet : ' + s.object, { size: 10, bold: true, color: [24, 24, 27] }); y += 2; }

        /* lines */
        var withDiscount = t.lines.some(function (l) { return l.discount > 0; });
        var cols = ['Désignation', 'Qté', 'Prix unit. HT'];
        if (withDiscount) cols.push('Remise');
        if (!s.franchise) cols.push('TVA');
        cols.push(s.franchise ? 'Total' : 'Total HT');
        var body = rows.map(function (r, i) {
            var line = t.lines[i];
            var qty = String(num(r.qty)).replace('.', ',') + (r.unit ? ' ' + r.unit : '');
            var cells = [x(r.label), x(qty), x(fmt(num(r.price), c))];
            if (withDiscount) cells.push(line.discount ? String(line.discount).replace('.', ',') + ' %' : '');
            if (!s.franchise) cells.push(String(line.vat).replace('.', ',') + ' %');
            cells.push(x(fmt(line.total, c)));
            return cells;
        });
        var styles = {};
        for (var i = 1; i < cols.length; i++) styles[i] = { halign: 'right', cellWidth: i === cols.length - 1 ? 30 : (i === 2 ? 27 : 19) };
        doc.autoTable({
            startY: y,
            margin: { left: M, right: M, bottom: 22, top: M },
            head: [cols],
            body: body,
            theme: 'grid',
            styles: { font: 'helvetica', fontSize: 9, cellPadding: 2.4, lineColor: [228, 228, 231], lineWidth: 0.2, textColor: [24, 24, 27], overflow: 'linebreak' },
            headStyles: { fillColor: accent, textColor: onAccent, fontStyle: 'bold' },
            columnStyles: styles,
            didParseCell: function (d) { if (d.section === 'head' && d.column.index > 0) d.cell.styles.halign = 'right'; }
        });
        y = doc.lastAutoTable.finalY + 6;

        /* totals */
        var lines = [];
        if (!s.franchise) {
            lines.push(['Total HT', money(t.ht, c)]);
            t.groups.forEach(function (g) { lines.push(['TVA ' + String(g.rate).replace('.', ',') + ' % sur ' + fmt(g.base, c), money(g.amount, c)]); });
        }
        lines.push([s.franchise ? 'Total' : 'Total TTC', money(t.ttc, c)]);
        if (t.paid && !devis) lines.push(['Déjà versé', '- ' + money(t.paid, c)]);
        need(lines.length * 6 + 14);
        lines.forEach(function (l) {
            font(9.5, false, [63, 63, 70]);
            doc.text(x(l[0]), 120, y + 3.6);
            doc.text(x(l[1]), R - 2.5, y + 3.6, { align: 'right' });
            y += 5.8;
        });
        y += 1;
        doc.setFillColor.apply(doc, accent);
        doc.rect(117, y, R - 117, 9, 'F');
        font(11, true, onAccent);
        doc.text(devis ? 'Montant du devis' : 'Net à payer', 120, y + 6);
        doc.text(x(money(devis ? t.ttc : t.due, c)), R - 2.5, y + 6, { align: 'right' });
        y += 16;

        if (s.words && t.ttc > 0) {
            para((devis ? 'Arrêté le présent devis à la somme de : ' : 'Arrêtée la présente facture à la somme de : ') + amountInWords(t.ttc, c) + (s.franchise ? '.' : ' TTC.'), { size: 9, bold: true, color: [24, 24, 27] });
            y += 2;
        }

        /* mentions */
        var mentions = [];
        if (s.franchise && !MA && c === 'EUR') mentions.push('TVA non applicable, article L. 223-3 du Code des impositions sur les biens et services (CIBS).');
        if (s.nature) mentions.push('Nature de l’opération : ' + s.nature + '.');
        if (s.debits && !s.franchise) mentions.push('Option pour le paiement de la TVA d’après les débits.');
        if (s.payment_mode) mentions.push('Mode de paiement : ' + s.payment_mode + '.');
        if (s.terms) mentions.push('Conditions de paiement : ' + s.terms);
        if (!devis && !proforma) {
            if (s.penalty) mentions.push('Pénalités de retard : ' + s.penalty);
            if (s.indemnity) mentions.push('Indemnité forfaitaire pour frais de recouvrement en cas de retard de paiement (clients professionnels) : 40 €.');
            if (s.noescompte) mentions.push('Pas d’escompte pour paiement anticipé.');
        }
        if (s.iban) mentions.push((MA ? 'RIB : ' : 'Coordonnées bancaires : ') + s.iban);
        if (s.insurance) mentions.push(s.insurance);
        if (proforma) mentions.push('Document pro forma, sans valeur de facture.');
        mentions.forEach(function (m) { para(m); y += 0.8; });
        if (s.notes) { y += 2; para(s.notes); }

        if (devis) {
            need(36);
            y += 5;
            doc.setDrawColor(161, 161, 170);
            doc.setLineWidth(0.3);
            doc.rect(112, y, R - 112, 28);
            font(9, true);
            doc.text('Bon pour accord', 115, y + 6);
            font(8, false, [113, 113, 122]);
            doc.text('Date et signature du client :', 115, y + 11);
        }

        /* footer on every page */
        var pages = doc.getNumberOfPages();
        for (var p = 1; p <= pages; p++) {
            doc.setPage(p);
            doc.setDrawColor(228, 228, 231);
            doc.setLineWidth(0.3);
            doc.line(M, H - 16, R, H - 16);
            font(7.5, false, [113, 113, 122]);
            var legal = (MA
                ? [s.seller_name, s.seller_id && 'ICE ' + s.seller_id, s.seller_if && 'IF ' + s.seller_if, s.seller_rc && 'RC ' + s.seller_rc, s.seller_tp && 'TP ' + s.seller_tp]
                : [s.seller_name, s.seller_id && 'SIRET ' + s.seller_id, s.seller_vat && 'TVA ' + s.seller_vat]).filter(Boolean).join(' · ');
            doc.text(wrap(x(legal), 150)[0] || '', M, H - 11.5);
            doc.text('Page ' + p + ' / ' + pages, R, H - 11.5, { align: 'right' });
            if (!cfg.unlocked) {
                font(7.5, false, [113, 113, 122]);
                doc.textWithLink('Créée avec Stokito — stokito.com', M, H - 7, { url: PAGE });
            }
        }

        var file = (devis ? 'devis' : 'facture') + '-' + (s.number || 'sans-numero').replace(/[^A-Za-z0-9_-]+/g, '-') + '.pdf';
        return { doc: doc, file: file, lost: report.lost };
    }

    function missing() {
        var m = [];
        if (!val('seller_name')) m.push(['seller_name', L('seller_name', 'votre nom ou raison sociale')]);
        if (!val('client_name')) m.push(['client_name', L('client_name', 'le nom du client')]);
        if (!val('number')) m.push(['number', L('number', 'le numéro')]);
        if (!val('date')) m.push(['date', L('date', 'la date')]);
        if (!used(readRows()).length) m.push([null, L('lines', 'au moins une ligne')]);
        return m;
    }

    function download() {
        var m = missing();
        if (m.length) {
            message(L('missing', 'Il manque : ') + m.map(function (a) { return a[1]; }).join(L('sep', ', ')) + '.', 'error');
            if (m[0][0]) $('fp-' + m[0][0]).focus();
            return;
        }
        var drawArabic = arabicInvoice();
        if (!window.jspdf || (!drawArabic && !window.jspdf.jsPDF.API.autoTable)) { message(L('loading', 'Le module PDF n’a pas fini de charger : réessayez dans une seconde.'), 'error'); return; }
        if (AR && !drawArabic) {
            var wrong = arabicField();
            if (wrong) { message(AR.T.arabicInFrench, 'error'); wrong.focus(); return; }
        }
        var finish = function () {
            try {
                var r = drawArabic
                    ? AR.build(state(), { core: CORE, rows: used(readRows()), unlocked: cfg.unlocked, logoImage: logoImage })
                    : build();
                r.doc.save(r.file);
                if (AR) message(AR.T.done + '\u2066' + r.file + '\u2069', 'ok');
                else message(r.lost ? 'PDF téléchargé. Attention : certains caractères (arabe, emoji…) ne sont pas pris en charge et ont été remplacés par « ? ».' : 'PDF téléchargé : ' + r.file, r.lost ? 'error' : 'ok');
                if (window.dataLayer) window.dataLayer.push({ event: 'facture_pdf_download' });
            } catch (e) {
                if (window.console) console.error(e);
                message(L('failed', 'Le PDF n’a pas pu être créé. Rechargez la page et réessayez.'), 'error');
            }
        };
        // the Arabic drawing needs its font before painting on the canvas
        if (drawArabic && document.fonts && document.fonts.load) {
            Promise.all([document.fonts.load("400 12px Tajawal", 'فاتورة'), document.fonts.load("700 12px Tajawal", 'فاتورة')]).then(finish, finish);
        } else {
            finish();
        }
    }

    /* ---------- start ---------- */

    var saved = load(), company = cfg.company || {};
    var today = new Date(), later = new Date(today.getTime() + 30 * 86400000);
    if (saved) {
        FIELDS.forEach(function (f) { if ($('fp-' + f) && saved[f] != null) $('fp-' + f).value = saved[f]; });
        CHECKS.forEach(function (f) { if ($('fp-' + f) && saved[f] != null) $('fp-' + f).checked = saved[f]; });
        if (saved.color) $('fp-color').value = saved.color;
        (saved.rows && saved.rows.length ? saved.rows : [{}]).forEach(addRow);
    } else {
        $('fp-date').value = iso(today);
        $('fp-due').value = iso(later);
        $('fp-number').value = 'F-' + today.getFullYear() + '-001';
        if (cfg.type === 'devis') { $('fp-type').value = 'devis'; $('fp-number').value = 'D-' + today.getFullYear() + '-001'; }
        Object.keys(company).forEach(function (k) { if ($('fp-' + k) && company[k]) $('fp-' + k).value = company[k]; });
        addRow();
    }
    if (cfg.unlocked) {
        if (!saved && company.color) $('fp-color').value = company.color;
        if (saved && saved.logo) setLogo(saved.logo.data);
        else if (company.logo) setLogo(company.logo);
    }

    syncTerms();
    app.addEventListener('input', function () { refresh(); save(); });
    app.addEventListener('change', function (e) {
        if (e.target.id === 'fp-logo' && cfg.unlocked && e.target.files[0]) {
            var reader = new FileReader();
            reader.onload = function () { setLogo(reader.result); };
            reader.readAsDataURL(e.target.files[0]);
        }
        if (e.target.id === 'fp-invlang') syncTerms();
        refresh();
        save();
    });
    app.addEventListener('click', function (e) {
        var del = e.target.closest('.fp-del');
        if (del) {
            del.closest('.fp-row').remove();
            if (!rowsBox.children.length) addRow();
            refresh();
            save();
        }
    });
    $('fp-add').addEventListener('click', function () { addRow(); refresh(); save(); rowsBox.lastChild.querySelector('input').focus(); });
    $('fp-download').addEventListener('click', download);
    if ($('fp-logo-remove')) {
        $('fp-logo-remove').addEventListener('click', function () {
            logo = null;
            $('fp-logo').value = '';
            $('fp-logo-preview').classList.add('hidden');
            $('fp-logo-remove').classList.add('hidden');
            save();
        });
    }
    $('fp-reset').addEventListener('click', function () {
        if (!window.confirm(L('confirmReset', 'Effacer tout le formulaire ?'))) return;
        try { localStorage.removeItem(KEY); } catch (e) { /* ignore */ }
        window.location.reload();
    });
    refresh();
})();
