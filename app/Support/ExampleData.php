<?php

namespace App\Support;

use App\Models\Client;
use App\Models\Devis;
use App\Models\Facture;
use App\Models\Product;
use App\Models\Societe;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * « Voir un exemple en 1 clic » (2026-12-17): a new account is empty, so nobody sees a result. One click creates a
 * client, three products and a sent quote (is_example = true) so the PDF and the « Facturer » button are 5 seconds away,
 * and one click removes them again. Never touches real data: everything is flagged.
 */
class ExampleData
{
    /** @return array{example:bool,products:int,devis:int,factures:int} real activity of the current company (examples excluded) */
    public static function state(): array
    {
        return [
            'example' => Devis::where('is_example', true)->exists(),
            'products' => Product::where('is_example', false)->count(),
            'devis' => Devis::where('is_example', false)->count(),
            'factures' => Facture::count(),
        ];
    }

    /**
     * Show the getting-started card until the company has filled « Ma Société », or has its own product and its own
     * quote (2026-12-30: it stayed on the dashboard after the company, logo and details were saved).
     */
    public static function showCard(): bool
    {
        if (! self::concerned() || self::companyFilled()) {
            return false;
        }
        $s = self::state();

        return $s['products'] === 0 || ($s['devis'] === 0 && $s['factures'] === 0);
    }

    /** The card is gone but old examples are still in the lists: their delete button must stay reachable. */
    public static function showCleanup(): bool
    {
        return self::concerned() && self::companyFilled() && Devis::where('is_example', true)->exists();
    }

    private static function concerned(): bool
    {
        $u = auth()->user();

        return $u && ! $u->is_demo && ! $u->is_superadmin && ! $u->project?->hide_start_card;   // hide_start_card: account set up for the client
    }

    /** Sign-up already gives a name and a phone: a logo, an address or an ICE means « Ma Société » was filled. */
    private static function companyFilled(): bool
    {
        $s = Societe::current();

        return filled($s?->logo_path) || filled($s?->address) || filled($s?->ice);
    }

    /** Creates the example once; returns the quote (existing one if already there). */
    public static function create(): Devis
    {
        if ($d = Devis::where('is_example', true)->first()) {
            return $d;
        }

        $societe = Societe::current();
        $ma = strtoupper((string) $societe->currency) === 'MAD';
        $vat = (float) ($societe->tva_rate_default ?: 20);
        $ht = fn (float $ttc) => round($ttc / (1 + $vat / 100), 2);

        return DB::transaction(function () use ($ma, $vat, $ht) {
            // [reference, name, unit, purchase (HT-ish catalogue), sale TTC, stock, alert, quantity on the quote]
            $rows = $ma ? [
                ['EX-001', 'Vis autoperceuse 5,5×50 (boîte 100)', 'boîte', 32, 48, 90, 20, 12],
                ['EX-002', 'Disque à tronçonner 115 mm', 'pièce', 6, 10, 500, 100, 50],
                ['EX-003', 'Peinture antirouille grise 4 L', 'pot', 95, 135, 55, 15, 4],
            ] : [
                ['EX-001', 'Perceuse visseuse 18 V', 'pièce', 78, 119, 12, 5, 2],
                ['EX-002', 'Boîte de vis 4×40 (200)', 'boîte', 5.2, 9.6, 60, 10, 5],
                ['EX-003', 'Gants de chantier', 'paire', 4.1, 7.2, 40, 10, 4],
            ];

            $client = Client::create($ma
                ? ['name' => 'Quincaillerie Alami (exemple)', 'phone' => '06 11 00 00 10', 'address' => 'Casablanca']
                : ['name' => 'Menuiserie Roux (exemple)', 'phone' => '06 39 98 00 10', 'address' => '12 rue des Artisans, 69003 Lyon']);
            $client->forceFill(['is_example' => true])->save();

            $products = [];
            foreach ($rows as $r) {
                $p = Product::create([
                    'reference' => $r[0], 'name' => $r[1], 'unit' => $r[2], 'purchase_price' => $r[3], 'sale_price' => $r[4],
                    'wholesale_price' => $r[4], 'tva_rate' => $vat, 'stock_qty' => $r[5], 'stock_alert_threshold' => $r[6],
                ]);
                $p->forceFill(['is_example' => true])->save();
                $products[] = [$p, $r[7]];
            }

            $devis = Devis::create([
                'client_id' => $client->id,
                'numero' => Tenant::nextNumero(Devis::class, 'DEV-'),
                'date' => now()->toDateString(),
                'valid_until' => now()->addDays(30)->toDateString(),
                'status' => 'sent',
                'objet' => 'Devis exemple',
                'total_ht' => 0, 'total_ttc' => 0, 'tva_rate' => $vat,
                'remise_type' => 'percent', 'remise_value' => 0,
            ]);
            $devis->forceFill(['is_example' => true])->save();

            foreach ($products as [$p, $qty]) {
                $unit = $ht((float) $p->sale_price);
                $devis->items()->create([
                    'product_id' => $p->id, 'quantity' => $qty, 'unit_price' => $unit, 'tva_rate' => $vat,
                    'remise_type' => 'percent', 'remise_value' => 0, 'total' => round($unit * $qty, 2),
                ]);
            }
            $devis->recalculateTotals();

            return $devis->fresh();
        });
    }

    /**
     * Removes the examples. What a real document still uses stays (and is reported): an example quote that became an
     * invoice or a delivery note is kept, with its client and products.
     *
     * @return array{removed:int,kept:int}
     */
    public static function remove(): array
    {
        $removed = 0;
        $kept = 0;

        foreach (Devis::where('is_example', true)->get() as $d) {
            if ($d->factures()->exists() || $d->bonLivraisons()->exists()) {
                $kept++;

                continue;
            }
            $d->items()->delete();
            $d->forceDelete();
            $removed++;
        }

        // an example quote that stays (invoiced / delivered) keeps its client and products with it
        if ($kept === 0) {
            foreach ([Product::class, Client::class] as $model) {
                foreach ($model::where('is_example', true)->get() as $row) {
                    try {
                        $row->delete();             // soft delete first: the Corbeille guard refuses when a real document still uses it
                        $row->forceDelete();
                        $removed++;
                    } catch (QueryException) {
                        $kept++;
                    }
                }
            }
        }

        return ['removed' => $removed, 'kept' => $kept];
    }
}
