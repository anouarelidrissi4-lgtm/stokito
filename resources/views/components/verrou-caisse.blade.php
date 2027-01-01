{{-- idle clock of a till (2027-01-01, App\Support\VerrouCaisse): after N minutes without a touch the server locks the account --}}
@if (auth()->user() && ($minutes = \App\Support\VerrouCaisse::minutes()) > 0)
    <script>
        window.stkVerrouCfg = @js(['minutes' => $minutes, 'uid' => auth()->id(), 'reprise' => (bool) session()->pull('caisse_reprise'),
            'poser' => route('caisse.verrou.poser', [], false), 'ecran' => route('caisse.verrou', [], false), 'token' => csrf_token()]);
        (function () {
            function cle() { return 'stk_vu_' + window.stkVerrouCfg.uid; }
            function noter() { localStorage.setItem(cle(), Date.now()); }
            if (window.stkVerrouCfg.reprise) noter();
            if (window.stkVeille) { window.stkVeille(); return; }
            var ferme = false, dernier = 0;
            function depasse() {
                var t = +localStorage.getItem(cle());
                return t > 0 && Date.now() - t > window.stkVerrouCfg.minutes * 60000;
            }
            function fermer() {
                if (ferme || !navigator.onLine) return;
                ferme = true;
                var c = window.stkVerrouCfg;
                fetch(c.poser, { method: 'POST', credentials: 'same-origin', redirect: 'manual', headers: { 'X-CSRF-TOKEN': c.token } })
                    .finally(function () { location.replace(c.ecran); });
            }
            window.stkVeille = function () {
                if (depasse()) fermer();
                else if (!localStorage.getItem(cle())) noter();
            };
            function geste() {
                if (depasse()) { fermer(); return; }
                if (Date.now() - dernier > 1000) { dernier = Date.now(); noter(); }
            }
            ['pointerdown', 'pointermove', 'keydown', 'input', 'wheel', 'touchstart', 'scroll'].forEach(function (e) {
                addEventListener(e, geste, { passive: true, capture: true });
            });
            // the touch that wakes a sleeping till must not press a button
            addEventListener('click', function (e) { if (ferme) { e.preventDefault(); e.stopPropagation(); } }, true);
            document.addEventListener('visibilitychange', window.stkVeille);
            setInterval(window.stkVeille, 5000);
            window.stkVeille();
        })();
    </script>
@endif
