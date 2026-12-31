{{-- Till tickets and printable lists sent straight to a Bluetooth/USB thermal printer on Android, through the RawBT app
     (option in Ma Société, 2026-12-31). The page is drawn as a picture, so Arabic and accents print as shown.
     A ticket (.tk) keeps its layout; an A4 list (.sheet) is stacked: one block per line, « column : value ». --}}
@if (in_array($s->ticket_bluetooth, ['58', '80'], true))
<div class="bar" id="bt-bar" style="display:none;flex-direction:column;align-items:center">
    <button type="button" id="bt-print" data-dots="{{ $s->ticket_bluetooth === '58' ? 384 : 576 }}">Imprimer (Bluetooth)</button>
    <a href="https://play.google.com/store/apps/details?id=ru.a402d.rawbtprinter" target="_blank" rel="noopener" style="font:12px sans-serif;color:#000">Nécessite l’application RawBT</a>
</div>
<script>
(function () {
    var ua = navigator.userAgent;
    // large Android tills ask for the "desktop site" and call themselves Linux
    if (! (/Android/i.test(ua) || (/Linux/i.test(ua) && navigator.maxTouchPoints > 1))) return;
    window.ticketBluetooth = true;
    var button = document.getElementById('bt-print');
    var W = Number(button.getAttribute('data-dots'));
    var BASE = W > 400 ? 24 : 22;
    var GAP = 12;
    document.getElementById('bt-bar').style.display = 'flex';

    function draw() {
        var canvas = document.createElement('canvas');
        var ctx = canvas.getContext('2d');
        var ops = [], y = 8;

        function font(size, bold) { return (bold ? 'bold ' : '') + size + 'px "DejaVu Sans Mono", "Droid Sans Mono", monospace'; }
        function width(text, f) { ctx.font = f; return ctx.measureText(text).width; }
        function clean(el) {
            var raw = el.textContent.replace(/^[\n\r\t ]+/, '');
            var text = raw.replace(/\s+/g, ' ').trim();
            return { text: text, indent: raw.charAt(0) === '\u00a0' ? 24 : 0 };
        }
        function wrap(text, f, max) {
            var lines = [], line = '';
            text.split(' ').forEach(function (word) {
                var test = line ? line + ' ' + word : word;
                if (width(test, f) <= max) { line = test; return; }
                if (line) lines.push(line);
                line = word;
                while (line.length > 1 && width(line, f) > max) {
                    var n = line.length - 1;
                    while (n > 1 && width(line.slice(0, n), f) > max) n--;
                    lines.push(line.slice(0, n));
                    line = line.slice(n);
                }
            });
            if (line) lines.push(line);
            return lines;
        }
        function put(text, f, x, top, align) {
            ops.push(function () {
                ctx.font = f; ctx.textAlign = align; ctx.textBaseline = 'top'; ctx.fillStyle = '#000';
                ctx.fillText(text, x, top);
            });
        }
        function block(text, f, size, align, indent) {
            wrap(text, f, W - indent).forEach(function (line) {
                put(line, f, align === 'center' ? W / 2 : align === 'right' ? W : indent, y, align);
                y += Math.round(size * 1.3);
            });
        }

        function pair(left, right, f, size, indent) {
            if (width(left, f) + indent + GAP + width(right, f) <= W) {
                put(left, f, indent, y, 'left');
                put(right, f, W, y, 'right');
                y += Math.round(size * 1.3);
                return;
            }
            block(left, f, size, 'left', indent);
            block(right, f, size, 'right', 0);
        }

        function dashes() {
            var top = y + 8;
            ops.push(function () { ctx.fillStyle = '#000'; for (var x = 0; x < W; x += 14) ctx.fillRect(x, top, 8, 2); });
            y += 18;
        }

        function list(sheet) {
            var big = Math.round(BASE * 1.25);
            var head = sheet.querySelectorAll('header .co, header h1, header .muted');
            Array.prototype.forEach.call(head, function (el) {
                var t = clean(el).text, title = el.tagName === 'H1';
                if (t) block(t, font(title ? big : BASE, title || el.classList.contains('co')), title ? big : BASE, 'center', 0);
            });
            Array.prototype.forEach.call(sheet.querySelectorAll('.totals > div'), function (el) {
                pair(clean(el.querySelector('span')).text, clean(el.querySelector('b')).text, font(BASE, true), BASE, 0);
            });
            dashes();
            var labels = Array.prototype.map.call(sheet.querySelectorAll('thead th'), function (th) { return clean(th).text; });
            Array.prototype.forEach.call(sheet.querySelectorAll('tbody tr'), function (tr) {
                Array.prototype.forEach.call(tr.cells, function (cell, i) {
                    var t = clean(cell).text;
                    if (! t || t === '\u2014') return;
                    if (i === 0) block(t, font(BASE, true), BASE, 'left', 0);
                    else pair(labels[i] + ' :', t, font(BASE, false), BASE, 0);
                });
                dashes();
            });
        }

        function row(tr) {
            var bold = tr.classList.contains('b');
            var size = tr.classList.contains('big') ? Math.round(BASE * 1.25) : BASE;
            var cells = Array.prototype.map.call(tr.cells, clean);
            var f = font(size, bold);
            if (cells.length === 1) { block(cells[0].text, f, size, 'left', cells[0].indent); return; }
            var widths = cells.map(function (c) { return width(c.text, f) + c.indent; });
            var total = widths.reduce(function (a, b) { return a + b; }, 0) + GAP * (cells.length - 1);
            if (cells.length === 2) { pair(cells[0].text, cells[1].text, f, size, cells[0].indent); return; }
            // tax table: shrink until the columns fit, spare room shared between them
            while (total > W && size > 12) {
                size--; f = font(size, bold);
                widths = cells.map(function (c) { return width(c.text, f); });
                total = widths.reduce(function (a, b) { return a + b; }, 0) + GAP * (cells.length - 1);
            }
            var spare = Math.max(0, W - total) / (cells.length - 1), x = 0;
            cells.forEach(function (c, i) {
                if (i === 0) { put(c.text, f, 0, y, 'left'); x = widths[0]; return; }
                x += GAP + spare + widths[i];
                put(c.text, f, Math.min(x, W), y, 'right');
            });
            y += Math.round(size * 1.3);
        }

        var ticket = document.querySelector('.tk');
        if (! ticket) list(document.querySelector('.sheet'));
        Array.prototype.forEach.call(ticket ? ticket.children : [], function (el) {
            if (el.classList.contains('sep')) { dashes(); return; }
            if (el.tagName === 'TABLE') {
                Array.prototype.forEach.call(el.rows, row);
                return;
            }
            var t = clean(el);
            if (! t.text) { y += (parseInt(el.style.height, 10) || 0) * 2; return; }
            var box = el.classList.contains('dup');
            var size = el.classList.contains('big') || box ? Math.round(BASE * 1.25) : BASE;
            var f = font(size, box || el.classList.contains('b'));
            y += (parseInt(el.style.marginTop, 10) || 0) * 2;
            var from = y;
            if (box) y += 8;
            block(t.text, f, size, box || el.classList.contains('c') ? 'center' : 'left', box ? 8 : 0);
            if (box) {
                var to = y + 4;
                ops.push(function () { ctx.lineWidth = 3; ctx.strokeStyle = '#000'; ctx.strokeRect(2, from + 2, W - 4, to - from - 2); });
                y = to + 8;
            }
        });

        canvas.width = W;
        canvas.height = y + 8;
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, W, canvas.height);
        ops.forEach(function (op) { op(); });
        return canvas;
    }

    // ESC/POS: init, the picture in bands (GS v 0), feed, cut (ignored by printers without a cutter)
    function escpos(canvas) {
        var pixels = canvas.getContext('2d').getImageData(0, 0, W, canvas.height).data;
        var line = W / 8;
        var out = [String.fromCharCode(27, 64)];
        for (var top = 0; top < canvas.height; top += 128) {
            var rows = Math.min(128, canvas.height - top);
            var band = String.fromCharCode(29, 118, 48, 0, line, 0, rows & 255, rows >> 8);
            for (var r = top; r < top + rows; r++) {
                for (var b = 0; b < line; b++) {
                    var byte = 0;
                    for (var bit = 0; bit < 8; bit++) {
                        var i = (r * W + b * 8 + bit) * 4;
                        if (pixels[i] * 0.3 + pixels[i + 1] * 0.59 + pixels[i + 2] * 0.11 < 160) byte |= 128 >> bit;
                    }
                    band += String.fromCharCode(byte);
                }
            }
            out.push(band);
        }
        out.push(String.fromCharCode(27, 100, 4, 29, 86, 66, 0));
        return out.join('');
    }

    window.ticketEscpos = function () { return btoa(escpos(draw())); };

    button.addEventListener('click', function () {
        var data = window.ticketEscpos();
        // Android refuses to hand a very large job to another app
        if (data.length > 700000) { window.alert('Trop long pour une imprimante ticket. Filtrez la liste (recherche ou dates), puis réessayez.'); return; }
        window.location.href = 'intent:base64,' + data + '#Intent;scheme=rawbt;package=ru.a402d.rawbtprinter;end;';
    });
})();
</script>
@endif
