<?php

namespace App\Support;

use App\Models\AvoirClient;
use App\Models\BonLivraison;
use App\Models\Client;
use App\Models\Devis;
use App\Models\Facture;
use App\Models\ReglementClient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Sales lists (2026-11-26): one place for the filters, totals and printable pages of
 * Devis, Bons de livraison, Factures, Règlements clients and Soldes clients, so the
 * screen and the printed list always show the same rows.
 */
class SalesLists
{
    public const MODES = ['especes' => 'Espèces', 'virement' => 'Virement', 'versement' => 'Versement', 'transfert' => 'Transfert cash', 'cheque' => 'Chèque', 'effet' => 'Effet', 'carte' => 'Carte', 'prelevement' => 'Prélèvement'];

    /** modes that come with a bank, a number and a due date */
    public const MODES_PAPIER = ['cheque', 'effet'];

    /** client name + first name + code search on a relation */
    public static function whereClient(Builder $q, string $s): Builder
    {
        return $q->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$s}%")->orWhere('prenom', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%"));
    }

    public static function clientLabel(?Client $c): string
    {
        return $c ? trim(($c->prenom ? $c->prenom.' ' : '').$c->name) : '—';
    }

    protected static function dates(Builder $q, array $f): Builder
    {
        $start = $f['dateStart'] ?? null;
        $end = $f['dateEnd'] ?? null;
        // an « Au » earlier than « Du » lists everything up to « Au » instead of nothing
        if ($start && $end && $end < $start) {
            $start = null;
        }

        return $q->when($start, fn ($q, $d) => $q->whereDate('date', '>=', $d))
            ->when($end, fn ($q, $d) => $q->whereDate('date', '<=', $d));
    }

    /** one customer, one product, a number, a price list (2026-12-08) */
    protected static function more(Builder $q, array $f): Builder
    {
        $numero = trim((string) ($f['numero'] ?? ''));
        $tarif = (string) ($f['tarif'] ?? '');

        return $q->when((int) ($f['clientId'] ?? 0), fn ($q, $id) => $q->where('client_id', $id))
            ->when((int) ($f['productId'] ?? 0), fn ($q, $id) => $q->whereHas('items', fn ($i) => $i->where('product_id', $id)))
            ->when((int) ($f['userId'] ?? 0), fn ($q, $id) => $q->where('created_by', $id))
            ->when($numero !== '', fn ($q) => $q->where('numero', 'like', "%{$numero}%"))
            ->when(in_array($tarif, ['normal', 'gros'], true), fn ($q) => $q->where('tarif_gros', $tarif === 'gros'));
    }

    public static function devis(array $f): Builder
    {
        $s = trim((string) ($f['search'] ?? ''));
        $q = Devis::query()->with(['client', 'items.product'])
            ->when($s !== '', fn ($q) => $q->where(fn ($w) => self::whereClient($w->where('numero', 'like', "%{$s}%"), $s)))
            ->when($f['numeroSearch'] ?? null, fn ($q, $n) => $q->where('numero', 'like', "%{$n}%"));

        // 2026-12-14: transferred quotes stay in the list (owner wants to reuse them for another BL)

        return self::dates(self::more($q, $f), $f)->latest('date')->latest('id');
    }

    public static function bonLivraisons(array $f): Builder
    {
        $s = trim((string) ($f['search'] ?? ''));
        $q = BonLivraison::query()->with(['client', 'facture', 'reglements', 'retours', 'items.product', 'chargementAuto.lignes'])
            ->when($s !== '', fn ($q) => $q->where(fn ($w) => self::whereClient($w->where('numero', 'like', "%{$s}%"), $s)));

        return self::dates(self::more($q, $f), $f)->latest('date')->latest('id');
    }

    /** loading slips (2026-12-10): number, delivery note(s), client; same Du / Au dates as the other lists */
    public static function chargements(array $f): Builder
    {
        $s = trim((string) ($f['search'] ?? ''));
        $bl = fn ($b) => $b->where('numero', 'like', "%{$s}%")->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$s}%")->orWhere('prenom', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%"));
        $q = \App\Models\BonDeChargement::query()->with(['bonLivraison.client', 'bonLivraisons.client', 'lignes'])
            ->when($s !== '', fn ($q) => $q->where(fn ($w) => $w->where('numero', 'like', "%{$s}%")->orWhereHas('bonLivraison', $bl)->orWhereHas('bonLivraisons', $bl)));

        return self::dates($q, $f)->latest('date')->latest('id');
    }

    public static function factures(array $f): Builder
    {
        $s = trim((string) ($f['search'] ?? ''));
        $q = Facture::query()->with(['client', 'bonLivraison', 'remplacement', 'items.product'])
            ->when($s !== '', fn ($q) => $q->where(fn ($w) => self::whereClient($w->where('numero', 'like', "%{$s}%"), $s)
                ->orWhereHas('bonLivraison', fn ($b) => $b->where('numero', 'like', "%{$s}%"))));

        return self::dates(self::more($q, $f), $f)->latest('date')->latest('id');
    }

    public static function reglements(array $f): Builder
    {
        $s = trim((string) ($f['search'] ?? ''));
        $q = ReglementClient::query()->with(['client', 'facture', 'bonLivraison'])
            ->when($s !== '', fn ($q) => $q->where(fn ($w) => self::whereClient($w->whereHas('facture', fn ($x) => $x->where('numero', 'like', "%{$s}%"))->orWhereHas('bonLivraison', fn ($x) => $x->where('numero', 'like', "%{$s}%")), $s)));

        return self::dates($q, $f)->latest('date')->latest('id');
    }

    public static function totals(string $type, array $f): array
    {
        return match ($type) {
            'devis' => (function () use ($f) {
                $q = self::devis($f)->reorder();
                $acc = (clone $q)->where('status', 'accepted');

                return ['Devis' => (string) (clone $q)->count(), 'Total TTC' => Fmt::money((clone $q)->sum('total_ttc')), 'Acceptés (TTC)' => Fmt::money($acc->sum('total_ttc'))];
            })(),
            'bl' => (function () use ($f) {
                $q = self::bonLivraisons($f)->reorder();

                return ['Bons de livraison' => (string) (clone $q)->count(), 'Total' => Fmt::money((clone $q)->sum('total')), 'À livrer' => (string) (clone $q)->where('status', 'draft')->count()];
            })(),
            'factures' => (function () use ($f) {
                $q = self::factures($f)->reorder();
                $ttc = (float) (clone $q)->sum('total_ttc');
                $paye = (float) (clone $q)->sum('montant_paye');
                $avoirs = (float) AvoirClient::whereIn('facture_id', (clone $q)->select('id'))->sum('montant');

                return ['Factures' => (string) (clone $q)->count(), 'Total TTC' => Fmt::money($ttc), 'Encaissé' => Fmt::money($paye), 'Reste à encaisser' => Fmt::money(max(0, $ttc - $paye - $avoirs))];
            })(),
            'dossiers' => (function () use ($f) {
                $soldes = self::dossiersClients((string) ($f['search'] ?? ''))->map(fn ($c) => $c->solde());

                return ['Clients' => (string) $soldes->count(), 'Total dû par les clients' => Fmt::money($soldes->filter(fn ($v) => $v > 0)->sum())];
            })(),
            'chargements' => (function () use ($f) {
                $q = self::chargements($f)->reorder();

                return ['Bons de chargement' => (string) (clone $q)->count(), 'À charger' => (string) (clone $q)->where('status', 'preparation')->count(), 'Chargés' => (string) (clone $q)->whereIn('status', ['charge', 'livre'])->count()];
            })(),
            'reglements' => (function () use ($f) {
                $q = self::reglements($f)->reorder();

                return ['Règlements' => (string) (clone $q)->count(), 'Total encaissé' => Fmt::money((clone $q)->sum('montant'))];
            })(),
            default => [],
        };
    }

    /**
     * "Dupliquer" for BL / factures: the create form opens already filled (nothing is saved, no number
     * used, no stock moved until "Enregistrer"). Same mechanism as the Copilot (CopilotPrefill).
     */
    public static function prefillUrl(string $formClass, string $route, $doc, array $props, string $message): string
    {
        $items = $doc->items->whereNotNull('product_id')->map(fn ($i) => ['product_id' => $i->product_id, 'quantity' => (float) $i->quantity,
            'unit_price' => (float) $i->unit_price, 'tva_rate' => $i->tva_rate !== null ? (float) $i->tva_rate : (float) $doc->tva_rate]
            + ($i->getAttribute('remise_type') !== null ? ['remise_type' => $i->remise_type, 'remise_value' => (float) ($i->remise_value ?? 0)] : [])
            + ($i->getAttribute('nombre') !== null ? ['nombre' => (float) $i->nombre, 'longueur' => (float) $i->longueur,
                'largeur' => $i->largeur !== null ? (float) $i->largeur : ''] : []))->values()->all();
        $key = Str::random(24);
        Cache::put('copilot:'.auth()->id().':'.$key, ['form' => $formClass, 'party_field' => 'client_id', 'party_id' => $doc->client_id,
            'items' => $items, 'notes' => (string) ($doc->notes ?? ''), 'props' => $props, 'message' => $message], now()->addHours(6));

        return route($route, ['copilot' => $key]);
    }

    /** Printable list (route {type}.print): columns, rows and totals with the same filters as the screen. */
    public static function printData(string $type, array $f): array
    {
        $money = fn ($v) => Fmt::money($v);
        $client = fn ($c) => self::clientLabel($c).($c?->code ? ' ('.$c->code.')' : '');

        return match ($type) {
            'devis' => ['Liste des devis', ['N°', 'Client', 'Date', 'Valable jusqu’au', 'Statut', ['Total TTC', 'r']],
                self::devis($f)->get()->map(fn ($d) => [$d->numero, $client($d->client), $d->date?->format('d/m/Y'), $d->valid_until?->format('d/m/Y') ?? '—', Fmt::status($d->status), $money($d->total_ttc)])->all()],
            'bl' => ['Liste des bons de livraison', ['N°', 'Client', 'Date', 'Statut', 'Facture', ['Total', 'r']],
                self::bonLivraisons($f)->get()->map(fn ($b) => [$b->numero, $client($b->client), $b->date?->format('d/m/Y'), Fmt::status($b->status), $b->facture?->numero ?? '—', $money($b->total)])->all()],
            'dossiers' => ['Dossier clients', ['Code', 'Client', 'Téléphone', ['Solde', 'r']],
                self::dossiersClients((string) ($f['search'] ?? ''))->map(fn ($c) => [$c->code ?? '—', self::clientLabel($c), $c->phone ?: '—', $money($c->solde())])->all()],
            'chargements' => ['Liste des bons de chargement', ['N°', 'BL', 'Client', 'Date', 'Chauffeur', 'Véhicule', 'Commercial', 'Chargement', 'Statut'],
                self::chargements($f)->get()->map(function ($b) {
                    $bl = $b->bonLivraison ?? $b->bonLivraisons->first();
                    $n = $b->lignes->count();

                    return [$b->numero, ($bl?->numero ?? '—').($b->bonLivraisons->count() > 1 ? ' +'.($b->bonLivraisons->count() - 1) : ''), $bl?->client ? self::clientLabel($bl->client) : '—', $b->date?->format('d/m/Y'),
                        $b->chauffeur ?: '—', $b->vehicule ?: '—', $b->commercial ?: '—', $b->lignes->filter(fn ($l) => $l->estComplete())->count().' / '.$n.' ligne'.($n > 1 ? 's' : ''),
                        \App\Models\BonDeChargement::STATUTS[$b->status] ?? $b->status];
                })->all()],
            'factures' => ['Liste des factures', ['N°', 'BL', 'Client', 'Date', 'Échéance', 'Statut', ['Total TTC', 'r'], ['Reste', 'r']],
                self::factures($f)->get()->map(fn ($x) => [$x->numero, $x->bonLivraison?->numero ?? '—', $client($x->client), $x->date?->format('d/m/Y'), $x->due_date?->format('d/m/Y') ?? '—', Fmt::status($x->status), $money($x->total_ttc), $money($x->resteAPayer())])->all()],
            'reglements' => ['Liste des règlements clients', ['Date', 'Client', 'Facture', 'Mode', 'N° chèque', ['Montant', 'r']],
                self::reglements($f)->get()->map(fn ($r) => [$r->date?->format('d/m/Y'), $client($r->client), $r->facture?->numero ?? $r->bonLivraison?->numero ?? '—', self::MODES[$r->mode] ?? ucfirst((string) $r->mode), implode(' · ', array_filter([$r->banque, $r->numero_cheque ? 'n° '.$r->numero_cheque : null, $r->tireur, $r->observation()])) ?: '—', $money($r->montant)])->all()],
            'soldes' => (function () use ($f, $money) {
                $s = trim((string) ($f['search'] ?? ''));
                $marge = (bool) auth()->user()?->hasPermission('marges');
                $rows = [];
                foreach (self::soldesClients($s, (string) ($f['solde'] ?? 'tous')) as $c) {
                    $p = self::soldeFigures($c, $marge);
                    $rows[] = array_merge([self::clientLabel($c), $c->phone ?: '—', $money($p['ventes'])], $marge ? [$money($p['marge'])] : [], [$money($p['reglements']), $money($p['avoirs']), $money($p['solde'])]);
                }
                $cols = array_merge(['Client', 'Téléphone', ['Total ventes (BL / factures)', 'r']], $marge ? [['Marge', 'r']] : [], [['Total règlements', 'r'], ['Total avoirs', 'r'], ['Solde', 'r']]);

                return ['État des soldes clients', $cols, $rows];
            })(),
            'plafonds' => (function () use ($f, $money) {
                $clients = self::plafondClients((string) ($f['search'] ?? ''));
                $rows = [];
                $tot = array_fill_keys(['plafond', 'echues', 'non_echues', 'cheques', 'encours', 'dispo'], 0.0);
                foreach ($clients as $c) {
                    $p = self::plafondFigures($c);
                    foreach ($tot as $k => $_) {
                        $tot[$k] += $p[$k];
                    }
                    $rows[] = [$c->code ?? '—', self::clientLabel($c), $money($p['plafond']), $money($p['echues']), $money($p['non_echues']), $money($p['cheques']),
                        $money($p['encours']), self::signed($p['dispo'], $money), self::PLAFOND_STATUTS[$p['statut']]];
                }
                if ($rows) {
                    $rows[] = ['TOTAL', '', $money($tot['plafond']), $money($tot['echues']), $money($tot['non_echues']), $money($tot['cheques']), $money($tot['encours']), self::signed($tot['dispo'], $money), ''];
                }

                return ['État des plafonds clients', ['Code', 'Client', ['Plafond autorisé', 'r'], ['Factures échues', 'r'], ['Factures non échues', 'r'], ['Chèques / effets en portefeuille', 'r'],
                    ['Encours total', 'r'], ['Solde disponible', 'r'], 'Statut'], $rows];
            })(),
        };
    }

    /** the clients of « Dossier clients » (search also reads the phone), with their balance */
    public static function dossiersClients(string $search = '')
    {
        $s = trim($search);

        return Client::query()->when($s !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('prenom', 'like', "%{$s}%")
            ->orWhere('code', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")))->orderBy('name')->get();
    }

    /** $solde: tous / debiteur (the client owes us) / crediteur (we owe the client) */
    public static function soldesClients(string $search = '', string $solde = 'tous')
    {
        $s = trim($search);

        $clients = Client::query()->when($s !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('prenom', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%")))
            ->orderBy('name')->get();

        return self::filtreSolde($clients, $solde);
    }

    /** keeps the accounts whose balance is positive (debiteur) or negative (crediteur); positive = the third party owes us for a client */
    public static function filtreSolde($rows, string $solde, bool $fournisseur = false)
    {
        if (! in_array($solde, ['debiteur', 'crediteur'], true)) {
            return $rows;
        }
        // client: positive balance = he owes us (débiteur); supplier: positive balance = we owe him (he is créditeur)
        $positif = ($solde === 'debiteur') !== $fournisseur;

        return $rows->filter(fn ($r) => $positif ? $r->solde() > 0.009 : $r->solde() < -0.009)->values();
    }

    /**
     * One line of the « état des soldes clients » (2026-12-10). Sales = what is owed through invoices (till tickets excluded) and delivery
     * notes not invoiced yet, as in Client::solde(); the margin (sale - purchase price, line discounts taken) covers the same documents.
     * Positive solde = the client owes us.
     */
    public static function soldeFigures(Client $c, bool $avecMarge = false): array
    {
        $ventes = (float) $c->factures()->whereNull('caisse_ticket_id')->sum('total_ttc') + (float) $c->bonLivraisons()->whereDoesntHave('facture')->sum('total');
        $marge = null;
        if ($avecMarge) {
            $marge = 0.0;
            $lignes = \App\Models\BonLivraisonItem::whereHas('bonLivraison', fn ($q) => $q->where('client_id', $c->id)->whereDoesntHave('facture'))->with('product:id,purchase_price')->get()
                ->concat(\App\Models\FactureItem::whereHas('facture', fn ($q) => $q->where('client_id', $c->id)->whereNull('caisse_ticket_id'))->with('product:id,purchase_price')->get());
            foreach ($lignes as $l) {
                if ($l->product_id) {
                    $marge += $l->net() - (float) ($l->product->purchase_price ?? 0) * (float) $l->quantity;
                }
            }
        }

        return ['ventes' => $ventes, 'marge' => $marge, 'reglements' => (float) $c->reglements()->sum('montant'), 'avoirs' => (float) $c->avoirs()->sum('montant'), 'solde' => $c->solde()];
    }

    /** the summary boxes of the « état des soldes clients », for the whole filtered list */
    public static function soldesTotals(string $search = '', bool $avecMarge = false, string $solde = 'tous'): array
    {
        $tot = ['n' => 0, 'ventes' => 0.0, 'marge' => 0.0, 'reglements' => 0.0, 'avoirs' => 0.0, 'solde' => 0.0];
        foreach (self::soldesClients($search, $solde) as $c) {
            $p = self::soldeFigures($c, $avecMarge);
            $tot['n']++;
            foreach (['ventes', 'marge', 'reglements', 'avoirs', 'solde'] as $k) {
                $tot[$k] += (float) $p[$k];
            }
        }

        return array_merge(['Nombre de clients' => (string) $tot['n'], 'Total ventes' => Fmt::money($tot['ventes'])], $avecMarge ? ['Marge' => Fmt::money($tot['marge'])] : [],
            ['Total règlements' => Fmt::money($tot['reglements']), 'Total avoirs' => Fmt::money($tot['avoirs']), 'Solde' => Fmt::money($tot['solde'])]);
    }

    public const PLAFOND_STATUTS = ['normal' => 'Normal', 'alerte' => 'Alerte', 'bloque' => 'Bloqué'];

    /** « + 40 000,00 » / « - 15 000,00 » */
    public static function signed(float $v, callable $money): string
    {
        return ($v < 0 ? '- ' : '+ ').$money(abs($v));
    }

    /**
     * One line of the « état des plafonds » (2026-12-10). Overdue = unpaid invoices past their due date; not due = the rest of what
     * the client still owes; cheques and bills in hand are payments not cashed yet (they can still bounce, so they stay in the exposure).
     * Exposure = overdue + not due + cheques in hand; room left = limit - exposure.
     * Blocked when the exposure is over the limit; alert when something is overdue or 80 % of the limit is used.
     */
    public static function plafondFigures(Client $c): array
    {
        $plafond = (float) $c->credit_limit;
        $du = max(0.0, $c->solde());
        $echues = (float) $c->factures()->whereNull('caisse_ticket_id')->where('status', '!=', 'brouillon')->whereNotNull('due_date')
            ->whereDate('due_date', '<', now()->toDateString())->get()->sum(fn ($f) => max(0.0, $f->resteAPayer()));
        $echues = min($echues, $du);
        $cheques = (float) ReglementClient::where('client_id', $c->id)->whereIn('mode', self::MODES_PAPIER)->whereNull('encaisse_le')->sum('montant');
        $encours = $du + $cheques;
        $statut = $plafond > 0 && $encours > $plafond ? 'bloque' : (($echues > 0.005 || ($plafond > 0 && $encours >= 0.8 * $plafond)) ? 'alerte' : 'normal');

        return ['plafond' => $plafond, 'echues' => $echues, 'non_echues' => $du - $echues, 'cheques' => $cheques, 'encours' => $encours, 'dispo' => $plafond - $encours, 'statut' => $statut];
    }

    /** clients with a credit limit, same filter as the Plafonds screen */
    public static function plafondClients(string $search = '')
    {
        $s = trim($search);

        return Client::query()->whereNotNull('credit_limit')->where('credit_limit', '>', 0)
            ->when($s !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('prenom', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%")))
            ->orderBy('name')->get();
    }

    public static function plafondsTotals(string $search = ''): array
    {
        $p = self::plafondClients($search)->map(fn ($c) => self::plafondFigures($c));

        return ['Clients' => (string) $p->count(), 'Bloqués' => (string) $p->where('statut', 'bloque')->count(), 'En alerte' => (string) $p->where('statut', 'alerte')->count(),
            'Encours total' => Fmt::money($p->sum('encours')), 'Total dépassement' => Fmt::money($p->map(fn ($x) => max(0, -$x['dispo']))->sum())];
    }

    public static function totalSoldes(string $search = ''): float
    {
        $s = trim($search);

        return (float) Client::query()->when($s !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('prenom', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%")))
            ->get()->sum(fn ($c) => max(0, $c->solde()));
    }
}
