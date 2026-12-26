/* Stokito — caisse hors ligne (2026-12-16).
   Works without internet: the catalogue and the sales are kept in localStorage of this device.
   When the connection is back, the sales are sent to /caisse/hors-ligne/sync: a paid sale becomes a
   normal ticket (T-xxxxxx), a sale on credit becomes a BL in the client's name. A sale has a uuid,
   so sending it twice records it once.
   v2: client on the sale, « Vente à crédit », products sold by length / m² (pieces x length x width).
   v3: stock on the products (catalogue stock less the sales not sent yet) and the summary of the day.
   v4: quote (devis) made without internet, and the list of customers. */
(function () {
    'use strict';
    var cfg = JSON.parse(document.getElementById('stk-cfg').textContent);
    var K = cfg.key;
    var KEY_CAT = 'stk_hl_cat_' + K, KEY_Q = 'stk_hl_q_' + K, KEY_N = 'stk_hl_n_' + K, KEY_CART = 'stk_hl_cart_' + K, KEY_CLIENT = 'stk_hl_client_' + K;
    var CACHE = 'stokito-offline-v2';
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
    var client = load(KEY_CLIENT, null); // {id, name}
    var mode = 'especes', creditOpen = false;
    var csrf = null, syncing = false, lastDone = null, barMsg = null;

    // ------------------------------------------------------------ helpers
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function r2(v) { return Math.round((Number(v) + Number.EPSILON) * 100) / 100; }
    function r3(v) { return Math.round((Number(v) + Number.EPSILON) * 1000) / 1000; }
    function money(v) {
        var d = cfg.decimals, s = Math.abs(Number(v)).toFixed(d).split('.');
        s[0] = s[0].replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        return (Number(v) < 0 ? '-' : '') + s.join(',') + ' ' + cfg.currency;
    }
    function nb(v) { return String(r3(v)).replace('.', ','); }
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
    function clients() { return (cat && cat.clients) || []; }
    function canCredit() { return !!(cat && cat.credit); }
    function canDevis() { return !!(cat && cat.devis); }
    function kind(t) { return t.type === 'devis' ? 'devis' : t.type === 'credit' ? 'bon' : 'ticket'; }

    // ------------------------------------------------------------ stock: catalogue stock less what left and is not on the server yet
    function pendingQty() {
        var out = {};
        queue.forEach(function (t) {
            if (t.status === 'ok' || t.type === 'devis') return; // a quote takes nothing out; a sent sale is already in the catalogue stock (refreshed after each send)
            t.lignes.forEach(function (l) { if (l.product_id) out[l.product_id] = r3((out[l.product_id] || 0) + num(l.quantity)); });
        });
        return out;
    }
    function stockOf(p, pend) { return p.stock == null ? null : r3(num(p.stock) - ((pend || pendingQty())[p.id] || 0)); }
    function inCart(id) { return r3(cart.reduce(function (s, l) { return s + (l.product_id === id ? num(l.quantity) : 0); }, 0)); }

    // ------------------------------------------------------------ length / m² lines
    function hasPieces(l) { return l.dims > 0 && num(l.nombre) > 0 && num(l.longueur) > 0 && (l.dims === 1 || num(l.largeur) > 0); }
    function piecesText(l) { return nb(l.nombre) + ' × ' + nb(l.longueur) + ' m' + (l.dims === 2 ? ' × ' + nb(l.largeur) + ' m' : ''); }
    /** quantity = pieces x length (x width); without a length the pieces are the quantity (same rule as the till) */
    function withQuantity(l) {
        if (!l.dims) return l;
        if (hasPieces(l)) l.quantity = r2(num(l.nombre) * num(l.longueur) * (l.dims === 2 ? num(l.largeur) : 1));
        else if (num(l.longueur) <= 0) l.quantity = r3(num(l.nombre));
        else l.quantity = 0; // m² without width
        return l;
    }

    // ------------------------------------------------------------ cart
    function add(p) {
        lastDone = null;
        for (var i = 0; i < cart.length; i++) {
            var c = cart[i];
            if (c.product_id !== p.id) continue;
            if (!c.dims) { c.quantity = r3(c.quantity + 1); return changed(); }
            if (num(c.longueur) === num(p.long || 0) && num(c.largeur) === num(p.larg || 0)) { c.nombre = r3(num(c.nombre) + 1); withQuantity(c); return changed(); }
        }
        var l = { product_id: p.id, reference: p.ref, designation: p.name, quantity: 1, prix_unitaire_ttc: p.price, tva_rate: p.tva, unit: p.unit, dims: p.dims || 0 };
        if (l.dims) { l.nombre = 1; l.longueur = p.long || ''; l.largeur = l.dims === 2 ? (p.larg || '') : ''; withQuantity(l); }
        cart.push(l);
        changed();
    }
    function changed() { save(KEY_CART, cart); $('err').textContent = ''; $('credit-err').textContent = ''; renderCart(); renderGrid(); renderDone(); }
    function bump(i, d) {
        var l = cart[i]; if (!l) return;
        if (l.dims) { l.nombre = r3(num(l.nombre) + d); if (l.nombre <= 0) cart.splice(i, 1); else withQuantity(l); }
        else { l.quantity = r3(l.quantity + d); if (l.quantity <= 0) cart.splice(i, 1); }
        changed();
    }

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

    // ------------------------------------------------------------ client (datalist: name · code, matched back to its id)
    function clientLabel(c) { return c.name + (c.code ? ' · ' + c.code : '') + (c.phone ? ' · ' + c.phone : ''); }
    function pickClient(v) {
        v = v.trim();
        if (!v) { client = null; }
        else {
            var low = v.toLowerCase(), list = clients();
            var hit = list.filter(function (c) { return clientLabel(c).toLowerCase() === low; })[0]
                || list.filter(function (c) { return c.name.toLowerCase() === low; })[0];
            client = hit ? { id: hit.id, name: hit.name } : null;
            if (!hit) $('client').setCustomValidity('Client inconnu');
        }
        if (client || !v) $('client').setCustomValidity('');
        save(KEY_CLIENT, client);
        renderClient();
    }

    function checkCart(errEl) {
        if (!cart.length) { errEl.textContent = 'Le ticket est vide.'; return false; }
        for (var i = 0; i < cart.length; i++) {
            if (cart[i].dims === 2 && num(cart[i].longueur) > 0 && num(cart[i].largeur) <= 0) { errEl.textContent = 'Indiquez la largeur de « ' + cart[i].designation + ' ».'; return false; }
            if (!(cart[i].quantity > 0)) { errEl.textContent = 'Quantité positive obligatoire sur chaque ligne.'; return false; }
        }
        if (cartTotal() <= 0) { errEl.textContent = 'Le total du ticket doit être positif.'; return false; }
        return true;
    }
    function lines() {
        return cart.map(function (l) {
            var o = { product_id: l.product_id, reference: l.reference, designation: l.designation, quantity: l.quantity, prix_unitaire_ttc: l.prix_unitaire_ttc, tva_rate: l.tva_rate };
            if (l.dims) { o.dims = l.dims; o.nombre = num(l.nombre); o.longueur = num(l.longueur); o.largeur = num(l.largeur); }
            return o;
        });
    }
    function push(t) {
        var n = load(KEY_N, 0) + 1;
        t.uuid = uuid(); t.num = 'HL-' + String(n).padStart(4, '0'); t.created_at = new Date().toISOString(); t.status = 'wait'; t.magasin_id = (cat && cat.magasin_id) || null;
        t.lignes = lines(); t.total = cartTotal();
        if (client) { t.client_id = client.id; t.client_name = client.name; }
        queue.push(t);
        if (!save(KEY_Q, queue)) { queue.pop(); return false; }
        save(KEY_N, n);
        cart = []; save(KEY_CART, cart);
        client = null; save(KEY_CLIENT, null); $('client').value = '';
        lastDone = t.uuid; creditOpen = false; $('err').textContent = '';
        $('recu').value = ''; $('acompte').value = ''; $('echeance').value = ''; $('q').value = '';
        renderAll(); $('q').focus();
        sync(false);
        return true;
    }

    function encaisser() {
        var total = cartTotal(), err = $('err');
        if (!checkCart(err)) return;
        var recu = total, pay = {};
        if (mode === 'especes') {
            var v = $('recu').value.trim();
            recu = v === '' ? total : r2(num(v));
            if (recu + 0.004 < total) { err.textContent = 'Paiement insuffisant : il manque ' + money(total - recu) + '.'; return; }
            pay.especes = recu;
        } else pay.carte = total;
        push({ type: 'ticket', paiements: pay, mode: mode, recu: recu, rendu: mode === 'especes' ? r2(recu - total) : 0 });
    }

    function vendreACredit() {
        var err = $('credit-err');
        if (!checkCart(err)) return;
        if (!client) { err.textContent = 'Choisissez le client : une vente à crédit doit être au nom de quelqu’un.'; $('client').focus(); return; }
        var total = cartTotal(), acompte = r2(num($('acompte').value)), m = $('acompte-mode').value;
        if (acompte < 0 || acompte - total > 0.004) { err.textContent = 'Le montant payé tout de suite doit être entre 0 et ' + money(total) + '.'; return; }
        push({ type: 'credit', acompte: acompte, mode: acompte > 0 ? m : 'especes', echeance: acompte > 0 && isPapier(m) ? $('echeance').value : '', recu: acompte, rendu: 0 });
    }
    function faireDevis() {
        var err = $('err');
        if (!checkCart(err)) return;
        if (!client) { err.textContent = 'Choisissez le client du devis.'; $('client').focus(); return; }
        push({ type: 'devis', mode: 'especes', recu: 0, rendu: 0 });
    }
    function isPapier(m) { return ((cat && cat.papier) || []).indexOf(m) >= 0; }

    // ------------------------------------------------------------ provisional ticket / BL
    function printTicket(t) {
        var w = window.open('', '_blank', 'width=420,height=700');
        if (!w) { alert('Autorisez les fenêtres pour imprimer le ticket.'); return; }
        var credit = t.type === 'credit', devis = t.type === 'devis';
        var rows = t.lignes.map(function (l) {
            var q = l.dims && l.nombre && l.longueur ? piecesText(l) + ' = ' + nb(l.quantity) : nb(l.quantity);
            return '<tr><td colspan="2">' + esc(l.designation) + '</td></tr><tr><td>' + esc(q) + ' x ' + esc(money(l.prix_unitaire_ttc)) +
                '</td><td class="r">' + esc(money(lineTotal(l))) + '</td></tr>';
        }).join('');
        var title = t.status === 'ok' ? (devis ? 'Devis ' : credit ? 'Bon de livraison ' : 'Ticket ') + esc(t.numero) : (devis ? 'DEVIS PROVISOIRE ' : credit ? 'BON DE LIVRAISON PROVISOIRE ' : 'TICKET PROVISOIRE ') + esc(t.num);
        var pay = devis ? '' : credit
            ? '<tr><td>Payé</td><td class="r">' + esc(money(t.acompte || 0)) + '</td></tr><tr class="b"><td>Reste à payer</td><td class="r">' + esc(money(r2(t.total - (t.acompte || 0)))) + '</td></tr>'
            : '<tr><td>' + (t.mode === 'especes' ? 'Espèces reçues' : 'Carte bancaire') + '</td><td class="r">' + esc(money(t.recu)) + '</td></tr>' +
              (t.rendu > 0 ? '<tr class="b"><td>Rendu</td><td class="r">' + esc(money(t.rendu)) + '</td></tr>' : '');
        w.document.write('<!DOCTYPE html><html><head><meta charset="utf-8"><title>' + title + '</title><style>' +
            'body{margin:0;font:12px/1.35 "Courier New",monospace}.t{width:72mm;margin:0 auto;padding:4mm 0}.c{text-align:center}.r{text-align:right}' +
            '.b{font-weight:bold}.big{font-size:16px}.sep{border-top:1px dashed #000;margin:6px 0}table{width:100%;border-collapse:collapse}td{padding:1px 0;vertical-align:top}' +
            '.box{border:2px solid #000;padding:3px;margin:4px 0;font-weight:bold;text-align:center}@media print{@page{size:80mm auto;margin:0}}</style></head><body><div class="t">' +
            '<div class="c b big">' + esc(cfg.company) + '</div>' + (cfg.address ? '<div class="c">' + esc(cfg.address) + '</div>' : '') +
            (cfg.phone ? '<div class="c">Tél. ' + esc(cfg.phone) + '</div>' : '') + '<div class="sep"></div>' +
            '<div class="box">' + title + '</div>' + (t.status === 'ok' ? '' : '<div class="c">Fait hors ligne : le numéro définitif est attribué à la synchronisation.</div>') +
            '<div>' + esc(dt(t.created_at)) + ' · ' + esc(cfg.user) + '</div>' + (t.client_name ? '<div class="b">Client : ' + esc(t.client_name) + '</div>' : '') +
            (credit ? '<div class="b">Vente à crédit</div>' : '') +
            '<div class="sep"></div><table>' + rows + '</table><div class="sep"></div>' +
            '<table><tr class="b big"><td>TOTAL TTC</td><td class="r">' + esc(money(t.total)) + '</td></tr>' + pay + '</table>' +
            '<div class="sep"></div><div class="c">' + (devis ? 'Devis, à confirmer' : 'Merci de votre visite') + '</div></div><script>window.onload=function(){window.print()}<\/script></body></html>');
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
                csrf = c.csrf; cat = c; save(KEY_CAT, c); renderCatalogueParts();
                var pend = queue.filter(function (t) { return t.status === 'wait' || (manual && t.status === 'err'); });
                if (!pend.length) return null;
                return send(pend.slice(0, 50)).then(refreshCatalogue).then(function () { return queue.some(function (t) { return t.status === 'wait'; }) ? 'more' : null; });
            })
            .then(function (more) { setBar(null); return more; })
            .catch(function (e) { setBar(e && e.user ? e.user : null, !!(e && e.user)); return null; })
            .then(function (more) { syncing = false; renderAll(); if (more) sync(manual); });
    }

    /** after a send: the server stock now includes those sales, so they must stop being taken off on the device */
    function refreshCatalogue() {
        return fetch(cfg.catalogue, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } })
            .then(function (r) { return r.ok && (r.headers.get('content-type') || '').indexOf('json') >= 0 ? r.json() : null; })
            .then(function (c) { if (c && c.key === K) { csrf = c.csrf; cat = c; save(KEY_CAT, c); renderCatalogueParts(); } })
            .catch(function () {});
    }

    function send(list) {
        return fetch(cfg.sync, {
            method: 'POST', credentials: 'same-origin', cache: 'no-store',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ key: K, tickets: list.map(function (t) {
                return { type: t.type || 'ticket', uuid: t.uuid, created_at: t.created_at, magasin_id: t.magasin_id || null, lignes: t.lignes, paiements: t.paiements, client_id: t.client_id || null,
                    acompte: t.acompte || 0, mode: t.mode, echeance: t.echeance || '' };
            }) })
        }).then(function (r) {
            if (r.status === 409) return r.json().then(function (j) { throw { user: j.message }; });
            if (r.status === 419 || r.status === 401) throw { user: 'Session expirée : <a href="' + esc(cfg.login) + '">reconnectez-vous</a>, puis revenez sur cette page.' };
            if (!r.ok) throw { user: 'Envoi refusé par le serveur (' + r.status + '). Nouvel essai automatique.' };
            return r.json();
        }).then(function (j) {
            (j.results || []).forEach(function (res) {
                var t = queue.filter(function (x) { return x.uuid === res.uuid; })[0];
                if (!t) return;
                if (res.ok) { t.status = 'ok'; t.numero = res.numero; t.doc_id = res.id; t.synced_at = new Date().toISOString(); delete t.error; }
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
        if (wait) parts.push('<b>' + wait + ' à envoyer</b>' + (navigator.onLine ? '' : ' · envoi dès que la connexion revient'));
        if (err) parts.push('<b>' + err + ' envoi' + (err > 1 ? 's' : '') + ' refusé' + (err > 1 ? 's' : '') + '</b> (voir la liste)');
        if ((wait || err) && navigator.onLine) parts.push('<button type="button" class="btn dark" id="syncbtn"' + (syncing ? ' disabled' : '') + '>' + (syncing ? 'Envoi…' : 'Envoyer maintenant') + '</button>');
        b.innerHTML = parts.join(' ');
        b.className = 'bar' + (parts.length ? ' show' : '') + ((barMsg && barMsg.err) || err ? ' err' : '');
    }
    function renderGrid() {
        var list = filtered($('q').value), g = $('grid');
        if (!cat) { g.innerHTML = '<div class="empty">Aucun produit sur cet appareil. Ouvrez cette page une fois avec internet pour charger le catalogue.</div>'; $('catinfo').textContent = ''; return; }
        var pend = pendingQty();
        g.innerHTML = list.slice(0, 60).map(function (p) {
            var st = stockOf(p, pend), left = st == null ? null : r3(st - inCart(p.id));
            return '<button type="button" class="prod" data-id="' + p.id + '"><b>' + esc(p.name) + '</b>' + (p.ref ? '<small>' + esc(p.ref) + '</small>' : '') +
                (left == null ? '' : '<small class="stk' + (left <= 0 ? ' low' : '') + '">Stock : ' + esc(nb(left)) + '</small>') +
                '<span>' + esc(money(p.price)) + (p.dims ? ' <small>/ ' + (p.dims === 2 ? 'm²' : 'm') + '</small>' : '') + '</span></button>';
        }).join('') || '<div class="empty">Aucun produit trouvé.</div>';
        $('catinfo').textContent = products().length + ' produits · ' + clients().length + ' clients sur cet appareil · catalogue du ' + dt(cat.at) + (list.length > 60 ? ' · tapez pour voir les autres' : '');
    }
    function renderCatalogueParts() {
        $('stk-clients').innerHTML = clients().map(function (c) { return '<option value="' + esc(clientLabel(c)) + '">'; }).join('');
        renderClients();
        var modes = (cat && cat.modes) || { especes: 'Espèces' }, sel = $('acompte-mode'), cur = sel.value || 'especes';
        sel.innerHTML = Object.keys(modes).map(function (k) { return '<option value="' + esc(k) + '"' + (k === cur ? ' selected' : '') + '>' + esc(modes[k]) + '</option>'; }).join('');
    }
    function renderClients() {
        var q = $('cq').value.trim().toLowerCase();
        var list = clients().filter(function (c) { return !q || clientLabel(c).toLowerCase().indexOf(q) >= 0; });
        $('clist').innerHTML = list.length ? '<table><tbody>' + list.slice(0, 50).map(function (c) {
            return '<tr><td>' + esc(c.name) + (c.code ? ' <span class="muted">' + esc(c.code) + '</span>' : '') + '</td><td>' +
                (c.phone ? '<a href="tel:' + esc(c.phone.replace(/[^0-9+]/g, '')) + '">' + esc(c.phone) + '</a>' : '') +
                '</td><td><button type="button" class="btn light" style="padding:4px 10px" data-client="' + c.id + '">Choisir</button></td></tr>';
        }).join('') + '</tbody></table>' + (list.length > 50 ? '<p class="muted">Tapez pour voir les autres.</p>' : '') : '<p class="muted">Aucun client trouvé.</p>';
    }
    function renderClient() {
        var inp = $('client');
        if (document.activeElement !== inp) {
            var c = client && clients().filter(function (x) { return x.id === client.id; })[0];
            inp.value = client ? (c ? clientLabel(c) : client.name) : '';
        }
    }
    function renderCart() {
        var pend = pendingQty(), byId = {};
        products().forEach(function (p) { byId[p.id] = p; });
        $('lines').innerHTML = cart.map(function (l, i) {
            var p = byId[l.product_id], st = p ? stockOf(p, pend) : null;
            var warn = st != null && inCart(l.product_id) > st ? '<div class="stk low">Stock sur l’appareil : ' + esc(nb(st)) + '</div>' : '';
            var dims = '';
            if (l.dims) {
                dims = '<div class="dims">Nombre <input type="number" inputmode="decimal" step="any" min="0" data-f="nombre" data-i="' + i + '" value="' + esc(l.nombre) + '">' +
                    ' × Longueur <input type="number" inputmode="decimal" step="any" min="0" data-f="longueur" data-i="' + i + '" value="' + esc(l.longueur) + '"> m' +
                    (l.dims === 2 ? ' × Largeur <input type="number" inputmode="decimal" step="any" min="0" data-f="largeur" data-i="' + i + '" value="' + esc(l.largeur) + '"> m' : '') +
                    ' = <b>' + esc(nb(l.quantity)) + ' ' + (l.dims === 2 ? 'm²' : 'm') + '</b></div>';
            }
            var q = l.dims
                ? '<div class="q"><button type="button" data-dec="' + i + '">−</button><span class="muted">pièces</span><button type="button" data-inc="' + i + '">+</button></div>'
                : '<div class="q"><button type="button" data-dec="' + i + '">−</button><input type="number" inputmode="decimal" step="any" min="0" data-f="quantity" data-i="' + i + '" value="' + l.quantity + '"><button type="button" data-inc="' + i + '">+</button></div>';
            return '<div class="line"><div class="n">' + esc(l.designation) + '<div class="muted">' + esc(money(l.prix_unitaire_ttc)) + (l.unit ? ' / ' + esc(l.unit) : '') + '</div>' + warn + '</div>' +
                '<div class="t">' + esc(money(lineTotal(l))) + '</div>' + dims + q +
                '<button type="button" class="x" data-rm="' + i + '">Retirer</button></div>';
        }).join('') || '<p class="muted">Touchez un produit pour l’ajouter.</p>';
        var t = cartTotal();
        $('total').textContent = money(t);
        $('go').disabled = !cart.length;
        $('credit-open').disabled = !cart.length;
        $('credit-open').hidden = !canCredit();
        $('acts').style.gridTemplateColumns = canCredit() ? '' : '1fr';
        $('acts').hidden = creditOpen;
        $('devis-go').hidden = !canDevis() || creditOpen;
        $('devis-go').disabled = !cart.length;
        $('credit').hidden = !creditOpen;
        document.querySelector('.modes').style.display = creditOpen ? 'none' : '';
        $('cashbox').style.display = mode === 'especes' && !creditOpen ? '' : 'none';
        var q2 = [], up = [5, 10, 20, 50, 100, 200];
        up.forEach(function (s) { var v = Math.ceil(t / s) * s; if (t > 0 && v > t && q2.indexOf(v) < 0 && q2.length < 4) q2.push(v); });
        $('quick').innerHTML = t > 0 ? '<button type="button" data-cash="' + t + '">Exact</button>' + q2.map(function (v) { return '<button type="button" data-cash="' + v + '">' + esc(money(v)) + '</button>'; }).join('') : '';
        renderRendu(); renderCredit();
    }
    function renderRendu() {
        var v = $('recu').value.trim(), t = cartTotal(), r = v === '' ? 0 : r2(num(v) - t);
        $('rendu').textContent = mode === 'especes' && v !== '' && cart.length ? (r >= 0 ? 'Rendu : ' + money(r) : 'Il manque ' + money(-r)) : '';
    }
    function renderCredit() {
        var a = r2(num($('acompte').value)), m = $('acompte-mode').value;
        $('acompte-more').hidden = !(a > 0);
        $('echeance-box').hidden = !(a > 0 && isPapier(m));
        $('reste').textContent = money(Math.max(0, r2(cartTotal() - a)));
    }
    function renderDone() {
        var t = lastDone && queue.filter(function (x) { return x.uuid === lastDone; })[0];
        if (!t) { $('done').innerHTML = ''; return; }
        var credit = t.type === 'credit', devis = t.type === 'devis';
        $('done').innerHTML = '<div class="done"><h3>' + (devis ? 'Devis ' : credit ? 'Vente à crédit ' : 'Vente ') + esc(t.status === 'ok' ? t.numero : t.num) + (devis ? ' enregistré' : ' enregistrée') + '</h3><div>Total ' + esc(money(t.total)) +
            (t.client_name ? ' · ' + esc(t.client_name) : '') +
            (credit ? ' · <b>Reste à payer : ' + esc(money(r2(t.total - (t.acompte || 0)))) + '</b>' : (t.rendu > 0 ? ' · <b>Rendu : ' + esc(money(t.rendu)) + '</b>' : '')) + '</div><div class="muted">' +
            (t.status === 'ok' ? 'Envoi fait.' : 'Sur cet appareil, envoi dès que la connexion revient.') + '</div>' +
            '<div class="acts"><button type="button" class="btn dark" data-print="' + t.uuid + '">Imprimer le ' + kind(t) + '</button><button type="button" class="btn light" id="newsale">Nouvelle vente</button></div></div>';
    }
    function renderHist() {
        var list = queue.slice().reverse();
        $('hist').innerHTML = list.length ? '<table><thead><tr><th>Vente</th><th>Date</th><th>Client</th><th>Total</th><th>État</th><th></th></tr></thead><tbody>' + list.map(function (t) {
            var credit = t.type === 'credit';
            var st = t.status === 'ok' ? '<span class="st-ok">Envoi fait : ' + kind(t) + ' ' + esc(t.numero) + '</span>'
                : t.status === 'err' ? '<span class="st-err">Refus : ' + esc(t.error) + '</span>' : '<span class="st-wait">En attente d’envoi</span>';
            return '<tr><td>' + esc(t.num) + (credit ? '<span class="tag">crédit</span>' : t.type === 'devis' ? '<span class="tag">devis</span>' : '') + '</td><td>' + esc(dt(t.created_at)) + '</td><td>' + esc(t.client_name || '—') + '</td><td>' + esc(money(t.total)) +
                '</td><td>' + st + '</td><td><button type="button" class="btn light" style="padding:4px 10px" data-print="' + t.uuid + '">' + (t.type === 'devis' ? 'Devis' : credit ? 'Bon' : 'Ticket') + '</button></td></tr>';
        }).join('') + '</tbody></table>' : '<p class="muted">Rien fait hors ligne pour le moment.</p>';
    }
    function renderResume() {
        var today = new Date().toDateString(), n = 0, ca = 0, cash = 0, carte = 0, autres = 0, reste = 0, nbCredit = 0;
        queue.forEach(function (t) {
            if (t.type === 'devis' || new Date(t.created_at).toDateString() !== today) return; // a quote is not a sale
            n++; ca = r2(ca + t.total);
            if (t.type === 'credit') {
                nbCredit++;
                var a = num(t.acompte);
                reste = r2(reste + Math.max(0, t.total - a));
                if (a > 0) { if (t.mode === 'especes') cash = r2(cash + a); else if (t.mode === 'carte') carte = r2(carte + a); else autres = r2(autres + a); }
            } else if (t.mode === 'carte') carte = r2(carte + t.total);
            else cash = r2(cash + t.total);
        });
        function tile(label, v, sub, cls) { return '<div class="tile' + (cls ? ' ' + cls : '') + '"><small>' + label + '</small><b>' + esc(money(v)) + '</b>' + (sub ? '<span>' + sub + '</span>' : '') + '</div>'; }
        $('resume').innerHTML = n ? tile('Ventes', ca, n + ' vente' + (n > 1 ? 's' : '')) + tile('Espèces à avoir en caisse', cash, 'ventes + acomptes en espèces', 'cash') +
            tile('Carte bancaire', carte, '') + (autres ? tile('Chèques et autres', autres, 'acomptes des ventes à crédit') : '') +
            (nbCredit ? tile('À crédit (reste dû)', reste, nbCredit + ' vente' + (nbCredit > 1 ? 's' : '') + ' à crédit') : '')
            : '<p class="muted">Aucune vente hors ligne aujourd’hui.</p>';
    }
    function renderAll() { renderNet(); renderBar(); renderGrid(); renderClient(); renderCart(); renderDone(); renderResume(); renderHist(); }

    // ------------------------------------------------------------ events
    $('co').textContent = cfg.company;
    $('back').href = cfg.pos;
    $('q').addEventListener('input', renderGrid);
    $('cq').addEventListener('input', renderClients);
    $('devis-go').addEventListener('click', faireDevis);
    $('q').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); byCode(this.value); } });
    $('recu').addEventListener('input', renderRendu);
    $('recu').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); encaisser(); } });
    $('client').addEventListener('change', function () { pickClient(this.value); });
    $('client').addEventListener('blur', function () { pickClient(this.value); });
    $('acompte').addEventListener('input', renderCredit);
    $('acompte-mode').addEventListener('change', renderCredit);
    $('go').addEventListener('click', encaisser);
    $('credit-go').addEventListener('click', vendreACredit);
    document.addEventListener('click', function (e) {
        var el = e.target.closest('button'); if (!el) return;
        var d = el.dataset;
        if (d.id) { var p = products().filter(function (x) { return String(x.id) === d.id; })[0]; if (p) add(p); }
        else if (d.inc) bump(+d.inc, 1);
        else if (d.dec) bump(+d.dec, -1);
        else if (d.rm) { cart.splice(+d.rm, 1); changed(); }
        else if (d.client) {
            var c = clients().filter(function (x) { return String(x.id) === d.client; })[0];
            if (c) { client = { id: c.id, name: c.name }; save(KEY_CLIENT, client); $('client').setCustomValidity(''); $('err').textContent = ''; renderClient(); window.scrollTo(0, 0); }
        }
        else if (d.mode) { mode = d.mode; document.querySelectorAll('[data-mode]').forEach(function (b) { b.classList.toggle('sel', b === el); }); renderCart(); }
        else if (d.cash) { $('recu').value = d.cash; renderRendu(); }
        else if (d.print) { var t = queue.filter(function (x) { return x.uuid === d.print; })[0]; if (t) printTicket(t); }
        else if (el.id === 'newsale') { lastDone = null; renderDone(); $('q').focus(); }
        else if (el.id === 'syncbtn') sync(true);
        else if (el.id === 'credit-open') { creditOpen = true; $('err').textContent = ''; renderCart(); if (!client) $('client').focus(); else $('acompte').focus(); }
        else if (el.id === 'credit-cancel') { creditOpen = false; $('credit-err').textContent = ''; renderCart(); }
    });
    document.addEventListener('change', function (e) {
        var d = e.target.dataset; if (!d || d.i === undefined || !d.f) return;
        var l = cart[+d.i]; if (!l) return;
        if (d.f === 'quantity') { var v = r3(num(e.target.value)); if (v <= 0) cart.splice(+d.i, 1); else l.quantity = v; }
        else { l[d.f] = e.target.value === '' ? '' : r3(num(e.target.value)); withQuantity(l); }
        // redraw once the focus has moved to the next field (Tab / tap), then give that field its focus back
        save(KEY_CART, cart);
        setTimeout(function () {
            var a = document.activeElement, af = a && a.dataset && a.dataset.f, ai = a && a.dataset && a.dataset.i;
            changed();
            var n = af && document.querySelector('[data-f="' + af + '"][data-i="' + ai + '"]');
            if (n) { n.focus(); if (n.select) n.select(); }
        }, 0);
    });
    window.addEventListener('online', function () { renderAll(); sync(false); });
    window.addEventListener('offline', renderAll);
    window.addEventListener('storage', function (e) { if (e.key === KEY_Q) { queue = load(KEY_Q, []); renderAll(); } });
    setInterval(function () { if (queue.some(function (t) { return t.status === 'wait'; })) sync(false); }, 30000);

    // keep this page and its script for the next time without internet (also before the service worker controls the page)
    var me = document.querySelector('script[src*="caisse-hors-ligne.js"]');
    if ('caches' in window && navigator.onLine) caches.open(CACHE).then(function (c) {
        return Promise.all([location.pathname, me ? me.getAttribute('src') : '/js/caisse-hors-ligne.js?v=3'].map(function (u) {
            return c.match(u).then(function (hit) { return hit || fetch(u, { credentials: 'same-origin' }).then(function (r) { if (r.ok && !r.redirected) return c.put(u, r); }); });
        }));
    }).catch(function () {});

    prune(); if (cat) renderCatalogueParts(); renderAll(); sync(false);
})();
