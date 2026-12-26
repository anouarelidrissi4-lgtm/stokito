<?php

namespace App\Support;

use App\Models\BonLivraison;
use App\Models\BonRetour;
use App\Models\BonRetourItem;
use App\Models\AvoirClient;
use App\Models\BonLivraisonItem;
use App\Models\CaisseTicket;
use App\Models\CaisseTicketLigne;
use App\Models\Client;
use App\Models\CommandeClient;
use App\Models\CommandeClientItem;
use App\Models\Depense;
use App\Models\Facture;
use App\Models\FactureItem;
use App\Models\Product;
use App\Models\Project;
use App\Models\ReglementClient;
use App\Models\Societe;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Module « Prévente & Livraison » (2026-12-26).
 *  - prévendeur: visits the customers and takes orders; sees the sale prices and his own commission, never a margin
 *  - livreur: loads the orders sent to him, delivers them and collects the money; no commission
 *  - vendeur (own vehicle): only looks at the stock of the shop; the boss makes him a BL at each loading
 *  - the boss follows everybody on « Équipe terrain »
 *
 * The goods leave the stock when the order is delivered (the BL does it, as everywhere else). Until then an order only
 * reserves them: what the field staff see is « stock - reserved », so two prévendeurs cannot sell the same goods.
 */
class Prevente
{
    public const ROLES = ['prevendeur' => 'Prévendeur', 'livreur' => 'Livreur', 'vendeur' => 'Vendeur avec véhicule'];

    /** home page of each role */
    public const PAGES = ['prevendeur' => 'terrain.prevente', 'livreur' => 'terrain.livraisons', 'vendeur' => 'terrain.stock'];

    public const MODES = ['especes' => 'Espèces', 'cheque' => 'Chèque', 'virement' => 'Virement'];

    public static function enabled(?User $u = null): bool
    {
        $u ??= auth()->user();

        return $u && ! $u->is_demo && (bool) $u->project?->prevente;
    }

    /** everybody who works in the field for this company */
    public static function equipe(?string $role = null, bool $actifs = false): Collection
    {
        return User::where('project_id', auth()->user()->project_id)->whereNotNull('terrain_role')
            ->when($role, fn ($q) => $q->where('terrain_role', $role))
            ->when($actifs, fn ($q) => $q->where('status', 'active'))
            ->orderBy('name')->get();
    }

    /** the livreur an order goes to by itself: only when there is no choice to make */
    public static function livreurAuto(): ?int
    {
        $l = self::equipe('livreur', true);

        return $l->count() === 1 ? $l->first()->id : null;
    }

    // ------------------------------------------------------------------ stock and prices

    /** [product_id => quantity] ordered in the field and not delivered yet */
    public static function reserves(): array
    {
        $commandes = CommandeClient::whereIn('status', ['attente', 'chargee'])
            ->where(fn ($q) => $q->whereNotNull('prevendeur_id')->orWhereNotNull('livreur_id'))->select('id');

        return CommandeClientItem::whereIn('commande_client_id', $commandes)->selectRaw('product_id, sum(quantity) as q')
            ->groupBy('product_id')->pluck('q', 'product_id')->map(fn ($q) => (float) $q)->all();
    }

    public static function disponible(Product $p, array $reserves): float
    {
        return max(0.0, round(Magasins::stockOf($p) - ($reserves[$p->id] ?? 0), 3));
    }

    /** what the customer pays for one unit */
    public static function prix(Product $p, bool $gros = false): float
    {
        return round((float) ($gros && (float) $p->wholesale_price > 0 ? $p->wholesale_price : $p->sale_price), 2);
    }

    /** Morocco: documents without VAT by default, the price list is what the customer pays */
    private static function avecTva(): bool
    {
        return Plans::currency() !== 'MAD' && ! Societe::current()->tva_franchise;
    }

    // ------------------------------------------------------------------ the order

    /** @param array<int|string, mixed> $panier product id => quantity */
    public static function commander(User $prevendeur, ?Client $client, array $panier, bool $gros = false, ?string $notes = null, ?string $prevue = null): CommandeClient
    {
        if (! $client) {
            throw new PreventeException('Choisissez le client.');
        }
        $lignes = [];
        foreach ($panier as $id => $q) {
            $q = is_numeric($q) ? round((float) $q, 2) : 0.0;
            if ($q > 0) {
                $lignes[(int) $id] = min($q, 9999999);
            }
        }
        if (! $lignes) {
            throw new PreventeException('Ajoutez au moins un produit.');
        }

        return DB::transaction(function () use ($prevendeur, $client, $lignes, $gros, $notes, $prevue) {
            self::verrou();
            $produits = Product::whereIn('id', array_keys($lignes))->orderBy('name')->get();
            if ($produits->count() !== count($lignes)) {
                throw new PreventeException('Un produit n’existe plus. Rechargez la page.');
            }
            $reserves = self::reserves();
            $tva = self::avecTva();
            $societe = Societe::current();
            $items = [];
            foreach ($produits as $p) {
                $q = $lignes[$p->id];
                $dispo = self::disponible($p, $reserves);
                if ($q - $dispo > 0.0005) {
                    throw new PreventeException('Stock insuffisant pour « '.$p->name.' » : '.Fmt::qty($dispo).' disponible.');
                }
                $taux = $tva ? (float) ($p->tva_rate ?? $societe->tva_rate_default ?? 0) : 0.0;
                $pu = round(self::prix($p, $gros) / (1 + $taux / 100), 2);
                $items[] = ['product_id' => $p->id, 'quantity' => $q, 'unit_price' => $pu, 'tva_rate' => $taux, 'total' => round($q * $pu, 2)];
            }
            $t = DocTotals::compute(array_map(fn ($l) => [$l['total'], $l['tva_rate']], $items), 0.0);
            $c = new CommandeClient(['client_id' => $client->id, 'numero' => Tenant::nextNumero(CommandeClient::class, 'CMD-'), 'date' => now()->toDateString(),
                'date_prevue' => $prevue ?: null, 'status' => 'attente', 'notes' => trim((string) $notes) ?: null, 'total_ht' => $t['ht'], 'total' => $t['ttc']]);
            $c->forceFill(['prevendeur_id' => $prevendeur->id, 'livreur_id' => self::livreurAuto(), 'commission_pct' => (float) $prevendeur->commission_pct]);
            $c->save();
            foreach ($items as $i) {
                $c->items()->create($i);
            }

            return $c;
        });
    }

    /** the orders and deliveries of one company go one at a time: same stock, same number sequences */
    private static function verrou(): void
    {
        Project::whereKey(auth()->user()->project_id)->lockForUpdate()->first(['id']);
    }

    // ------------------------------------------------------------------ the delivery

    /** orders this livreur may handle: his own, and the ones nobody has yet */
    public static function pour(User $livreur)
    {
        return CommandeClient::query()->where(fn ($q) => $q->where('livreur_id', $livreur->id)
            ->orWhere(fn ($w) => $w->whereNull('livreur_id')->whereNotNull('prevendeur_id')));
    }

    private static function reprendre(User $livreur, int $id, string $statut): CommandeClient
    {
        self::verrou();
        $c = self::pour($livreur)->with('items')->find($id);
        if (! $c || $c->status !== $statut) {
            throw new PreventeException('Cette commande a changé entre-temps. La liste est à jour.');
        }

        return $c;
    }

    /** the goods are in the vehicle */
    public static function charger(User $livreur, int $id): CommandeClient
    {
        return DB::transaction(function () use ($livreur, $id) {
            $c = self::reprendre($livreur, $id, 'attente');
            $c->forceFill(['status' => 'chargee', 'livreur_id' => $livreur->id, 'chargee_le' => now()])->save();

            return $c;
        });
    }

    /** loaded by mistake: back to « à charger » */
    public static function decharger(User $livreur, int $id): CommandeClient
    {
        return DB::transaction(function () use ($livreur, $id) {
            $c = self::reprendre($livreur, $id, 'chargee');
            $c->forceFill(['status' => 'attente', 'chargee_le' => null])->save();

            return $c;
        });
    }

    /** the customer does not want it any more: nothing left the stock, the goods are only free again */
    public static function refuser(User $livreur, int $id, string $motif): CommandeClient
    {
        return DB::transaction(function () use ($livreur, $id, $motif) {
            $c = self::reprendre($livreur, $id, 'chargee');
            $c->forceFill(['status' => 'annulee', 'notes' => trim($c->notes."\nRefusée à la livraison : ".(trim($motif) ?: 'sans motif'))])->save();

            return $c;
        });
    }

    /**
     * Delivered: the order becomes a delivery note (the goods leave the stock) and the money received is recorded on it.
     *
     * @param  array<int|string, mixed>  $quantites  order line id => quantity really delivered (missing = all)
     */
    public static function livrer(User $livreur, int $id, array $quantites, float $montant, string $mode = 'especes', ?string $numeroCheque = null): BonLivraison
    {
        if (! isset(self::MODES[$mode])) {
            throw new PreventeException('Mode de paiement inconnu.');
        }

        return DB::transaction(function () use ($livreur, $id, $quantites, $montant, $mode, $numeroCheque) {
            $c = self::reprendre($livreur, $id, 'chargee');
            $lignes = [];
            foreach ($c->items as $i) {
                $q = array_key_exists($i->id, $quantites) ? $quantites[$i->id] : $i->quantity;
                $q = is_numeric($q) ? round((float) $q, 2) : -1;
                if ($q < 0 || $q - (float) $i->quantity > 0.004) {
                    throw new PreventeException('Vérifiez les quantités : pas plus que la commande.');
                }
                if ($q > 0) {
                    $dims = abs($q - (float) $i->quantity) < 0.005;
                    $lignes[] = ['product_id' => $i->product_id, 'quantity' => $q, 'unit_price' => $i->unit_price, 'remise_type' => 'percent', 'remise_value' => 0,
                        'tva_rate' => $i->tva_rate, 'total' => round($q * (float) $i->unit_price, 2),
                        'nombre' => $dims ? $i->nombre : null, 'longueur' => $dims ? $i->longueur : null, 'largeur' => $dims ? $i->largeur : null];
                }
            }
            if (! $lignes) {
                throw new PreventeException('Rien à livrer : utilisez « Client a refusé ».');
            }
            $taux = max(array_map(fn ($l) => (float) $l['tva_rate'], $lignes));
            $bl = BonLivraison::create(['client_id' => $c->client_id, 'numero' => Tenant::nextNumero(BonLivraison::class, 'BL-'), 'date' => now()->toDateString(),
                'show_prices' => true, 'status' => 'delivered', 'tva_rate' => $taux, 'sans_tva' => $taux <= 0, 'remise_type' => 'percent', 'remise_value' => 0, 'total' => 0]);
            foreach ($lignes as $l) {
                $bl->items()->create($l);
            }
            $bl->recalculateTotals();
            $montant = round($montant, 2);
            if ($montant < 0 || $montant - (float) $bl->total > 0.004) {
                throw new PreventeException('Le montant reçu doit être entre 0 et '.Fmt::money($bl->total).'.');
            }
            if ($montant > 0) {
                ReglementClient::create(['client_id' => $c->client_id, 'bon_livraison_id' => $bl->id, 'montant' => $montant, 'date' => now()->toDateString(), 'mode' => $mode,
                    'numero_cheque' => $mode === 'cheque' ? (trim((string) $numeroCheque) ?: null) : null, 'notes' => 'Règlement du bon de livraison '.$bl->numero])->applyEffects();
            }
            $c->forceFill(['status' => 'livree', 'bon_livraison_id' => $bl->id])->save();
            StockSync::bonLivraison($bl->fresh());
            if (Chargement::enabled()) {
                Chargement::syncFromBl($bl->fresh());
            }

            return $bl->fresh();
        });
    }

    // ------------------------------------------------------------------ the figures

    /** @return array{0: Carbon, 1: Carbon} first and last day of « 2026-12 » (this month when it is not one) */
    public static function mois(?string $m): array
    {
        $d = preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/', (string) $m) ? Carbon::parse($m.'-01') : now()->startOfMonth();

        return [$d->copy()->startOfDay(), $d->copy()->endOfMonth()->startOfDay()];
    }

    /** delivered orders of a prévendeur (or of all) in a period, with what each one earns him */
    public static function livrees(Carbon $du, Carbon $au, ?int $prevendeurId = null): Collection
    {
        return CommandeClient::with(['client', 'bonLivraison.retours'])->where('status', 'livree')
            ->when($prevendeurId, fn ($q, $id) => $q->where('prevendeur_id', $id), fn ($q) => $q->whereNotNull('prevendeur_id'))
            ->whereHas('bonLivraison', fn ($q) => $q->whereDate('date', '>=', $du->toDateString())->whereDate('date', '<=', $au->toDateString()))
            ->get()->each(function (CommandeClient $c) {
                $c->montant_net = max(0.0, round((float) $c->bonLivraison->total - $c->bonLivraison->montantRetour(), 2));
                $c->commission = round($c->montant_net * (float) $c->commission_pct / 100, 2);
            })->sortBy(fn ($c) => $c->bonLivraison->date->format('Ymd').str_pad((string) $c->id, 10, '0', STR_PAD_LEFT))->values();
    }

    /** money a livreur collected in a period */
    public static function encaisse(int $livreurId, Carbon $du, Carbon $au): float
    {
        return round((float) ReglementClient::where('created_by', $livreurId)->whereDate('date', '>=', $du->toDateString())->whereDate('date', '<=', $au->toDateString())->sum('montant'), 2);
    }

    /** what is in the vehicle of a livreur: the orders he loaded and has not delivered @return Collection<int, array{nom: string, unite: ?string, quantite: float}> */
    public static function vehicule(int $livreurId): Collection
    {
        return CommandeClientItem::with(['product' => fn ($q) => $q->withTrashed()])
            ->whereIn('commande_client_id', CommandeClient::where('livreur_id', $livreurId)->where('status', 'chargee')->select('id'))->get()
            ->groupBy('product_id')->map(fn ($l) => ['nom' => (string) $l->first()->product?->name, 'unite' => $l->first()->product?->unit, 'quantite' => (float) $l->sum('quantity')])
            ->sortBy('nom')->values();
    }

    /**
     * « Résultat du mois »: sales - purchase cost of what was sold - expenses - commissions.
     * Same sales as the dashboard (a BL counts until it is invoiced). A company that charges VAT is counted without it.
     * The cost uses today's purchase price of the product; the products without one are counted in « sans_prix ».
     */
    public static function resultat(Carbon $du, Carbon $au): array
    {
        $a = $du->toDateString();
        $b = $au->toDateString();
        $in = fn ($q, string $col = 'date') => $q->whereDate($col, '>=', $a)->whereDate($col, '<=', $b);
        $s = Societe::current();
        $taux = (float) $s->tva_rate_default;
        $ht = self::avecTva() && $taux > 0;
        $factures = fn () => $in(Facture::horsCaisse());
        $bons = fn () => $in(BonLivraison::whereDoesntHave('facture'));
        $tickets = fn () => $in(CaisseTicket::query(), 'created_at');
        $retours = fn () => $in(BonRetour::whereHas('bonLivraison', fn ($q) => $q->whereDoesntHave('facture')));
        $avoirs = $in(AvoirClient::query())->get(['id', 'montant', 'tva_rate']);

        $ventes = $ht
            ? (float) $factures()->sum('total_ht') + (float) $bons()->sum('total_ht') + (float) $tickets()->sum('total_ht') - (float) $retours()->sum('total_ht')
                - Acompte::surBonsDeLaPeriode($a, $b) / (1 + $taux / 100) - $avoirs->sum(fn ($x) => (float) $x->montant / (1 + (float) ($x->tva_rate ?? $taux) / 100))
            : PeriodStats::compute($du, $au)['ventes'];

        $qtes = [];
        $add = function ($q, int $signe = 1) use (&$qtes) {
            foreach ($q->whereNotNull('product_id')->selectRaw('product_id, sum(quantity) as q')->groupBy('product_id')->pluck('q', 'product_id') as $id => $n) {
                $qtes[$id] = ($qtes[$id] ?? 0) + $signe * (float) $n;
            }
        };
        $add(FactureItem::whereIn('facture_id', $factures()->select('id')));
        $add(BonLivraisonItem::whereIn('bon_livraison_id', $bons()->select('id')));
        $add(CaisseTicketLigne::whereIn('ticket_id', $tickets()->select('id')));
        $add(BonRetourItem::whereIn('bon_retour_id', $retours()->select('id')), -1);
        $add(StockMovement::where('reference_type', AvoirStock::TYPE)->where('type', 'entry')->whereIn('reference_id', $avoirs->pluck('id')), -1);
        $cout = 0.0;
        $sansPrix = 0;
        foreach (Product::withTrashed()->whereIn('id', array_keys(array_filter($qtes, fn ($q) => abs($q) > 0.0005)))->get(['id', 'purchase_price']) as $p) {
            $cout += $qtes[$p->id] * (float) $p->purchase_price;
            $sansPrix += (float) $p->purchase_price <= 0 ? 1 : 0;
        }

        $dep = $in(Depense::query());
        $frais = (float) (clone $dep)->sum('montant_ttc') - ($ht ? (float) $dep->sum('montant_tva') : 0);
        $commissions = (float) self::livrees($du, $au)->sum('commission');
        $r = ['ventes' => round($ventes, 2), 'cout' => round($cout, 2), 'frais' => round($frais, 2), 'commissions' => round($commissions, 2)];

        return $r + ['brut' => round($r['ventes'] - $r['cout'], 2), 'net' => round($r['ventes'] - $r['cout'] - $r['frais'] - $r['commissions'], 2), 'sans_prix' => $sansPrix, 'ht' => $ht];
    }
}
