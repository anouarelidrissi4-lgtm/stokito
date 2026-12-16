/* Stokito — caisse hors ligne (2026-12-16).
   Works without internet: the catalogue and the sales are kept in localStorage of this device.
   When the connection is back, the sales are sent to /caisse/hors-ligne/sync and become normal
   tickets (T-xxxxxx). A sale has a uuid, so sending it twice records it once. */
(function () {
    'use strict';
    var cfg = JSON.parse(document.getElementById('stk-cfg').textContent);
    var K = cfg.key;
    var KEY_CAT = 'stk_hl_cat_' + K, KEY_Q = 'stk_hl_q_' + K, KEY_N = 'stk_hl_n_' + K, KEY_CART = 'stk_hl_cart_' + K;
    var $ = function (id) { return document.getElementById(id); };

    function load(k, d) { try { var v = JSON.parse(localStorage.getItem(k)); return v === null ? d : v; } catch (e) { return d; } }
    function save(k, v) {
        try { localStorage.setItem(k, JSON.stringify(v)); return true; }
        catch (e) { alert('Mémoire de l’appareil pleine : la vente n’a pas pu être gardée.'); return false; }
    }
    if (navigator.storage && navigator.storage.persist) navigator.storage.persist().catch(function () {});

    var cat = load(KEY_CAT, null);
    var queue = load(KEY_Q, []);
    var cart = load(KEY_CART, []);
    var mode = 'especes';
    var csrf = null, syncing = false, lastDone = null, barMsg = null;

    // ------------------------------------------------------------ helpers
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function r2(v) { return Math.round((Number(v) + Number.EPSILON) * 100) / 100; }
    function money(v) {
        var d = cfg.decimals, s = Math.abs(Number(v)).toFixed(d).split('.');
        s[0] = s[0].replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        return (Number(v) < 0 ? '-' : '') + s.join(',') + ' ' + cfg.currency;
    }
    function num(v) { var n = parseFloat(String(v).replace(',', '.')); return isFinite(n) ? n : 0; }
    function uuid() {
        if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
        var b = crypto.getRandomValues(new Uint8Array(16)); b[6] = (b[6] & 15) | 64; b[8] = (b[8] & 63) | 128;
        var h = Array.prototype.map.call(b, function (x) { return (x + 256).toString(16).slice(1); }).join('');
        return h.slice(0, 8) + '-' + h.slice(8, 12) + '-' + h.slice(12, 16) + '-' + h.slice(16, 20) + '-' + h.slice(20);
    }
    function dt(iso) { var d = new Date(iso); return d.toLocaleDateString('fr-FR') + ' ' + d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }); }
    function lineTotal(l) { return r2(l.quantity * l.prix_unitaire_ttc); }
    function cartTotal() { return r2(cart.reduce(function (s, l) { return s + lineTotal(l); }, 0)); }
    function products() { return (cat && cat.products) || []; }

    // ------------------------------------------------------------ cart
    function add(p) {
        lastDone = null;
        for (var i = 0; i < cart.length; i++) if (cart[i].product_id === p.id) { cart[i].quantity = r2(cart[i].quantity + 1); return changed(); }
        cart.push({ product_id: p.id, reference: p.ref, designation: p.name, quantity: 1, prix_unitaire_ttc: p.price, tva_rate: p.tva, unit: p.unit });
        changed();
    }
    function changed() { save(KEY_CART, cart); $('err').textContent = ''; renderCart(); renderDone(); }

    function byCode(code) {
        code = code.trim(); if (!code) return;
        var list = products(), low = code.toLowerCase();
        var hit = list.filter(function (p) { return p.barcode === code; })[0] || list.filter(function (p) { return p.ref && p.ref.toLowerCase() === low; })[0];
        if (!hit) { var f = filtered(code); if (f.length === 1) hit = f[0]; }
        if (hit) { add(hit); $('q').value = ''; renderGrid(); }
    }
    function filtered(q) {
        q = q.trim().toLowerCase();
        if (!q) return products();
        return products().filter(function (p) { return p.name.toLowerCase().indexOf(q) >= 0 || (p.ref && p.ref.toLowerCase().indexOf(q) >= 0) || p.barcode === q; });
    }

    function encaisser() {
        var total = cartTotal(), err = $('err');
        if (!cart.length) { err.textContent = 'Le ticket est vide.'; return; }
        for (var i = 0; i < cart.length; i++) if (!(cart[i].quantity > 0)) { err.textContent = 'Quantité positive obligatoire sur chaque ligne.'; return; }
        if (total <= 0) { err.textContent = 'Le total du ticket doit être positif.'; return; }
        var recu = total, pay = {};
        if (mode === 'especes') {
            var v = $('recu').value.trim();
            recu = v === '' ? total : r2(num(v));
            if (recu + 0.004 < total) { err.textContent = 'Paiement insuffisant : il manque ' + money(total - recu) + '.'; return; }
            pay.especes = recu;
        } else pay.carte = total;
        var n = load(KEY_N, 0) + 1;
        var t = {
            uuid: uuid(), num: 'HL-' + String(n).padStart(4, '0'), created_at: new Date().toISOString(),
            lignes: cart.map(function (l) { return { product_id: l.product_id, reference: l.reference, designation: l.designation, quantity: l.quantity, prix_unitaire_ttc: l.prix_unitaire_ttc, tva_rate: l.tva_rate }; }),
            paiements: pay, mode: mode, total: total, recu: recu, rendu: mode === 'especes' ? r2(recu - total) : 0, status: 'wait'
        };
        queue.push(t);
        if (!save(KEY_Q, queue)) { queue.pop(); return; }
        save(KEY_N, n);
        cart = []; save(KEY_CART, cart);
        lastDone = t.uuid; $('recu').value = ''; $('q').value = '';
        renderAll(); $('q').focus();
        sync(false);
    }

    // ------------------------------------------------------------ provisional ticket
    function printTicket(t) {
        var w = window.open('', '_blank', 'width=420,height=700');
        if (!w) { alert('Autorisez les fenêtres pour imprimer le ticket.'); return; }
        var rows = t.lignes.map(function (l) {
            return '<tr><td colspan="2">' + esc(l.designation) + '</td></tr><tr><td>' + esc(String(l.quantity).replace('.', ',')) + ' x ' + esc(money(l.prix_unitaire_ttc)) +
                '</td><td class="r">' + esc(money(lineTotal(l))) + '</td></tr>';
        }).join('');
        var num = t.status === 'ok' ? 'Ticket ' + esc(t.numero) : 'TICKET PROVISOIRE ' + esc(t.num);
        w.document.write('<!DOCTYPE html><html><head><meta charset="utf-8"><title>' + num + '</title><style>' +
            'body{margin:0;font:12px/1.35 "Courier New",monospace}.t{width:72mm;margin:0 auto;padding:4mm 0}.c{text-align:center}.r{text-align:right}' +
            '.b{font-weight:bold}.big{font-size:16px}.sep{border-top:1px dashed #000;margin:6px 0}table{width:100%;border-collapse:collapse}td{padding:1px 0;vertical-align:top}' +
            '.box{border:2px solid #000;padding:3px;margin:4px 0;font-weight:bold;text-align:center}@media print{@page{size:80mm auto;margin:0}}</style></head><body><div class="t">' +
            '<div class="c b big">' + esc(cfg.company) + '</div>' + (cfg.address ? '<div class="c">' + esc(cfg.address) + '</div>' : '') +
            (cfg.phone ? '<div class="c">Tél. ' + esc(cfg.phone) + '</div>' : '') + '<div class="sep"></div>' +
            '<div class="box">' + num + '</div>' + (t.status === 'ok' ? '' : '<div class="c">Vente hors ligne : le numéro définitif est attribué à la synchronisation.</div>') +
            '<div>' + esc(dt(t.created_at)) + ' · ' + esc(cfg.user) + '</div><div class="sep"></div><table>' + rows + '</table><div class="sep"></div>' +
            '<table><tr class="b big"><td>TOTAL TTC</td><td class="r">' + esc(money(t.total)) + '</td></tr>' +
            '<tr><td>' + (t.mode === 'especes' ? 'Espèces reçues' : 'Carte bancaire') + '</td><td class="r">' + esc(money(t.recu)) + '</td></tr>' +
            (t.rendu > 0 ? '<tr class="b"><td>Rendu</td><td class="r">' + esc(money(t.rendu)) + '</td></tr>' : '') + '</table>' +
            '<div class="sep"></div><div class="c">Merci de votre visite</div></div><script>window.onload=function(){window.print()}<\/script></body></html>');
        w.document.close();
    }

    // ------------------------------------------------------------ sync
    function setBar(msg, isErr) { barMsg = msg ? { msg: msg, err: !!isErr } : null; renderBar(); }

    function sync(manual) {
        if (syncing || !navigator.onLine) { renderBar(); return Promise.resolve(); }
        syncing = true; renderBar();
        return fetch(cfg.catalogue, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } })
            .then(function (r) {
                var json = (r.headers.get('content-type') || '').indexOf('json') >= 0;
                if (r.redirected || r.status === 401 || (r.ok && !json)) throw { user: 'Session expirée : <a href="' + esc(cfg.login) + '">reconnectez-vous</a>, puis revenez sur cette page pour envoyer les ventes.' };
                if (r.status === 403) throw { user: 'La caisse n’est pas autorisée pour ce compte.' };
                if (!r.ok) throw { user: 'Le serveur ne répond pas (' + r.status + '). Nouvel essai automatique.' };
                return r.json();
            })
            .then(function (c) {
                if (c.key !== K) throw { user: 'Ce navigateur est connecté à un autre compte Stokito. Les ventes de cette page restent gardées : reconnectez-vous avec le bon compte pour les envoyer.' };
                csrf = c.csrf; cat = c; save(KEY_CAT, c);
                var pend = queue.filter(function (t) { return t.status === 'wait' || (manual && t.status === 'err'); });
                if (!pend.length) return null;
                return send(pend.slice(0, 50)).then(function () { return queue.some(function (t) { return t.status === 'wait'; }) ? 'more' : null; });
            })
            .then(function (more) { setBar(null); return more; })
            .catch(function (e) { setBar(e && e.user ? e.user : null, !!(e && e.user)); return null; })
            .then(function (more) { syncing = false; renderAll(); if (more) sync(manual); });
    }

    function send(list) {
        return fetch(cfg.sync, {
            method: 'POST', credentials: 'same-origin', cache: 'no-store',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ key: K, tickets: list.map(function (t) { return { uuid: t.uuid, created_at: t.created_at, lignes: t.lignes, paiements: t.paiements }; }) })
        }).then(function (r) {
            if (r.status === 409) return r.json().then(function (j) { throw { user: j.message }; });
            if (r.status === 419 || r.status === 401) throw { user: 'Session expirée : <a href="' + esc(cfg.login) + '">reconnectez-vous</a>, puis revenez sur cette page.' };
            if (!r.ok) throw { user: 'Envoi refusé par le serveur (' + r.status + '). Nouvel essai automatique.' };
            return r.json();
        }).then(function (j) {
            (j.results || []).forEach(function (res) {
                var t = queue.filter(function (x) { return x.uuid === res.uuid; })[0];
                if (!t) return;
                if (res.ok) { t.status = 'ok'; t.numero = res.numero; t.ticket_id = res.id; t.synced_at = new Date().toISOString(); delete t.error; }
                else { t.status = 'err'; t.error = res.error || 'Refusée'; }
            });
            prune(); save(KEY_Q, queue);
        });
    }

    function prune() {
        var limit = Date.now() - 3 * 864e5;
        queue = queue.filter(function (t) { return t.status !== 'ok' || new Date(t.synced_at || t.created_at).getTime() > limit; });
    }

    // ------------------------------------------------------------ render
    function renderNet() {
        var on = navigator.onLine, n = $('net');
        n.className = 'pill ' + (on ? 'on' : 'off');
        n.textContent = on ? 'En ligne' : 'Hors ligne';
        $('back').style.display = on ? '' : 'none';
    }
    function renderBar() {
        var b = $('bar'), wait = queue.filter(function (t) { return t.status === 'wait'; }).length, err = queue.filter(function (t) { return t.status === 'err'; }).length;
        var parts = [];
        if (barMsg) parts.push('<span>' + barMsg.msg + '</span>');
        if (wait) parts.push('<b>' + wait + ' vente' + (wait > 1 ? 's' : '') + ' à envoyer</b>' + (navigator.onLine ? '' : ' · elles partiront dès que la connexion revient'));
        if (err) parts.push('<b>' + err + ' vente' + (err > 1 ? 's' : '') + ' refusée' + (err > 1 ? 's' : '') + '</b> (voir la liste)');
        if ((wait || err) && navigator.onLine) parts.push('<button type="button" class="btn dark" id="syncbtn"' + (syncing ? ' disabled' : '') + '>' + (syncing ? 'Envoi…' : 'Envoyer maintenant') + '</button>');
        b.innerHTML = parts.join(' ');
        b.className = 'bar' + (parts.length ? ' show' : '') + ((barMsg && barMsg.err) || err ? ' err' : '');
    }
    function renderGrid() {
        var list = filtered($('q').value), g = $('grid');
        if (!cat) { g.innerHTML = '<div class="empty">Aucun produit sur cet appareil. Ouvrez cette page une fois avec internet pour charger le catalogue.</div>'; $('catinfo').textContent = ''; return; }
        g.innerHTML = list.slice(0, 60).map(function (p) {
            return '<button type="button" class="prod" data-id="' + p.id + '"><b>' + esc(p.name) + '</b>' + (p.ref ? '<small>' + esc(p.ref) + '</small>' : '') + '<span>' + esc(money(p.price)) + '</span></button>';
        }).join('') || '<div class="empty">Aucun produit trouvé.</div>';
        $('catinfo').textContent = products().length + ' produits sur cet appareil · catalogue du ' + dt(cat.at) + (list.length > 60 ? ' · tapez pour voir les autres' : '');
    }
    function renderCart() {
        $('lines').innerHTML = cart.map(function (l, i) {
            return '<div class="line"><div class="n">' + esc(l.designation) + '<div class="muted">' + esc(money(l.prix_unitaire_ttc)) + (l.unit ? ' / ' + esc(l.unit) : '') + '</div></div>' +
                '<div class="t">' + esc(money(lineTotal(l))) + '</div>' +
                '<div class="q"><button type="button" data-dec="' + i + '">−</button><input type="number" inputmode="decimal" step="any" min="0" data-qty="' + i + '" value="' + l.quantity + '"><button type="button" data-inc="' + i + '">+</button></div>' +
                '<button type="button" class="x" data-rm="' + i + '">Retirer</button></div>';
        }).join('') || '<p class="muted">Touchez un produit pour l’ajouter.</p>';
        var t = cartTotal();
        $('total').textContent = money(t);
        $('go').disabled = !cart.length;
        $('cashbox').style.display = mode === 'especes' ? '' : 'none';
        var q = [], up = [5, 10, 20, 50, 100, 200];
        up.forEach(function (s) { var v = Math.ceil(t / s) * s; if (t > 0 && v > t && q.indexOf(v) < 0 && q.length < 4) q.push(v); });
        $('quick').innerHTML = t > 0 ? '<button type="button" data-cash="' + t + '">Exact</button>' + q.map(function (v) { return '<button type="button" data-cash="' + v + '">' + esc(money(v)) + '</button>'; }).join('') : '';
        renderRendu();
    }
    function renderRendu() {
        var v = $('recu').value.trim(), t = cartTotal(), r = v === '' ? 0 : r2(num(v) - t);
        $('rendu').textContent = mode === 'especes' && v !== '' && cart.length ? (r >= 0 ? 'Rendu : ' + money(r) : 'Il manque ' + money(-r)) : '';
    }
    function renderDone() {
        var t = lastDone && queue.filter(function (x) { return x.uuid === lastDone; })[0];
        $('done').innerHTML = t ? '<div class="done"><h3>Vente ' + esc(t.status === 'ok' ? t.numero : t.num) + ' enregistrée</h3><div>Total ' + esc(money(t.total)) +
            (t.rendu > 0 ? ' · <b>Rendu : ' + esc(money(t.rendu)) + '</b>' : '') + '</div><div class="muted">' +
            (t.status === 'ok' ? 'Envoyée au serveur.' : 'Gardée sur cet appareil, envoyée dès que la connexion revient.') + '</div>' +
            '<div class="acts"><button type="button" class="btn dark" data-print="' + t.uuid + '">Imprimer le ticket</button><button type="button" class="btn light" id="newsale">Nouvelle vente</button></div></div>' : '';
    }
    function renderHist() {
        var list = queue.slice().reverse();
        $('hist').innerHTML = list.length ? '<table><thead><tr><th>Vente</th><th>Date</th><th>Total</th><th>État</th><th></th></tr></thead><tbody>' + list.map(function (t) {
            var st = t.status === 'ok' ? '<span class="st-ok">Envoyée : ticket ' + esc(t.numero) + '</span>'
                : t.status === 'err' ? '<span class="st-err">Refusée : ' + esc(t.error) + '</span>' : '<span class="st-wait">En attente d’envoi</span>';
            return '<tr><td>' + esc(t.num) + '</td><td>' + esc(dt(t.created_at)) + '</td><td>' + esc(money(t.total)) + '</td><td>' + st + '</td><td><button type="button" class="btn light" style="padding:4px 10px" data-print="' + t.uuid + '">Ticket</button></td></tr>';
        }).join('') + '</tbody></table>' : '<p class="muted">Aucune vente hors ligne pour le moment.</p>';
    }
    function renderAll() { renderNet(); renderBar(); renderGrid(); renderCart(); renderDone(); renderHist(); }

    // ------------------------------------------------------------ events
    $('co').textContent = cfg.company;
    $('back').href = cfg.pos;
    $('q').addEventListener('input', renderGrid);
    $('q').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); byCode(this.value); } });
    $('recu').addEventListener('input', renderRendu);
    $('recu').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); encaisser(); } });
    $('go').addEventListener('click', encaisser);
    document.addEventListener('click', function (e) {
        var el = e.target.closest('button'); if (!el) return;
        var d = el.dataset;
        if (d.id) { var p = products().filter(function (x) { return String(x.id) === d.id; })[0]; if (p) add(p); }
        else if (d.inc) { cart[+d.inc].quantity = r2(cart[+d.inc].quantity + 1); changed(); }
        else if (d.dec) { var l = cart[+d.dec]; l.quantity = r2(l.quantity - 1); if (l.quantity <= 0) cart.splice(+d.dec, 1); changed(); }
        else if (d.rm) { cart.splice(+d.rm, 1); changed(); }
        else if (d.mode) { mode = d.mode; document.querySelectorAll('[data-mode]').forEach(function (b) { b.classList.toggle('sel', b === el); }); renderCart(); }
        else if (d.cash) { $('recu').value = d.cash; renderRendu(); }
        else if (d.print) { var t = queue.filter(function (x) { return x.uuid === d.print; })[0]; if (t) printTicket(t); }
        else if (el.id === 'newsale') { lastDone = null; renderDone(); $('q').focus(); }
        else if (el.id === 'syncbtn') sync(true);
    });
    document.addEventListener('change', function (e) {
        var i = e.target.dataset && e.target.dataset.qty; if (i === undefined) return;
        var v = r2(num(e.target.value)); if (v <= 0) cart.splice(+i, 1); else cart[+i].quantity = v; changed();
    });
    window.addEventListener('online', function () { renderAll(); sync(false); });
    window.addEventListener('offline', renderAll);
    window.addEventListener('storage', function (e) { if (e.key === KEY_Q) { queue = load(KEY_Q, []); renderAll(); } });
    setInterval(function () { if (queue.some(function (t) { return t.status === 'wait'; })) sync(false); }, 30000);

    // keep this page and its script for the next time without internet (also before the service worker controls the page)
    if ('caches' in window && navigator.onLine) caches.open('stokito-offline-v2').then(function (c) {
        return Promise.all([location.pathname, '/js/caisse-hors-ligne.js?v=1'].map(function (u) {
            return c.match(u).then(function (hit) { return hit || fetch(u, { credentials: 'same-origin' }).then(function (r) { if (r.ok && !r.redirected) return c.put(u, r); }); });
        }));
    }).catch(function () {});

    prune(); renderAll(); sync(false);
})();
