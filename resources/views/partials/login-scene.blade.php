{{-- Animated tour of Stokito for the black panel of the login / sign-up pages (2026-12-06).
     Pure SVG + CSS: no image, no video, no script. Yellow + black only. Story, 8 s loop: product -> quote -> invoice -> payment -> sent on WhatsApp. --}}
<style>
.ls{direction:ltr;display:block;width:100%;height:auto;max-height:100%;overflow:visible;animation:ls-in .8s ease both}
.ls text{font-family:Inter,ui-sans-serif,system-ui,sans-serif;font-variant-numeric:tabular-nums}
.ls .card{fill:#27272a;stroke:#3f3f46;stroke-width:1.5}
.ls .i{fill:none;stroke:#ffcc00;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.ls .k{fill:none;stroke:#18181b;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.ls .nd .c{fill:#27272a;stroke:#3f3f46;stroke-width:2;animation:ls-node 8s linear infinite;animation-delay:var(--d)}
.ls .nd .i{animation:ls-icon 8s linear infinite;animation-delay:var(--d)}
.ls .road{stroke:#3f3f46;stroke-width:2;stroke-dasharray:3 7;animation:ls-dash 1.2s linear infinite}
.ls .prog{stroke:#ffcc00;stroke-width:2.5;stroke-linecap:round;stroke-dasharray:100;stroke-dashoffset:100;animation:ls-prog 8s linear infinite}
.ls .bob{animation:ls-bob 6s ease-in-out infinite alternate;animation-delay:var(--b,0s)}
.ls .sv{opacity:0;animation:ls-sv 12s step-end infinite;animation-delay:var(--d)}
.ls .sbar{transform-box:fill-box;transform-origin:left center;animation:ls-sbar 12s linear infinite}
.ls .low{animation:ls-pulse 1.4s ease-in-out infinite alternate}
.ls .ln,.ls .bar{transform-box:fill-box;transform-origin:left center;transform:scaleX(0);animation:ls-grow 8s ease-out infinite;animation-delay:var(--d)}
.ls .bar{transform-origin:center bottom;transform:scaleY(0);animation-name:ls-rise}
.ls .tot{opacity:0;animation:ls-fade 8s ease-out infinite;animation-delay:var(--d)}
.ls .pending{animation:ls-pending 8s ease-in-out infinite}
.ls .paid{transform-box:fill-box;transform-origin:center;opacity:0;animation:ls-paid 8s ease-out infinite}
.ls .wa{opacity:0;animation:ls-wa 8s ease-out infinite}
@keyframes ls-in{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:none}}
@keyframes ls-bob{from{transform:translateY(0)}to{transform:translateY(-4px)}}
@keyframes ls-dash{to{stroke-dashoffset:-10}}
@keyframes ls-node{0%,22%{fill:#ffcc00;stroke:#ffcc00}32%,100%{fill:#27272a;stroke:#3f3f46}}
@keyframes ls-icon{0%,22%{stroke:#18181b}32%,100%{stroke:#ffcc00}}
@keyframes ls-prog{0%{stroke-dashoffset:100;opacity:1}75%,94%{stroke-dashoffset:0;opacity:1}100%{stroke-dashoffset:0;opacity:0}}
@keyframes ls-sv{0%{opacity:1}25%,100%{opacity:0}}
@keyframes ls-sbar{0%,22%{transform:scaleX(1)}25%,47%{transform:scaleX(.954)}50%,72%{transform:scaleX(.888)}75%,97%{transform:scaleX(.842)}100%{transform:scaleX(1)}}
@keyframes ls-pulse{from{opacity:1}to{opacity:.45}}
@keyframes ls-grow{0%{transform:scaleX(0)}6%,96%{transform:scaleX(1)}100%{transform:scaleX(0)}}
@keyframes ls-rise{0%{transform:scaleY(0)}9%,96%{transform:scaleY(1)}100%{transform:scaleY(0)}}
@keyframes ls-fade{0%{opacity:0}6%,96%{opacity:1}100%{opacity:0}}
@keyframes ls-pending{0%,72%{opacity:1}75%,96%{opacity:0}100%{opacity:1}}
@keyframes ls-paid{0%,72%{opacity:0;transform:scale(.7)}77%,94%{opacity:1;transform:scale(1)}99%,100%{opacity:0;transform:scale(1)}}
@keyframes ls-wa{0%,80%{opacity:0;transform:translateY(10px)}86%,95%{opacity:1;transform:none}100%{opacity:0;transform:none}}
@media (prefers-reduced-motion:reduce){
    .ls,.ls *{animation:none!important}
    .ls .ln,.ls .bar,.ls .tot,.ls .paid,.ls .wa,.ls .sv1{opacity:1;transform:none}
    .ls .prog{stroke-dashoffset:0}
    .ls .pending,.ls .dot{display:none}
}
</style>

<svg class="ls" viewBox="0 0 560 382" role="img" aria-label="{{ __('Produit') }} → {{ __('Devis') }} → {{ __('Facture') }} → {{ __('Paiement') }}">
    {{-- the road: dashed track, yellow progress, and a dot that runs through the four steps --}}
    <path class="road" d="M60 40H500"/>
    <path class="prog" pathLength="100" d="M60 40H500"/>
    <g class="dot">
        <circle r="10" fill="#ffcc00" opacity=".25"><animateMotion dur="8s" repeatCount="indefinite" calcMode="linear" keyPoints="0;1;1" keyTimes="0;.75;1" path="M60 40H500"/></circle>
        <circle r="5" fill="#ffcc00"><animateMotion dur="8s" repeatCount="indefinite" calcMode="linear" keyPoints="0;1;1" keyTimes="0;.75;1" path="M60 40H500"/></circle>
    </g>

    {{-- 1 product --}}
    <g class="nd" style="--d:0s" transform="translate(60 40)">
        <circle class="c" r="28"/>
        <g class="i" transform="translate(-14 -14) scale(1.1667)"><path d="M12 3l8 4.5v9L12 21l-8-4.5v-9z M4 7.5l8 4.5 8-4.5 M12 12v9"/></g>
        <text y="60" text-anchor="middle" font-size="16" font-weight="700" fill="#d4d4d8">{{ __('Produit') }}</text>
    </g>
    {{-- 2 quote --}}
    <g class="nd" style="--d:2s" transform="translate(207 40)">
        <circle class="c" r="28"/>
        <g class="i" transform="translate(-14 -14) scale(1.1667)"><path d="M7 3h7l4 4v14H7z M14 3v4h4 M10 12h5 M10 16h5"/></g>
        <text y="60" text-anchor="middle" font-size="16" font-weight="700" fill="#d4d4d8">{{ __('Devis') }}</text>
    </g>
    {{-- 3 invoice --}}
    <g class="nd" style="--d:4s" transform="translate(353 40)">
        <circle class="c" r="28"/>
        <g class="i" transform="translate(-14 -14) scale(1.1667)"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2z M9 8h6 M9 12h6"/></g>
        <text y="60" text-anchor="middle" font-size="16" font-weight="700" fill="#d4d4d8">{{ __('Facture') }}</text>
    </g>
    {{-- 4 payment --}}
    <g class="nd" style="--d:6s" transform="translate(500 40)">
        <circle class="c" r="28"/>
        <g class="i" transform="translate(-14 -14) scale(1.1667)"><path d="M12 3a9 9 0 100 18 9 9 0 000-18z M8 12.5l2.7 2.7L16 9.5"/></g>
        <text y="60" text-anchor="middle" font-size="16" font-weight="700" fill="#d4d4d8">{{ __('Paiement') }}</text>
    </g>

    {{-- stock card --}}
    <g transform="translate(0 124)"><g class="bob" style="--b:0s">
        <rect class="card" width="176" height="204" rx="14"/>
        <rect x="14" y="14" width="26" height="26" rx="8" fill="#ffcc00"/>
        <g class="k" transform="translate(18 18) scale(.7)"><path d="M12 3l8 4.5v9L12 21l-8-4.5v-9z M4 7.5l8 4.5 8-4.5 M12 12v9"/></g>
        <text x="48" y="32" font-size="13" font-weight="600" fill="#d4d4d8">{{ __('Stock') }} · FER-10</text>
        @foreach ([260, 248, 231, 219] as $n => $qty)
            <g class="sv {{ $n === 0 ? 'sv1' : '' }}" style="--d:{{ $n * 3 }}s">
                <text x="14" y="82" font-size="40" font-weight="800" fill="#fff">{{ $qty }}</text>
                <text x="94" y="82" font-size="16" fill="#d4d4d8">{{ __('barres') }}</text>
            </g>
        @endforeach
        <rect x="14" y="96" width="148" height="9" rx="4.5" fill="#3f3f46"/>
        <rect class="sbar" x="14" y="96" width="148" height="9" rx="4.5" fill="#ffcc00"/>
        <path d="M14 120H162" stroke="#3f3f46" opacity=".7"/>
        <text x="14" y="144" font-size="14" fill="#e4e4e7">Fer rond 12</text><text x="162" y="144" font-size="14" font-weight="700" fill="#fff" text-anchor="end">84</text>
        <text x="14" y="168" font-size="14" fill="#e4e4e7">Ciment CPJ 35</text><text x="162" y="168" font-size="14" font-weight="700" fill="#fff" text-anchor="end">140</text>
        <text x="14" y="192" font-size="14" fill="#e4e4e7">Peinture</text>
        <g class="low"><rect x="104" y="178" width="58" height="20" rx="10" fill="#ffcc00" fill-opacity=".16" stroke="#ffcc00" stroke-opacity=".6"/><text x="133" y="192" font-size="11" font-weight="700" fill="#ffcc00" text-anchor="middle">{{ __('Stock bas') }}</text></g>
    </g></g>

    {{-- invoice card --}}
    <g transform="translate(192 124)"><g class="bob" style="--b:-2s">
        <rect class="card" width="176" height="204" rx="14"/>
        <rect x="14" y="14" width="26" height="26" rx="8" fill="#ffcc00"/>
        <g class="k" transform="translate(18 18) scale(.7)"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2z M9 8h6 M9 12h6"/></g>
        <text x="48" y="32" font-size="13" font-weight="600" fill="#d4d4d8">{{ __('Facture') }} FAC-0042</text>
        @foreach ([[62, 96, 36, 3.7], [84, 76, 36, 4.1], [106, 88, 36, 4.5]] as [$y, $w, $w2, $d])
            <rect class="ln" style="--d:{{ $d }}s" x="14" y="{{ $y }}" width="{{ $w }}" height="9" rx="4.5" fill="#52525b"/>
            <rect class="ln" style="--d:{{ $d + .15 }}s" x="{{ 162 - $w2 }}" y="{{ $y }}" width="{{ $w2 }}" height="9" rx="4.5" fill="#71717a"/>
        @endforeach
        <path class="tot" style="--d:4.8s" d="M14 132H162" stroke="#3f3f46"/>
        <text class="tot" style="--d:4.8s" x="14" y="160" font-size="14" fill="#d4d4d8">{{ __('Total') }}</text>
        <text class="tot" style="--d:4.8s" x="162" y="162" font-size="21" font-weight="800" fill="#fff" text-anchor="end">1 240,00</text>
        <g class="pending"><rect x="14" y="172" width="112" height="26" rx="13" fill="none" stroke="#71717a"/><text x="70" y="189.5" font-size="13" font-weight="600" fill="#d4d4d8" text-anchor="middle">{{ __('En attente') }}</text></g>
        <g class="paid"><rect x="14" y="172" width="104" height="26" rx="13" fill="#ffcc00"/><path class="k" d="M26 185l3.5 3.5 6.5-7"/><text x="44" y="190" font-size="13" font-weight="800" fill="#18181b">{{ __('Payée') }}</text></g>
    </g></g>

    {{-- sales card --}}
    <g transform="translate(384 124)"><g class="bob" style="--b:-4s">
        <rect class="card" width="176" height="204" rx="14"/>
        <rect x="14" y="14" width="26" height="26" rx="8" fill="#ffcc00"/>
        <g class="k" transform="translate(18 18) scale(.7)"><path d="M5 20V11 M12 20V4 M19 20v-7"/></g>
        <text x="48" y="32" font-size="13" font-weight="600" fill="#d4d4d8">{{ __('Ventes du mois') }}</text>
        <text class="tot" style="--d:5.2s" x="14" y="76" font-size="30" font-weight="800" fill="#ffcc00">+18 %</text>
        @foreach ([30, 42, 38, 58, 54, 74, 96] as $n => $h)
            <rect class="bar" style="--d:{{ 4.6 + $n * .12 }}s" x="{{ 14 + $n * 22.6 }}" y="{{ 192 - $h }}" width="14" height="{{ $h }}" rx="3" fill="{{ $n === 6 ? '#ffcc00' : '#52525b' }}"/>
        @endforeach
        <path d="M14 193H162" stroke="#3f3f46"/>
    </g></g>

    {{-- sent on WhatsApp --}}
    <g transform="translate(95 336)"><g class="wa">
        <rect width="370" height="40" rx="20" fill="#ffcc00"/>
        <g class="k" transform="translate(16 9) scale(.9)"><path d="M4 5h16v11H9l-5 4z"/></g>
        <text x="46" y="25.5" font-size="15" font-weight="700" fill="#18181b">{{ __('Facture envoyée sur WhatsApp') }}</text>
        <path class="k" d="M326 20.5l3.5 3.5 7-8 M337 20.5l3.5 3.5 7-8"/>
    </g></g>
</svg>
