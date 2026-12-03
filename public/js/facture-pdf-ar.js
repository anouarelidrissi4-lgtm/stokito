/* Version arabe du générateur de facture Maroc (/نموذج-فاتورة-المغرب).
   jsPDF ne sait pas écrire l'arabe : chaque page est dessinée sur un canvas (le navigateur lie les lettres et gère le sens
   droite-gauche), puis placée comme image dans le PDF. Chargé avant facture-pdf.js, qui garde le formulaire et les calculs. */
(function () {
    'use strict';

    /* ---------- montant en toutes lettres (tous les noms comptés sont masculins) ---------- */

    var ONES = ['', 'واحد', 'اثنان', 'ثلاثة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'ثمانية', 'تسعة', 'عشرة'];
    var TEENS = { 11: 'أحد عشر', 12: 'اثنا عشر', 13: 'ثلاثة عشر', 14: 'أربعة عشر', 15: 'خمسة عشر', 16: 'ستة عشر', 17: 'سبعة عشر', 18: 'ثمانية عشر', 19: 'تسعة عشر' };
    var TENS = { 2: 'عشرون', 3: 'ثلاثون', 4: 'أربعون', 5: 'خمسون', 6: 'ستون', 7: 'سبعون', 8: 'ثمانون', 9: 'تسعون' };
    var HUNDREDS = ['', 'مائة', 'مائتان', 'ثلاثمائة', 'أربعمائة', 'خمسمائة', 'ستمائة', 'سبعمائة', 'ثمانمائة', 'تسعمائة'];

    function below100(n) {
        if (n <= 10) return ONES[n];
        if (n < 20) return TEENS[n];
        var t = Math.floor(n / 10), u = n % 10;
        return (u ? ONES[u] + ' و' : '') + TENS[t];
    }

    function below1000(n) {
        var h = Math.floor(n / 100), r = n % 100, parts = [];
        if (h) parts.push(HUNDREDS[h]);
        if (r) parts.push(below100(r));
        return parts.join(' و');
    }

    /* count + counted noun. noun = {one, two, twoOf, few, acc} : درهم / درهمان / درهما (إضافة) / دراهم / درهما (تمييز) */
    function counted(n, noun) {
        if (n === 1) return noun.one;
        if (n === 2) return noun.two;
        var r = n % 100;
        var number = below1000(n).replace(/مائتان$/, 'مائتا'); // construct state before the noun
        if (r === 1 || r === 2) return below1000(n - r).replace(/مائتان$/, 'مائتا') + ' ' + noun.one + ' و' + (r === 1 ? noun.one + ' واحد' : noun.two);
        if (r >= 3 && r <= 10) return number + ' ' + noun.few;
        if (r >= 11) return number + ' ' + noun.acc;
        return number + ' ' + noun.one;
    }

    var THOUSAND = { one: 'ألف', two: 'ألفان', twoOf: 'ألفا', few: 'آلاف', acc: 'ألفا' };
    var MILLION = { one: 'مليون', two: 'مليونان', twoOf: 'مليونا', few: 'ملايين', acc: 'مليونا' };
    var BILLION = { one: 'مليار', two: 'ملياران', twoOf: 'مليارا', few: 'ملايير', acc: 'مليارا' };
    var DIRHAM = { one: 'درهم', two: 'درهمان', twoOf: 'درهما', few: 'دراهم', acc: 'درهما' };
    var EURO = { one: 'أورو', two: 'أورو', twoOf: 'أورو', few: 'أورو', acc: 'أورو' };
    var CENTIME = { one: 'سنتيم', two: 'سنتيمان', twoOf: 'سنتيما', few: 'سنتيمات', acc: 'سنتيما' };

    /* "<number> <noun>" for any whole number */
    function phrase(n, noun) {
        if (n === 0) return 'صفر ' + noun.one;
        var groups = [[Math.floor(n / 1e9), BILLION], [Math.floor(n / 1e6) % 1000, MILLION], [Math.floor(n / 1000) % 1000, THOUSAND]];
        var rest = n % 1000, parts = [];
        groups.forEach(function (g) { if (g[0]) parts.push({ n: g[0], noun: g[1], text: counted(g[0], g[1]) }); });
        if (!rest) {
            var last = parts[parts.length - 1];
            // directly before the currency : the dual and the accusative scale words take the construct form (ألفا درهم، عشرون ألف درهم)
            if (last.n === 2) last.text = last.noun.twoOf;
            else if (last.n % 100 >= 11) last.text = below1000(last.n) + ' ' + last.noun.one;
            else if (last.n % 100 === 0) last.text = below1000(last.n).replace(/مائتان$/, 'مائتا') + ' ' + last.noun.one;
            return parts.map(function (p) { return p.text; }).join(' و') + ' ' + noun.one;
        }
        var head = parts.map(function (p) { return p.text; });
        if (head.length && (rest === 1 || rest === 2)) return head.join(' و') + ' ' + noun.one + ' و' + (rest === 1 ? noun.one + ' واحد' : noun.two);
        head.push(counted(rest, noun));
        return head.join(' و');
    }

    function amountInWords(amount, currency) {
        var cents = Math.round(Math.abs(amount) * 100), whole = Math.floor(cents / 100), rest = cents % 100;
        var s = phrase(whole, currency === 'EUR' ? EURO : DIRHAM);
        if (rest) s += ' و' + phrase(rest, CENTIME);
        return s;
    }

    /* ---------- textes ---------- */

    var T = {
        label: 'البيان', qty: 'الكمية', unit: 'الوحدة', price: 'الثمن دون ض.ق.م', discount: 'التخفيض %', vat: 'ض.ق.م %', remove: 'حذف السطر',
        labelPh: 'سلعة أو خدمة', unitPh: 'كلغ، م²',
        due: 'تاريخ الاستحقاق', validity: 'صالح إلى غاية',
        missing: 'ينقص: ', sep: '، ',
        seller_name: 'اسمك أو اسم شركتك', client_name: 'اسم الزبون', number: 'رقم الفاتورة', date: 'التاريخ', lines: 'سطر واحد على الأقل',
        badImage: 'تعذرت قراءة الصورة: اختر ملف PNG أو JPG أو WebP.',
        loading: 'لم يكتمل تحميل أداة PDF: أعد المحاولة بعد لحظة.',
        done: 'تم تحميل الملف: ', lost: 'تم تحميل الملف.',
        failed: 'تعذر إنشاء ملف PDF. أعد تحميل الصفحة وحاول من جديد.',
        arabicInFrench: 'الفاتورة بالفرنسية لا تقبل الحروف العربية: اكتب هذه الخانة بالفرنسية، أو اختر «العربية» في لغة الفاتورة.',
        confirmReset: 'هل تريد مسح كل المعلومات؟'
    };

    var PAY = { 'Espèces': 'نقدا', 'Virement bancaire': 'تحويل بنكي', 'Chèque': 'شيك', 'Effet de commerce': 'كمبيالة', 'Carte bancaire': 'بطاقة بنكية' };

    /* ---------- PDF ---------- */

    var FONT = "'Tajawal','Segoe UI',Tahoma,Arial,sans-serif";
    var SCALE = 8; // pixels per millimetre (about 200 dpi)

    function build(s, ctx0) {
        var C = ctx0.core, rows = ctx0.rows, c = s.currency, unlocked = ctx0.unlocked, logo = ctx0.logoImage;
        var t = C.totals(rows, { currency: c, franchise: s.franchise, paid: s.paid });
        var devis = s.type === 'devis', proforma = s.type === 'proforma';
        var title = devis ? 'عرض الأثمان' : (proforma ? 'فاتورة أولية' : 'فاتورة');
        var accent = unlocked && /^#[0-9a-f]{6}$/i.test(s.color) ? s.color : '#374151';
        var rgb = [1, 3, 5].map(function (i) { return parseInt(accent.substr(i, 2), 16) / 255; });
        var lum = rgb.map(function (v) { return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); });
        var onAccent = 0.2126 * lum[0] + 0.7152 * lum[1] + 0.0722 * lum[2] > 0.4 ? '#111111' : '#ffffff';
        var W = 210, H = 297, M = 14, R = W - M, BOTTOM = H - 22;
        var pages = [], g, y;

        function newPage() {
            var cv = document.createElement('canvas');
            cv.width = W * SCALE;
            cv.height = H * SCALE;
            g = cv.getContext('2d');
            g.fillStyle = '#ffffff';
            g.fillRect(0, 0, cv.width, cv.height);
            g.scale(SCALE, SCALE);
            pages.push(cv);
            y = M;
        }
        function money(v) { return num(v) + ' ' + (c === 'EUR' ? '€' : 'درهم'); } // right-to-left : number first when read, unit on its left
        function num(v) { return ltr(C.fmt(v, c).replace(/ /g, ' ')); }
        function ltr(v) { return '⁦' + v + '⁩'; } // left-to-right isolate : numbers and codes never get reordered
        function auto(v) { return '⁨' + v + '⁩'; } // first-strong isolate : free text keeps its own direction
        function frDate(v) { var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(v || ''); return m ? ltr(m[3] + '/' + m[2] + '/' + m[1]) : ''; }

        /* size is in points; x is the right edge unless align says otherwise */
        function setFont(size, bold, color) {
            g.font = (bold ? '700 ' : '400 ') + (size * 0.3528) + 'px ' + FONT;
            g.fillStyle = color || '#18181b';
        }
        function text(str, x, yy, align) {
            g.direction = 'rtl';
            g.textAlign = align || 'right';
            g.textBaseline = 'alphabetic';
            g.fillText(str, x, yy);
        }
        function wrap(str, width) {
            var out = [];
            String(str || '').split('\n').forEach(function (para) {
                var line = '';
                para.split(/\s+/).filter(Boolean).forEach(function (word) {
                    var next = line ? line + ' ' + word : word;
                    if (g.measureText(next).width <= width) { line = next; return; }
                    if (line) out.push(line);
                    line = word;
                    while (g.measureText(line).width > width && line.length > 1) { // a word longer than the column
                        var cut = line.length - 1;
                        while (cut > 1 && g.measureText(line.slice(0, cut)).width > width) cut--;
                        out.push(line.slice(0, cut));
                        line = line.slice(cut);
                    }
                });
                if (line) out.push(line);
            });
            return out;
        }
        function block(str, size, bold, color, width, x) {
            setFont(size, bold, color);
            wrap(str, width || W - 2 * M).forEach(function (l) {
                if (y + 5 > BOTTOM) { newPage(); y = M + 5; setFont(size, bold, color); }
                text(auto(l), x == null ? R : x, y);
                y += size * 0.56;
            });
        }
        function rect(x, yy, w, h, fill) { g.fillStyle = fill; g.fillRect(x, yy, w, h); }
        function line(x1, y1, x2, y2, color, width) {
            g.strokeStyle = color;
            g.lineWidth = width;
            g.beginPath();
            g.moveTo(x1, y1);
            g.lineTo(x2, y2);
            g.stroke();
        }

        newPage();

        /* header : logo or name on the right (start side), title and dates on the left */
        var top = M;
        if (unlocked && logo) {
            var k = Math.min(60 / logo.width, 24 / logo.height);
            g.drawImage(logo, R - logo.width * k, M, logo.width * k, logo.height * k);
            top = M + logo.height * k + 4;
        } else {
            setFont(16, true);
            wrap(s.seller_name, 95).forEach(function (l, i) { text(auto(l), R, M + 6 + i * 7); top = M + 8 + i * 7; });
        }
        setFont(22, true);
        text(title, M, M + 8, 'left');
        var my = M + 15;
        [['رقم: ', s.number && ltr(s.number), true], ['التاريخ: ', frDate(s.date)], [(devis ? T.validity : T.due) + ': ', frDate(s.due)], ['تاريخ البيع أو الخدمة: ', devis ? '' : frDate(s.service)]].forEach(function (m) {
            if (!m[1]) return;
            setFont(10, m[2], '#3f3f46');
            // right-aligned inside a left column
            var str = m[0] + m[1];
            text(str, M + g.measureText(str).width, my);
            my += 5.6;
        });
        y = Math.max(top, my) + 2;
        line(M, y, R, y, accent, 1);
        y += 8;

        /* seller (right) and client (left) */
        function party(x, label, name, parts) {
            var py = y;
            setFont(8.5, true, '#71717a');
            text(label, x, py);
            py += 5.6;
            setFont(11, true);
            wrap(name, 84).forEach(function (l) { text(auto(l), x, py); py += 5.4; });
            setFont(9.5, false, '#3f3f46');
            parts.forEach(function (p) {
                if (!p) return;
                wrap(p, 84).forEach(function (l) { text(auto(l), x, py); py += 4.9; });
            });
            return py;
        }
        var join = function (list) { return list.filter(Boolean).join(' · '); };
        var sellerEnd = party(R, 'البائع', s.seller_name, [s.seller_address,
            s.seller_id && 'التعريف الموحد (ICE): ' + ltr(s.seller_id),
            join([s.seller_if && 'التعريف الضريبي: ' + ltr(s.seller_if), s.seller_rc && 'السجل التجاري: ' + auto(s.seller_rc)]),
            join([s.seller_tp && 'الرسم المهني: ' + ltr(s.seller_tp), s.seller_cnss && 'الضمان الاجتماعي: ' + ltr(s.seller_cnss)]),
            s.seller_email && ltr(s.seller_email), s.seller_phone && 'الهاتف: ' + ltr(s.seller_phone)]);
        var clientEnd = party(100, devis ? 'عرض موجه إلى' : 'الزبون', s.client_name, [s.client_address, s.client_id && 'التعريف الموحد (ICE): ' + ltr(s.client_id)]);
        y = Math.max(sellerEnd, clientEnd) + 3;
        if (s.object) { block('الموضوع: ' + s.object, 11, true); y += 2; }

        /* lines : columns from right to left */
        var withDiscount = t.lines.some(function (l) { return l.discount > 0; });
        var cols = [{ t: 'البيان', w: 0 }, { t: 'الكمية', w: 24 }, { t: 'ثمن الوحدة', w: 27 }];
        if (withDiscount) cols.push({ t: 'التخفيض', w: 19 });
        if (!s.franchise) cols.push({ t: 'ض.ق.م', w: 17 });
        cols.push({ t: s.franchise ? 'المبلغ' : 'المبلغ دون ض.ق.م', w: 32 });
        cols[0].w = (W - 2 * M) - cols.reduce(function (a, col) { return a + col.w; }, 0);

        function tableRow(cells, height, head) {
            var x = R;
            if (head) rect(M, y, W - 2 * M, height, accent);
            cols.forEach(function (col, i) {
                g.strokeStyle = '#e4e4e7';
                g.lineWidth = 0.2;
                g.strokeRect(x - col.w, y, col.w, height);
                setFont(head ? 9 : 9.5, head, head ? onAccent : '#18181b');
                var lines = Array.isArray(cells[i]) ? cells[i] : [cells[i]];
                lines.forEach(function (l, j) {
                    if (i === 0) text(l, x - 2, y + 5.2 + j * 4.8);
                    else text(l, x - col.w / 2, y + 5.2 + j * 4.8, 'center');
                });
                x -= col.w;
            });
            y += height;
        }
        function head() { tableRow(cols.map(function (col) { return col.t; }), 8, true); }
        head();
        rows.forEach(function (r, i) {
            var l = t.lines[i];
            setFont(9.5);
            var labels = wrap(r.label, cols[0].w - 4).map(auto);
            if (!labels.length) labels = [''];
            var height = 3.6 + labels.length * 4.8;
            if (y + height > BOTTOM) { newPage(); head(); }
            var cells = [labels, auto(ltr(String(C.num(r.qty)).replace('.', ',')) + (r.unit ? ' ' + r.unit : '')), num(C.num(r.price))];
            if (withDiscount) cells.push(l.discount ? ltr(String(l.discount).replace('.', ',') + ' %') : '');
            if (!s.franchise) cells.push(ltr(String(l.vat).replace('.', ',') + ' %'));
            cells.push(num(l.total));
            tableRow(cells, height);
        });
        y += 6;

        /* totals : on the left (end side) */
        var sums = [];
        if (!s.franchise) {
            sums.push(['المجموع دون احتساب الرسوم', money(t.ht)]);
            t.groups.forEach(function (gr) { sums.push(['ض.ق.م ' + ltr(String(gr.rate).replace('.', ',') + ' %') + ' على ' + num(gr.base), money(gr.amount)]); });
        }
        sums.push([s.franchise ? 'المجموع' : 'المجموع باحتساب جميع الرسوم', money(t.ttc)]);
        if (t.paid && !devis) sums.push(['المبلغ المؤدى سلفا', money(t.paid)]);
        if (y + sums.length * 6.4 + 16 > BOTTOM) { newPage(); y = M + 6; }
        sums.forEach(function (row) {
            setFont(10, false, '#3f3f46');
            text(row[0], 104, y + 4);
            text(row[1], M + 2.5, y + 4, 'left');
            y += 6.4;
        });
        y += 1;
        rect(M, y, 94, 10, accent);
        setFont(12, true, onAccent);
        text(devis ? 'مبلغ العرض' : 'الصافي للأداء', 104, y + 6.8);
        text(money(devis ? t.ttc : t.due), M + 2.5, y + 6.8, 'left');
        y += 18;

        if (s.words && t.ttc > 0) {
            block((devis ? 'حصر مبلغ هذا العرض في: ' : 'حصرت هذه الفاتورة في مبلغ: ') + amountInWords(t.ttc, c) + (s.franchise ? '.' : ' باحتساب جميع الرسوم.'), 10, true);
            y += 2;
        }
        if (s.payment_mode) block('طريقة الأداء: ' + (PAY[s.payment_mode] || s.payment_mode) + '.', 9.5, false, '#3f3f46');
        if (s.terms) block('شروط الأداء: ' + s.terms, 9.5, false, '#3f3f46');
        if (s.iban) block('الحساب البنكي (RIB): ' + ltr(s.iban), 9.5, false, '#3f3f46');
        if (proforma) block('وثيقة أولية لا تعتبر فاتورة.', 9.5, false, '#3f3f46');
        if (s.notes) { y += 2; block(s.notes, 9.5, false, '#3f3f46'); }

        if (devis) {
            if (y + 36 > BOTTOM) { newPage(); y = M + 6; }
            y += 4;
            g.strokeStyle = '#a1a1aa';
            g.lineWidth = 0.3;
            g.strokeRect(M, y, 82, 28);
            setFont(10, true);
            text('موافقة الزبون', M + 78, y + 7);
            setFont(8.5, false, '#71717a');
            text('التاريخ والتوقيع:', M + 78, y + 13);
        }

        /* footer on every page, then the PDF */
        var doc = new window.jspdf.jsPDF({ unit: 'mm', format: 'a4', compress: true });
        pages.forEach(function (cv, p) {
            g = cv.getContext('2d');
            line(M, H - 16, R, H - 16, '#e4e4e7', 0.3);
            setFont(8, false, '#71717a');
            var legal = [auto(s.seller_name), s.seller_id && 'ICE ' + s.seller_id, s.seller_if && 'IF ' + s.seller_if, s.seller_rc && 'RC ' + s.seller_rc, s.seller_tp && 'TP ' + s.seller_tp]
                .filter(Boolean).map(function (v, i) { return i ? ltr(v) : v; }).join(' · ');
            text(wrap(legal, 160)[0] || '', R, H - 11.5);
            text('صفحة ' + ltr((p + 1) + ' / ' + pages.length), M, H - 11.5, 'left');
            if (!unlocked) text('أنشئت بواسطة Stokito — ' + ltr('stokito.com'), R, H - 7);
            if (p) doc.addPage();
            doc.addImage(cv.toDataURL('image/jpeg', 0.9), 'JPEG', 0, 0, W, H, 'p' + p, 'FAST');
            if (!unlocked) doc.link(R - 70, H - 10, 70, 4.5, { url: 'https://stokito.com/%D9%86%D9%85%D9%88%D8%B0%D8%AC-%D9%81%D8%A7%D8%AA%D9%88%D8%B1%D8%A9-%D8%A7%D9%84%D9%85%D8%BA%D8%B1%D8%A8' });
        });

        var file = (devis ? 'devis' : 'facture') + '-' + (s.number || 'sans-numero').replace(/[^A-Za-z0-9_-]+/g, '-') + '.pdf';
        return { doc: doc, file: file, lost: false };
    }

    var API = { amountInWords: amountInWords, T: T, build: build };
    if (typeof module !== 'undefined' && module.exports) { module.exports = API; return; }
    window.StkFactureAr = API;
})();
