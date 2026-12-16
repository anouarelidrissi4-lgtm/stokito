<?php

namespace App\Support;

use App\Models\CaisseTicket;
use App\Models\Product;
use App\Models\Societe;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Caisse hors ligne (2026-12-16). The page /caisse/hors-ligne works without internet: it keeps the
 * catalogue and the sales on the device (public/js/caisse-hors-ligne.js). When the connection is back,
 * the sales are sent here and become normal tickets: numbered T-xxxxxx, signed and chained like any
 * other ticket, stock taken out. The device only gives a provisional number (HL-…).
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

        return [
            'key' => self::key(),
            'at' => now()->toIso8601String(),
            'csrf' => csrf_token(),
            'products' => Product::orderBy('name')->get(['id', 'name', 'reference', 'barcode', 'sale_price', 'tva_rate', 'unit'])
                ->map(fn ($p) => [
                    'id' => $p->id, 'name' => (string) $p->name, 'ref' => (string) $p->reference, 'barcode' => (string) $p->barcode,
                    'price' => round((float) $p->sale_price, 2),
                    'tva' => $s->tva_franchise ? 0.0 : ($p->tva_rate !== null ? (float) $p->tva_rate : $default),
                    'unit' => (string) $p->unit,
                ])->values()->all(),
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
            if ($done = CaisseTicket::where('offline_uuid', $uuid)->first()) {
                $out[] = ['uuid' => $uuid, 'ok' => true, 'numero' => $done->numero, 'id' => $done->id, 'duplicate' => true];

                continue;
            }
            try {
                $ticket = self::record($uuid, $t);
                $out[] = ['uuid' => $uuid, 'ok' => true, 'numero' => $ticket->numero, 'id' => $ticket->id];
            } catch (CaisseException $e) {
                $out[] = ['uuid' => $uuid, 'ok' => false, 'error' => $e->getMessage()];
            } catch (QueryException $e) {
                // two tabs sent the same sale at the same moment: the unique index kept one
                $done = CaisseTicket::where('offline_uuid', $uuid)->first();
                if (! $done) {
                    report($e);
                }
                $out[] = $done ? ['uuid' => $uuid, 'ok' => true, 'numero' => $done->numero, 'id' => $done->id, 'duplicate' => true]
                    : ['uuid' => $uuid, 'ok' => false, 'error' => 'Erreur serveur, nouvel essai plus tard.'];
            }
        }

        return $out;
    }

    /** @throws CaisseException */
    protected static function record(string $uuid, array $t): CaisseTicket
    {
        try {
            $at = Carbon::parse((string) ($t['created_at'] ?? ''))->setTimezone(config('app.timezone'))->startOfSecond();
        } catch (\Throwable) {
            throw new CaisseException('Date de vente invalide.');
        }
        if ($at->greaterThan(now())) {
            $at = now()->startOfSecond(); // device clock ahead
        }

        $ids = collect($t['lignes'] ?? [])->pluck('product_id')->filter()->map(fn ($v) => (int) $v)->all();
        $products = Product::whereIn('id', $ids)->get()->keyBy('id');
        $cart = [];
        foreach ((array) ($t['lignes'] ?? []) as $l) {
            if (! is_array($l)) {
                continue;
            }
            $p = $products[(int) ($l['product_id'] ?? 0)] ?? null;
            $line = $p ? Caisse::lineFor($p) : ['product_id' => null, 'reference' => mb_substr((string) ($l['reference'] ?? ''), 0, 100),
                'designation' => (string) ($l['designation'] ?? ''), 'remise_pct' => 0, 'tva_rate' => 0];
            // the price and VAT shown on the device are what the customer paid
            $line['quantity'] = round((float) ($l['quantity'] ?? 0), 3);
            $line['prix_unitaire_ttc'] = round((float) ($l['prix_unitaire_ttc'] ?? 0), 2);
            if (isset($l['tva_rate']) && is_numeric($l['tva_rate'])) {
                $line['tva_rate'] = max(0, min(100, (float) $l['tva_rate']));
            }
            $cart[] = $line;
        }
        $pay = array_map(fn ($v) => is_numeric($v) ? (float) $v : 0, (array) ($t['paiements'] ?? []));

        return DB::transaction(function () use ($cart, $pay, $uuid, $at) {
            $ticket = Caisse::encaisser($cart, $pay, null, ['offline_uuid' => $uuid, 'offline_at' => $at]);
            Caisse::journal('HORS_LIGNE', "Ticket {$ticket->numero} : vente hors ligne du ".$at->format('d/m/Y H:i').' synchronisée',
                ['ticket_id' => $ticket->id, 'uuid' => $uuid, 'vendu_le' => $at->format('Y-m-d H:i:s')]);

            return $ticket;
        });
    }
}
