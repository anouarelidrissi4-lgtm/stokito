//

document.addEventListener('alpine:init', () => {
    Alpine.data('barcodeScanner', (onScan) => ({
        show: false,
        error: null,
        reader: null,

        open() {
            this.show = true;
            this.error = null;
            this.$nextTick(() => this.start());
        },

        close() {
            this.show = false;
            this.stop();
        },

        start() {
            if (typeof ZXing === 'undefined') {
                this.error = "Scanner indisponible (bibliotheque non chargee).";
                return;
            }

            this.reader = new ZXing.BrowserMultiFormatReader();
            this.reader
                .decodeFromVideoDevice(undefined, this.$refs.video, (result) => {
                    if (result) {
                        const code = result.getText();
                        this.stop();
                        this.show = false;
                        this.$wire.call(onScan, code);
                    }
                })
                .catch(() => {
                    this.error = "Impossible d'acceder a la camera.";
                });
        },

        stop() {
            if (this.reader) {
                try {
                    this.reader.reset();
                } catch (e) {
                    // ignore
                }
                this.reader = null;
            }
        },
    }));
});

// Row selection on the lists (2026-12-05): print, Excel and delete what is ticked.
document.addEventListener('alpine:init', () => {
    const boxes = () => [...document.querySelectorAll('main .sp-pick')];
    const rowOf = (box) => box.closest('tr, li, [wire\\:key]');
    const component = (el) => window.Livewire.find(el.closest('[wire\\:id]').getAttribute('wire:id'));

    Alpine.store('rows', {
        ids: [],
        total() { return new Set(boxes().map((b) => b.value)).size; },
        all(on) { this.ids = on ? [...new Set(boxes().map((b) => b.value))] : []; },
        clear() { this.ids = []; },
        // one visible row per selected id (a list has a table and, on phones, cards)
        chosen() {
            const seen = new Set();
            return boxes()
                .filter((b) => this.ids.includes(b.value) && b.offsetParent !== null && !seen.has(b.value) && seen.add(b.value))
                .map((b) => ({ id: b.value, box: b, row: rowOf(b) }));
        },
        // only rows that offer their own delete button can be deleted
        deletable() {
            return this.ids.filter((id) => document.querySelector(`main [wire\\:click="delete(${id})"], main [wire\\:click="supprimer(${id})"]`));
        },
        remove() {
            const ids = this.deletable();
            if (!ids.length) return;
            const left = this.ids.length - ids.length;
            const text = `Supprimer ${ids.length} élément(s) ? C'est définitif.` + (left ? `\n${left} ne peuvent pas être supprimés et seront gardés.` : '');
            if (!window.confirm(text)) return;
            component(boxes()[0]).call('deleteSelection', ids.map(Number));
            this.ids = [];
        },
        print() {
            const keep = new Set(this.chosen().map((c) => c.row));
            const hidden = boxes().map(rowOf).filter((r) => r && !keep.has(r));
            document.querySelectorAll('main tr[wire\\:key*="-d-"]').forEach((r) => hidden.push(r));
            hidden.forEach((r) => r.setAttribute('data-sp-hide', ''));
            const back = () => { hidden.forEach((r) => r.removeAttribute('data-sp-hide')); window.removeEventListener('afterprint', back); };
            window.addEventListener('afterprint', back);
            window.print();
        },
        excel() {
            const chosen = this.chosen();
            if (!chosen.length) return;
            // a list with its own Excel file (products) makes it on the server
            if (chosen[0].box.closest('[data-xlsx]')) {
                component(chosen[0].box).call('exportSelection', this.ids.map(Number));
                return;
            }
            const clean = (t) => {
                let v = t.replace(/\s*\n\s*/g, ' ').trim();
                if (/^-?\d[\d\s]*(,\d+)?$/.test(v)) v = v.replace(/\s/g, '');
                if (/^[=+@]/.test(v)) v = "'" + v;                       // never read as a formula
                return '"' + v.replace(/"/g, '""') + '"';
            };
            const table = chosen[0].row.closest('table');
            let lines;
            if (table) {
                const heads = [...table.querySelectorAll('thead th')].map((th) => th.innerText.trim());
                const use = heads.map((h, i) => i).filter((i) => heads[i].toLowerCase() !== 'actions');
                lines = [use.map((i) => clean(heads[i]))].concat(chosen.map((c) => use.map((i) => clean(c.row.children[i]?.innerText ?? ''))));
            } else {
                lines = chosen.map((c) => c.row.innerText.split('\n').map((t) => t.trim()).filter(Boolean).map(clean));
            }
            const link = document.createElement('a');
            link.href = URL.createObjectURL(new Blob(['﻿' + lines.map((l) => l.join(';')).join('\r\n')], { type: 'text/csv;charset=utf-8' }));
            link.download = location.pathname.replace(/^\/|\/$/g, '').replace(/\//g, '-') + '-selection.csv';
            link.click();
            URL.revokeObjectURL(link.href);
        },
        // rows that left the screen (search, filter, delete) are no longer selected
        prune() {
            if (!this.ids.length) return;
            const there = new Set(boxes().map((b) => b.value));
            const ids = this.ids.filter((id) => there.has(id));
            if (ids.length !== this.ids.length) this.ids = ids;
        },
    });
});
document.addEventListener('livewire:init', () => {
    window.Livewire.hook('commit', ({ succeed }) => succeed(() => setTimeout(() => window.Alpine.store('rows')?.prune(), 50)));
});
document.addEventListener('livewire:navigated', () => window.Alpine?.store('rows')?.clear());

// Barcode reader on the till (2026-12-26). A USB or Bluetooth reader types like a very fast keyboard:
// its burst is caught wherever the cursor is, so a scan never lands in a quantity or presses the focused button.
const AZERTY = { '&': '1', 'é': '2', '"': '3', "'": '4', '(': '5', '-': '6', 'è': '7', '_': '8', 'ç': '9', 'à': '0' };
document.addEventListener('alpine:init', () => {
    Alpine.data('lecteurCodes', () => ({
        help: false,
        lu: null,
        buf: '',
        first: 0,
        last: 0,
        field: null,
        before: '',
        timer: null,
        swallow: 0,
        chain: Promise.resolve(),

        init() {
            this.onKey = (e) => this.key(e);
            window.addEventListener('keydown', this.onKey, true);
        },
        destroy() {
            window.removeEventListener('keydown', this.onKey, true);
            clearTimeout(this.timer);
        },

        key(e) {
            if (e.isComposing || e.ctrlKey || e.metaKey || e.altKey) return;
            const now = performance.now();
            if (e.key === 'Enter' || e.key === 'Tab') {
                // a burst already handled by the timer: its late Enter must not press a button
                if (now < this.swallow) { this.stop(e); this.swallow = 0; return; }
                if (this.isScan(4) && now - this.last < 120) { this.stop(e); this.finish(); } else this.reset();
                return;
            }
            if (e.key.length !== 1) return;
            if (!this.buf || now - this.last > 120) {
                this.reset();
                this.first = now;
                const el = document.activeElement;
                this.field = el && el.matches('input:not([type=checkbox]):not([type=radio]), textarea') ? el : null;
                this.before = this.field ? this.field.value : '';
            }
            this.buf += e.key;
            this.last = now;
            // some readers send no Enter: a long burst that stops is a scan too
            clearTimeout(this.timer);
            this.timer = setTimeout(() => {
                if (!this.isScan(8)) return;
                this.swallow = performance.now() + 400;
                this.finish();
            }, 150);
        },

        // nobody types this fast: 50 ms per character at most
        isScan(min) { return this.buf.length >= min && (this.last - this.first) / (this.buf.length - 1) <= 50; },
        stop(e) { e.preventDefault(); e.stopImmediatePropagation(); },
        reset() { clearTimeout(this.timer); this.buf = ''; this.field = null; },

        finish() {
            // a reader set to QWERTY on a French keyboard types &é"'( instead of 12345
            const raw = this.buf.trim();
            const code = [...raw].every((c) => c in AZERTY) ? [...raw].map((c) => AZERTY[c]).join('') : raw;
            const field = this.field, before = this.before;
            this.reset();
            if (field && field.isConnected) {
                field.value = before;
                field.dispatchEvent(new Event('input', { bubbles: true }));
            }
            if (this.help) { this.lu = code; return; }
            if (this.$wire.payOpen || this.$wire.creditOpen) return;   // payment on screen: the scan is ignored
            this.chain = this.chain.then(async () => {
                window.dispatchEvent(new CustomEvent('pos-search', { detail: { q: code } }));
                this.$wire.set('search', code, false);
                await this.$wire.addByCode();
            }).catch(() => {});
        },
    }));
});
