{{-- one document (devis, facture, BL, bon de commande): pdf.document prints one, pdf.documents several (2026-11-27) --}}
    @php
        // "sans entête": the paper already carries the letterhead -> no logo / company block / legal footer
        $withHeader = $showHeader ?? true;
        $sansTva = $sansTva ?? false;   // « TVA » box unchecked: one « Total », no HT / VAT / TTC wording
        $cty = \App\Support\Countries::for($societe);
        $legalParts = \App\Support\Countries::legalParts($societe);
        $isFr = ($societe->country_code ?? '') === 'FR';
        $groups = $totals['groups'] ?? null;
        $multiVat = $showPrices && is_array($groups) && count($groups) > 1;
        $showRemise = ! empty($totals['remise']);
        // invoices: three lines only, Total HT / Total TVA / Total TTC, like Moroccan supplier invoices (owner, 2026-12-15)
        $troisTotaux = $title === 'Facture';
        $franchise = $isFr && $societe->tva_franchise && in_array($title, ['Facture', 'Devis', 'Avoir'], true);
        // French invoice mentions (2026-11-24), printed only on invoices of French companies
        $mentions = [];
        if ($franchise) { $mentions[] = \App\Support\MentionFranchise::pour($creeLe ?? null).'.'; }
        if ($isFr && $title === 'Facture') {
            $f = $facture ?? null;
            $nat = ['biens' => 'livraison de biens', 'services' => 'prestation de services', 'mixte' => 'livraison de biens et prestation de services'];
            if ($f && $f->nature_operation && isset($nat[$f->nature_operation])) { $mentions[] = 'Nature des opérations : '.$nat[$f->nature_operation].'.'; }
            if ($societe->tva_debits) { $mentions[] = 'Option pour le paiement de la taxe d’après les débits.'; }
            if ($societe->penalites_taux) { $mentions[] = 'Pénalités de retard : '.rtrim($societe->penalites_taux, '. ').', exigibles sans rappel.'; }
            if ($societe->indemnite_40) { $mentions[] = 'Indemnité forfaitaire pour frais de recouvrement en cas de retard de paiement : 40 € (clients professionnels).'; }
            if ($societe->escompte_neant) { $mentions[] = 'Escompte pour paiement anticipé : néant.'; }
        }
        if (in_array($title, ['Facture', 'Devis'], true) && ($assurance = $societe->mentionAssurance())) { $mentions[] = $assurance; }
        $deliveryAddress = ($title === 'Facture' && isset($facture) && $facture->adresse_livraison) ? $facture->adresse_livraison : null;
        $words = null;
        if (! empty($totals['ttc']) && in_array($title, ['Facture', 'Devis', 'Avoir'], true) && class_exists(\NumberFormatter::class)) {
            $nf = new \NumberFormatter('fr', \NumberFormatter::SPELLOUT);
            $ttc = round((float) $totals['ttc'], 2);
            $dh = (int) floor($ttc);
            $cts = (int) round(($ttc - $dh) * 100);
            [$one, $many, $sub] = \App\Support\Countries::words($societe->currency ?: 'MAD');
            $subs = strtoupper((string) $societe->currency) === 'TND' ? (int) round(($ttc - $dh) * 1000) : $cts;
            $words = ucfirst($nf->format($dh)).' '.($dh > 1 ? $many : $one).($sub && $subs ? ' et '.$nf->format($subs).' '.$sub : '').($sansTva ? '' : ' TTC');
        }
        $partyName = trim(($party->full_name ?? null) ?: ($party->name ?? ''));
        $phones = implode(' / ', array_filter([$societe->phone, $societe->phone2]));
        // city printed separately only when the address does not already contain it
        $cityExtra = ($societe->city && ! str_contains(mb_strtolower((string) $societe->address), mb_strtolower($societe->city))) ? $societe->city : null;
        $cur = $societe->currency;
        $hasHt = isset($totals['ht']) && ! $sansTva;
        // invoices with VAT: the totals leave the items table and sit under it, next to the VAT recap (owner, 2026-12-15)
        $cote = $showPrices && $totals && $hasHt && $title === 'Facture';
        $cols = 4 + ($showPrices ? 2 + ($multiVat ? 1 : 0) : 0);   // N°, désignation, unité, quantité [, PU, TVA, total]
        $money = fn ($v) => \App\Support\Fmt::money($v);
        $a5 = config('dompdf.options.default_paper_size') === 'a5';   // « Imprimer A5 »: short headings, wider columns
        $logo = $withHeader ? $societe->logoDataUri() : null;
    @endphp

    {{-- a small sheet needs bigger letters, and air around them --}}
    @if ($a5)
        <style>
            .co-name { font-size: 18px; margin-bottom: 6px; }
            .co-act { font-size: 11px; font-weight: normal; line-height: 1.3; margin-bottom: 6px; }
            .co p { font-size: 11.5px; line-height: 1.3; margin: 2px 0; }
            .co p.co-act { font-size: 11px; margin-bottom: 6px; }
            .logo img { max-width: 100%; max-height: 95px; }
            .place { font-size: 12px; margin-bottom: 10px; }
            table.meta td { font-size: 12px; line-height: 1.25; padding: 3px 0; }
            table.meta td.k { width: 72px; color: #222; }
            .title { margin: 18px 0 14px; }
            .title span { font-size: 19px; letter-spacing: 2px; }
            table.items th { font-size: 11.5px; line-height: 1.2; padding: 7px 4px; }
            table.items td { font-size: 12.5px; line-height: 1.25; padding: 5px 5px; }
            table.items tr.t td.l { font-size: 12px; }
            table.items tr.g td.l, table.items tr.g td.r { font-size: 13.5px; padding-top: 7px; padding-bottom: 7px; }
            .words, .small { font-size: 12px; line-height: 1.35; }
            .sign { font-size: 11px; color: #222; }
            .footer { font-size: 10px; }
            .footer .l1 { font-size: 10.5px; }
            .wm, .wm img { width: 320px; }
            .wm { left: -55px; }
        </style>
    @endif
    {{-- A5 (App\Support\PleinePage): tighter when only the signatures would fall on a new page --}}
    @if (! empty($a5Serre))
        <style>.title { margin: 9px 0 8px; } table.items th { padding: 4px; } table.items td { padding: 3px 5px; } .sign { height: 52px; }</style>
    @endif
    @if ($withHeader)<div class="topbar"></div>@endif
    <table class="head" @if (! $withHeader) style="margin-top:90px;" @endif>
        <tr>
            <td style="width:{{ $a5 ? ($logo ? '42%' : '54%') : '38%' }};" class="co">
                @if ($withHeader)
                    <p class="co-name">{{ $societe->name }}</p>
                    @if ($societe->activite)<p class="co-act">{{ $societe->activite }}</p>@endif
                    @if ($societe->address)<p>{{ $societe->address }}</p>@endif
                    @if ($cityExtra)<p>{{ $cityExtra }}</p>@endif
                    @if ($phones)<p>Tél. : {{ $phones }}</p>@endif
                    @if ($societe->email)<p>{{ $societe->email }}</p>@endif
                @endif
            </td>
            <td style="width:{{ $a5 ? ($logo ? '18%' : '4%') : '24%' }};" class="logo">
                @if ($logo)<img src="{{ $logo }}">@endif
            </td>
            <td style="width:{{ $a5 ? ($logo ? '40%' : '42%') : '38%' }};">
                <div class="place">{{ $societe->city ? $societe->city.', le' : 'Le' }} <strong>{{ $date }}</strong></div>
                <table class="meta">
                    <tr><td class="k">{{ $a5 ? 'N°' : $title.' N°' }}</td><td class="v">{{ $numero }}</td></tr>
                    @if (! empty($magasin))<tr><td class="k">Magasin</td><td>{{ $magasin }}</td></tr>@endif
                    @if ($partyName !== '')<tr><td class="k">{{ $partyLabel }}</td><td class="v">{{ $partyName }}</td></tr>@endif
                    @if ($party->address ?? false)<tr><td class="k">Adresse</td><td>{{ $party->address }}</td></tr>@endif
                    @if ($party->ice ?? false)<tr><td class="k">{{ $cty['client'] }}</td><td class="v">{{ $party->ice }}</td></tr>@endif
                    @if ($party->phone ?? false)<tr><td class="k">Tél.</td><td>{{ $party->phone }}</td></tr>@endif
                    @if (! empty($dueDate))<tr><td class="k">Échéance</td><td>{{ $dueDate }}</td></tr>@endif
                    @if (! empty($validUntil))<tr><td class="k">Valable au</td><td>{{ $validUntil }}</td></tr>@endif
                    @if (! empty($devisRef))<tr><td class="k">Devis</td><td>{{ $devisRef }}</td></tr>@endif
                </table>
            </td>
        </tr>
    </table>

    <div class="title"><span>{{ $docTitle ?? $title }}</span></div>

    @if (! empty($objet) || $deliveryAddress)
        <div class="objet">
            @if (! empty($objet))<p><strong>Objet :</strong> {{ $objet }}</p>@endif
            @if ($deliveryAddress)<p><strong>Livraison :</strong> {{ preg_replace('/\s*\R\s*/', ', ', trim($deliveryAddress)) }}</p>@endif
        </div>
    @endif

    @if ($withHeader && $title === 'Facture' && $societe->rib)
        <div class="rib">C.B.N° : {{ $societe->rib }}</div>
    @endif
    <table class="items">
        <thead>
            <tr>
                <th style="width:{{ $a5 ? '6%' : '5%' }};">N°</th>
                <th>Désignation</th>
                <th style="width:8%;">Unité</th>
                <th style="width:{{ $a5 ? '8%' : '10%' }};">{{ $a5 ? 'Qté' : 'Quantité' }}</th>
                @if ($showPrices)
                    <th style="width:{{ $a5 ? '14%' : '13%' }};">{{ $a5 ? 'Prix U.' : 'Prix unitaire' }}{{ $hasHt ? ' HT' : '' }}</th>
                    @if ($multiVat)<th style="width:7%;">TVA</th>@endif
                    <th style="width:{{ $a5 ? '16%' : '15%' }};">Total{{ $hasHt ? ' HT' : '' }}</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $i => $item)
                <tr @if ($loop->last) id="derniere-ligne" @endif>
                    <td class="c">{{ $loop->iteration }}</td>
                    <td>{{ $item['name'] }}</td>
                    <td class="c">{{ $item['unit'] ?: '-' }}</td>
                    <td class="c">{{ \App\Support\Fmt::qty($item['quantity']) }}@if (! empty($item['poids_text']))<br><span style="font-size:8px; color:#666;">{{ $item['poids_text'] }}</span>@endif</td>
                    @if ($showPrices)
                        <td class="r">{{ $item['unit_price'] !== null ? $money($item['unit_price']) : '' }}</td>
                        @if ($multiVat)<td class="c">{{ \App\Support\DocTotals::label($item['tva_rate'] ?? 0) }} %</td>@endif
                        <td class="r">{{ $item['total'] !== null ? $money($item['total']) : '' }}</td>
                    @endif
                </tr>
            @endforeach

            @if (! empty($a5Vide))
                <tr data-sp="vide"><td style="height:{{ $a5Vide }}px;"></td>@for ($v = 1; $v < $cols; $v++)<td></td>@endfor</tr>
            @endif

            @if ($showPrices && $totals && ! $cote)
                @php $lc = $cols - 3; @endphp
                @if ($hasHt)
                    @if ($showRemise)
                        <tr class="t"><td class="blank" colspan="2"></td><td class="l" colspan="{{ $lc }}">Total brut HT</td><td class="r">{{ $money($totals['brut']) }}</td></tr>
                        <tr class="t"><td class="blank" colspan="2"></td><td class="l" colspan="{{ $lc }}">Remise</td><td class="r">- {{ $money($totals['remise']) }}</td></tr>
                    @endif
                    @if (! empty($totals['acompte']))
                        @if (! $showRemise)<tr class="t"><td class="blank" colspan="2"></td><td class="l" colspan="{{ $lc }}">Total brut HT</td><td class="r">{{ $money($totals['brut']) }}</td></tr>@endif
                        <tr class="t"><td class="blank" colspan="2"></td><td class="l" colspan="{{ $lc }}">Acompte déjà facturé</td><td class="r">- {{ $money($totals['acompte']) }}</td></tr>
                    @endif
                    <tr class="t"><td class="blank" colspan="2"></td><td class="l" colspan="{{ $lc }}">Total HT</td><td class="r">{{ $money($totals['ht']) }}</td></tr>
                    @if ($franchise && (float) $totals['ttc'] === (float) $totals['ht'])
                        <tr class="t"><td class="blank" colspan="2"></td><td class="l" colspan="{{ $lc }}">TVA</td><td class="r">non applicable</td></tr>
                    @elseif ($troisTotaux)
                        <tr class="t"><td class="blank" colspan="2"></td><td class="l" colspan="{{ $lc }}">Total TVA</td><td class="r">{{ $money($totals['ttc'] - $totals['ht']) }}</td></tr>
                    @elseif (is_array($groups) && count($groups))
                        @foreach ($groups as $g)
                            <tr class="t"><td class="blank" colspan="2"></td><td class="l" colspan="{{ $lc }}">TVA {{ \App\Support\DocTotals::label($g['rate']) }} %@if ($multiVat) <span style="font-weight:normal; text-transform:none;">sur {{ $money($g['base']) }}</span>@endif</td><td class="r">{{ $money($g['tva']) }}</td></tr>
                        @endforeach
                    @else
                        <tr class="t"><td class="blank" colspan="2"></td><td class="l" colspan="{{ $lc }}">TVA {{ rtrim(rtrim(number_format($totals['tva_rate'], 2), '0'), '.') }} %</td><td class="r">{{ $money($totals['ttc'] - $totals['ht']) }}</td></tr>
                    @endif
                    <tr class="t g"><td class="blank" colspan="2"></td><td class="l" colspan="{{ $lc }}">Total TTC{{ $title === 'Facture' ? '' : ' ('.$cur.')' }}</td><td class="r">{{ $money($totals['ttc']) }}</td></tr>
                @else
                    @if ($sansTva && $showRemise)
                        <tr class="t"><td class="blank" colspan="2"></td><td class="l" colspan="{{ $lc }}">Total brut</td><td class="r">{{ $money($totals['brut']) }}</td></tr>
                        <tr class="t"><td class="blank" colspan="2"></td><td class="l" colspan="{{ $lc }}">Remise</td><td class="r">- {{ $money($totals['remise']) }}</td></tr>
                    @endif
                    <tr class="t g"><td class="blank" colspan="2"></td><td class="l" colspan="{{ $lc }}">Total{{ $title === 'Facture' ? '' : ' ('.$cur.')' }}</td><td class="r">{{ $money($totals['ttc']) }}</td></tr>
                @endif
            @endif
            @if ($showPrices && $totals && isset($totals['paye']) && ! $cote)
                @if (isset($totals['retour']))<tr class="t"><td class="blank" colspan="2"></td><td class="l" colspan="{{ $cols - 3 }}">Retours</td><td class="r">- {{ $money($totals['retour']) }}</td></tr>@endif
                <tr class="t"><td class="blank" colspan="2"></td><td class="l" colspan="{{ $cols - 3 }}">Déjà réglé</td><td class="r">{{ $money($totals['paye']) }}</td></tr>
                <tr class="t g"><td class="blank" colspan="2"></td><td class="l" colspan="{{ $cols - 3 }}">Reste à payer</td><td class="r">{{ $money($totals['reste']) }}</td></tr>
            @endif
        </tbody>
    </table>

    {{-- invoice: VAT recap (Base TVA / Taux / Montant TVA) on the left, Total HT / Total TVA / Total TTC on the right, like Moroccan supplier invoices (owner, 2026-12-15) --}}
    @if ($cote)
        @php
            $recapG = (is_array($groups) && count($groups))
                ? $groups
                : [['rate' => $totals['tva_rate'] ?? 0, 'base' => $totals['ht'], 'tva' => round($totals['ttc'] - $totals['ht'], 2)]];
            $tvaNonApplicable = $franchise && (float) $totals['ttc'] === (float) $totals['ht'];
        @endphp
        <table style="width:100%; margin-top:34px; page-break-inside:avoid;">
            <tr>
                <td style="width:52%; vertical-align:top; padding:0 30px 0 0;">
                    @unless ($tvaNonApplicable)
                        <table class="items" data-sp="recap-tva" style="width:100%;">
                            <thead>
                                <tr><th>Base TVA (HT)</th><th style="width:20%;">Taux TVA</th><th>Montant TVA</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($recapG as $g)
                                    <tr>
                                        <td class="r">{{ $money($g['base']) }}</td>
                                        <td class="c">{{ \App\Support\DocTotals::label($g['rate']) }} %</td>
                                        <td class="r">{{ $money($g['tva']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endunless
                </td>
                <td style="width:48%; vertical-align:top; padding:0;">
                    <table class="items" data-sp="totaux" style="width:100%;">
                        @if ($showRemise)
                            <tr class="t"><td class="l" style="width:52%;">Total brut HT</td><td class="r">{{ $money($totals['brut']) }}</td></tr>
                            <tr class="t"><td class="l">Remise</td><td class="r">- {{ $money($totals['remise']) }}</td></tr>
                        @endif
                        @if (! empty($totals['acompte']))
                            @if (! $showRemise)<tr class="t"><td class="l" style="width:52%;">Total brut HT</td><td class="r">{{ $money($totals['brut']) }}</td></tr>@endif
                            <tr class="t"><td class="l">Acompte déjà facturé</td><td class="r">- {{ $money($totals['acompte']) }}</td></tr>
                        @endif
                        <tr class="t"><td class="l" style="width:52%;">Total HT</td><td class="r">{{ $money($totals['ht']) }}</td></tr>
                        <tr class="t"><td class="l">{{ $tvaNonApplicable ? 'TVA' : 'Total TVA' }}</td><td class="r">{{ $tvaNonApplicable ? 'non applicable' : $money($totals['ttc'] - $totals['ht']) }}</td></tr>
                        <tr class="t g"><td class="l">Total TTC</td><td class="r">{{ $money($totals['ttc']) }}</td></tr>
                        @if (isset($totals['paye']))
                            @if (isset($totals['retour']))<tr class="t"><td class="l">Retours</td><td class="r">- {{ $money($totals['retour']) }}</td></tr>@endif
                            <tr class="t"><td class="l">Déjà réglé</td><td class="r">{{ $money($totals['paye']) }}</td></tr>
                            <tr class="t g"><td class="l">Reste à payer</td><td class="r">{{ $money($totals['reste']) }}</td></tr>
                        @endif
                    </table>
                </td>
            </tr>
        </table>
    @endif

    {{-- credit notes: VAT recap under the items table --}}
    @if ($showPrices && $totals && $hasHt && $title === 'Avoir' && ! ($franchise && (float) $totals['ttc'] === (float) $totals['ht']))
        @php
            $recap = (is_array($groups) && count($groups))
                ? $groups
                : [['rate' => $totals['tva_rate'] ?? 0, 'base' => $totals['ht'], 'tva' => round($totals['ttc'] - $totals['ht'], 2)]];
        @endphp
        <table class="items" data-sp="recap-tva" style="width:62%; margin-top:12px; page-break-inside:avoid;">
            <thead>
                <tr><th>Base TVA (HT)</th><th style="width:16%;">Taux TVA</th><th>Montant TVA</th><th>Total TTC</th></tr>
            </thead>
            <tbody>
                @foreach ($recap as $g)
                    <tr>
                        <td class="r">{{ $money($g['base']) }}</td>
                        <td class="c">{{ \App\Support\DocTotals::label($g['rate']) }} %</td>
                        <td class="r">{{ $money($g['tva']) }}</td>
                        <td class="r">{{ $money(round($g['base'] + $g['tva'], 2)) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- the customer's credit on a delivery note (option in Ma Société) --}}
    @if (! empty($credit))
        <table style="width:100%; margin-top:14px; page-break-inside:avoid;">
            <tr>
                <td style="width:{{ $a5 ? '40%' : '52%' }}; padding:0;"></td>
                <td style="padding:0;">
                    <table class="items" data-sp="credit" style="width:100%;">
                        <tr class="t"><td class="l" style="width:52%;">Ancien crédit</td><td class="r">{{ $money($credit['ancien']) }}</td></tr>
                        <tr class="t"><td class="l">Ce bon</td><td class="r">{{ $money($credit['bon']) }}</td></tr>
                        @if ($credit['verse'] > 0.009)<tr class="t"><td class="l">Versé</td><td class="r">- {{ $money($credit['verse']) }}</td></tr>@endif
                        <tr class="t g"><td class="l">Nouveau crédit ({{ $cur }})</td><td class="r">{{ $money($credit['nouveau']) }}</td></tr>
                    </table>
                </td>
            </tr>
        </table>
    @endif

    @if ($words)
        <div class="words"><b>Arrêté{{ $title === 'Facture' ? 'e la présente facture' : ($title === 'Avoir' ? ' le présent avoir' : ' le présent devis') }} à la somme de :</b> {{ $words }}.</div>
    @endif
    @if (! empty($paiements))
        <div class="words" style="margin-top:22px;">@foreach ($paiements as $p)<b>{{ $p }}</b>@if (! $loop->last)<br>@endif @endforeach</div>
    @endif
    @if ($title === 'Facture' && $societe->conditions_paiement)
        <div class="small"><strong>Conditions de paiement :</strong> {{ $societe->conditions_paiement }}</div>
    @endif
    @if (! empty($notes) && $title !== 'Facture')
        <div class="small"><strong>Notes :</strong> {{ $notes }}</div>
    @endif
    @if ($mentions)
        <div class="small">@foreach ($mentions as $m){{ $m }}@if (! $loop->last)<br>@endif @endforeach</div>
    @endif

    @if ($title === 'Facture')
        <table class="items" data-sp="visas" style="width:100%; margin-top:{{ empty($a5Serre) ? 42 : 10 }}px; page-break-inside:avoid;">
            <thead>
                <tr><th style="width:40%;">Observations</th><th style="width:25%;">Visa Client</th><th style="width:35%;">Visa {{ $societe->name }}</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td style="height:{{ empty($a5Serre) ? 80 : 40 }}px; vertical-align:top; font-size:9.5px;">{{ $notes ?? '' }}</td>
                    <td></td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    @else
    <table style="width:100%; margin-top:{{ empty($a5Serre) ? 26 : 8 }}px; page-break-inside:avoid;">
        <tr>
            @if ($title === 'Devis')
                <td></td>
                <td class="sign">Cachet de l’entreprise</td>
                <td style="width:18px;"></td>
                <td class="sign">Bon pour accord<br>date et signature du client</td>
            @elseif ($title === 'Bon de Livraison')
                <td></td>
                <td class="sign">Cachet de l’entreprise</td>
                <td style="width:18px;"></td>
                <td class="sign">Reçu par le client<br>date et signature</td>
            @else
                <td></td>
                <td class="sign">Cachet et signature</td>
            @endif
        </tr>
    </table>
    @endif
    <div id="fin-doc"></div>
