<?php

namespace App\Support;

use App\Models\BonLivraison;
use App\Models\CaisseTicket;
use App\Models\Client;
use App\Models\Devis;
use App\Models\Product;
use App\Models\Societe;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Caisse hors ligne (2026-12-16). The page /caisse/hors-ligne works without internet: it keeps the
 * catalogue and the sales on the device (public/js/caisse-hors-ligne.js). When the connection is back,
 * the sales are sent here:
 *  - a paid sale becomes a normal ticket: numbered T-xxxxxx, signed and chained, stock taken out;
 *  - a sale on credit (2026-12-16, v2) becomes a delivered BL in the client's name, like « Vente à crédit »
 *    on the till, with what was paid at once as a payment.
 * The device only gives a provisional number (HL-…). Products sold by length or m² keep their pieces.
 */
class CaisseHorsLigne
{
    public const MAX_PER_SYNC = 200;

    /** The account the device data belongs to (one project, real or demo). */
    public static function key(): string
    {
        $u = auth()->user();

        return 'p'.$u->project_id.($u->is_demo ? 'd' : '');
    }

    public static function catalogue(): array
    {
        $s = Societe::current();
        $default = $s->tva_franchise ? 0.0 : (float) ($s->tva_rate_default ?? 20);
        $credit = auth()->user()->hasPermission('bl_creer');

        return [
            'key' => self::key(),
            'at' => now()->toIso8601String(),
            'csrf' => csrf_token(),
            'credit' => $credit,
            'devis' => auth()->user()->hasPermission('devis_creer'),
            'magasin_id' => \App\Support\Magasins::activeId(),   // the store this catalogue (and its stock) is the one of
            'modes' => SalesLists::MODES,
            'papier' => SalesLists::MODES_PAPIER,
            'products' => Product::orderBy('name')->get(['id', 'name', 'reference', 'barcode', 'sale_price', 'tva_rate', 'unit', 'longueur', 'largeur', 'stock_qty'])
                ->map(function ($p) use ($s, $default) {
                    $dims = Units::dimensions($p->unit);

                    return [
                        'id' => $p->id, 'name' => (string) $p->name, 'ref' => (string) $p->reference, 'barcode' => (string) $p->barcode,
                        'price' => round((float) $p->sale_price, 2),
                        'tva' => $s->tva_franchise ? 0.0 : ($p->tva_rate !== null ? (float) $p->tva_rate : $default),
                        'unit' => (string) $p->unit,
                        'stock' => round((float) $p->stock_actif, 3), // v3: shown on the device, less the sales not sent yet
                        'dims' => $dims,
                        'long' => $dims && (float) $p->longueur > 0 ? (float) $p->longueur : null,
                        'larg' => $dims === 2 && (float) $p->largeur > 0 ? (float) $p->largeur : null,
                    ];
                })->values()->all(),
            'clients' => Client::orderBy('name')->get(['id', 'code', 'name', 'prenom', 'phone'])
                ->map(fn ($c) => ['id' => $c->id, 'name' => SalesLists::clientLabel($c), 'code' => (string) $c->code, 'phone' => (string) $c->phone])
                ->values()->all(),
        ];
    }

    /**
     * Records the sales sent by a device. Each one gets its own result, so a wrong sale never blocks the others.
     *
     * @return array<int, array{uuid: string, ok: bool, numero?: string, id?: int, duplicate?: bool, error?: string}>
     */
    public static function sync(array $tickets): array
    {
        $out = [];
        foreach (array_slice($tickets, 0, self::MAX_PER_SYNC) as $t) {
            $uuid = is_array($t) ? (string) ($t['uuid'] ?? '') : '';
            if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $uuid)) {
                $out[] = ['uuid' => $uuid, 'ok' => false, 'error' => 'Identifiant de vente invalide.'];

                continue;
            }
            $type = in_array($t['type'] ?? '', ['credit', 'devis'], true) ? $t['type'] : 'ticket';
            if ($done = self::already($uuid, $type)) {
                $out[] = ['uuid' => $uuid, 'ok' => true, 'numero' => $done->numero, 'id' => $done->id, 'duplicate' => true];

                continue;
            }
            try {
                $doc = \App\Support\Magasins::using((int) ($t['magasin_id'] ?? 0), fn () => match ($type) {
                    'credit' => self::recordCredit($uuid, $t),
                    'devis' => self::recordDevis($uuid, $t),
                    default => self::record($uuid, $t),
                });
                $out[] = ['uuid' => $uuid, 'ok' => true, 'numero' => $doc->numero, 'id' => $doc->id];
            } catch (CaisseException $e) {
                $out[] = ['uuid' => $uuid, 'ok' => false, 'error' => $e->getMessage()];
            } catch (QueryException $e) {
                // two tabs sent the same sale at the same moment: the unique index kept one
                $done = self::already($uuid, $type);
                if (! $done) {
                    report($e);
                }
                $out[] = $done ? ['uuid' => $uuid, 'ok' => true, 'numero' => $done->numero, 'id' => $done->id, 'duplicate' => true]
                    : ['uuid' => $uuid, 'ok' => false, 'error' => 'Erreur serveur, nouvel essai plus tard.'];
            }
        }

        return $out;
    }

    protected static function already(string $uuid, string $type): CaisseTicket|BonLivraison|Devis|null
    {
        return match ($type) {
            'credit' => BonLivraison::withTrashed()->where('offline_uuid', $uuid)->first(),
            'devis' => Devis::withTrashed()->where('offline_uuid', $uuid)->first(),
            default => CaisseTicket::where('offline_uuid', $uuid)->first(),
        };
    }

    /** @throws CaisseException */
    protected static function soldAt(array $t): Carbon
    {
        try {
            $at = Carbon::parse((string) ($t['created_at'] ?? ''))->setTimezone(config('app.timezone'))->startOfSecond();
        } catch (\Throwable) {
            throw new CaisseException('Date de vente invalide.');
        }

        return $at->greaterThan(now()) ? now()->startOfSecond() : $at; // device clock ahead
    }

    /** Till cart lines from the device lines (price and VAT as shown on the device: what the customer paid). */
    protected static function cart(array $t, bool $needProducts): array
    {
        $ids = collect($t['lignes'] ?? [])->pluck('product_id')->filter()->map(fn ($v) => (int) $v)->all();
        $products = Product::whereIn('id', $ids)->get()->keyBy('id');
        $cart = [];
        foreach ((array) ($t['lignes'] ?? []) as $l) {
            if (! is_array($l)) {
                continue;
            }
            $p = $products[(int) ($l['product_id'] ?? 0)] ?? null;
            if (! $p && $needProducts) {
                throw new CaisseException('Le produit « '.mb_substr((string) ($l['designation'] ?? '?'), 0, 80).' » n’existe plus : refaites cette opération dans Stokito en ligne.');
            }
            $line = $p ? Caisse::lineFor($p) : ['product_id' => null, 'reference' => mb_substr((string) ($l['reference'] ?? ''), 0, 100),
                'designation' => (string) ($l['designation'] ?? ''), 'remise_pct' => 0, 'tva_rate' => 0];
            $line['quantity'] = round((float) ($l['quantity'] ?? 0), 3);
            $line['prix_unitaire_ttc'] = round((float) ($l['prix_unitaire_ttc'] ?? 0), 2);
            if (isset($l['tva_rate']) && is_numeric($l['tva_rate'])) {
                $line['tva_rate'] = max(0, min(100, (float) $l['tva_rate']));
            }
            // sold by length / m²: pieces x length (x width), kept only when they really give the quantity
            $dims = (int) ($l['dims'] ?? 0);
            $n = (float) ($l['nombre'] ?? 0);
            $long = (float) ($l['longueur'] ?? 0);
            $larg = $dims === 2 ? (float) ($l['largeur'] ?? 0) : 0;
            if (in_array($dims, [1, 2], true) && $n > 0 && $long > 0 && ($dims === 1 || $larg > 0)
                && abs(round($n * $long * ($dims === 2 ? $larg : 1), 2) - $line['quantity']) < 0.005) {
                $line += ['dims' => $dims, 'nombre' => $n, 'longueur' => $long, 'largeur' => $dims === 2 ? $larg : ''];
            }
            $cart[] = $line;
        }

        return $cart;
    }

    /** @throws CaisseException */
    protected static function record(string $uuid, array $t): CaisseTicket
    {
        $at = self::soldAt($t);
        $cart = array_map(function ($l) {
            if (! empty($l['dims'])) {
                $detail = ' · '.Units::detail((object) ['nombre' => $l['nombre'], 'longueur' => $l['longueur'], 'largeur' => $l['largeur'] ?: null]);
                $l['designation'] = mb_substr((string) $l['designation'], 0, 255 - mb_strlen($detail)).$detail;
            }

            return $l;
        }, self::cart($t, false));
        $pay = array_map(fn ($v) => is_numeric($v) ? (float) $v : 0, (array) ($t['paiements'] ?? []));
        $client = ! empty($t['client_id']) ? Client::find((int) $t['client_id']) : null; // gone: the sale stays « client comptoir »

        return DB::transaction(function () use ($cart, $pay, $client, $uuid, $at) {
            $ticket = Caisse::encaisser($cart, $pay, $client, ['offline_uuid' => $uuid, 'offline_at' => $at]);
            Caisse::journal('HORS_LIGNE', "Ticket {$ticket->numero} : vente hors ligne du ".$at->format('d/m/Y H:i').' synchronisée',
                ['ticket_id' => $ticket->id, 'uuid' => $uuid, 'vendu_le' => $at->format('Y-m-d H:i:s')]);

            return $ticket;
        });
    }

    /** @throws CaisseException */
    protected static function recordCredit(string $uuid, array $t): BonLivraison
    {
        if (! auth()->user()->hasPermission('bl_creer')) {
            throw new CaisseException('Votre compte ne peut pas créer de bons de livraison : vente à crédit refusée.');
        }
        $at = self::soldAt($t);
        $client = Client::find((int) ($t['client_id'] ?? 0));
        if (! $client) {
            throw new CaisseException('Le client de cette vente à crédit n’existe plus.');
        }
        $cart = self::cart($t, true);
        $acompte = round(max(0, (float) ($t['acompte'] ?? 0)), 2);
        if ($cart && $acompte > 0) {
            // the device adds TTC lines, the BL totals from HT: a cent or two can differ
            $total = VenteCredit::total(array_values(array_filter($cart, fn ($l) => $l['quantity'] > 0)));
            if ($acompte > $total && $acompte - $total < 0.05) {
                $acompte = $total;
            }
        }
        $mode = (string) ($t['mode'] ?? 'especes');
        $echeance = ! empty($t['echeance']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $t['echeance']) ? (string) $t['echeance'] : null;

        return VenteCredit::enregistrer($cart, $client, $acompte, $mode, $echeance, ['offline_uuid' => $uuid, 'offline_at' => $at]);
    }

    /** A quote made without internet (2026-12-26): a draft, with the prices shown on the device; the stock does not move. */
    protected static function recordDevis(string $uuid, array $t): Devis
    {
        if (! auth()->user()->hasPermission('devis_creer')) {
            throw new CaisseException('Votre compte ne peut pas créer de devis.');
        }
        $at = self::soldAt($t);
        $client = Client::find((int) ($t['client_id'] ?? 0));
        if (! $client) {
            throw new CaisseException('Le client de ce devis n’existe plus.');
        }
        $cart = array_values(array_filter(self::cart($t, true), fn ($l) => $l['quantity'] > 0 && $l['prix_unitaire_ttc'] >= 0));
        if (! $cart) {
            throw new CaisseException('Le devis est vide.');
        }
        $lignes = VenteCredit::lignes($cart);

        return DB::transaction(function () use ($lignes, $client, $uuid, $at) {
            $devis = Devis::create([
                'client_id' => $client->id,
                'numero' => Tenant::nextNumero(Devis::class, 'DEV-'),
                'date' => $at->toDateString(),
                'valid_until' => $at->copy()->addDays((int) (Societe::current()->devis_validite_jours ?: 30))->toDateString(),
                'status' => 'draft',
                'tva_rate' => max(array_column($lignes, 'tva_rate')),
                'sans_tva' => false,
                'remise_type' => 'fixed',
                'remise_value' => 0,
                'total_ht' => 0,
                'total_ttc' => 0,
            ]);
            $devis->forceFill(['offline_uuid' => $uuid, 'offline_at' => $at])->save();
            foreach ($lignes as $line) {
                $devis->items()->create($line);
            }
            $devis->recalculateTotals();

            return $devis->fresh();
        });
    }
}
