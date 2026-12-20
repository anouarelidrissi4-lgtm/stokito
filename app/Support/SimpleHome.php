<?php

namespace App\Support;

use App\Models\Product;
use App\Models\StockMovement;

/**
 * Data of the « simple home » (projects.simple_home, 2026-12-20): stock of the whole shop (pieces, references,
 * purchase value, sale value, profit = sale - purchase, no VAT anywhere) and sales of the day / week / year.
 */
class SimpleHome
{
    public static function stock(): array
    {
        $enabled = Magasins::enabled();
        $stores = $enabled ? Magasins::choices() : collect();
        $all = ['pieces' => 0.0, 'refs' => 0, 'achat' => 0.0, 'vente' => 0.0];
        $per = [];
        foreach ($stores as $s) {
            $per[$s->id] = ['name' => $s->name] + $all;
        }

        foreach (Product::query()->get(['id', 'stock_qty', 'purchase_price', 'sale_price']) as $p) {
            $q = max(0.0, (float) $p->stock_qty);
            if ($q > 0) {
                $all['pieces'] += $q;
                $all['refs']++;
                $all['achat'] += $q * (float) $p->purchase_price;
                $all['vente'] += $q * (float) $p->sale_price;
            }
            foreach ($per as $id => &$row) {
                $qs = max(0.0, Magasins::stockOf($p, $id));
                if ($qs > 0) {
                    $row['pieces'] += $qs;
                    $row['refs']++;
                    $row['achat'] += $qs * (float) $p->purchase_price;
                    $row['vente'] += $qs * (float) $p->sale_price;
                }
            }
            unset($row);
        }

        $fin = fn (array $r) => $r + ['profit' => round($r['vente'] - $r['achat'], 2)];

        return ['total' => $fin($all), 'stores' => array_map($fin, array_values($per))];
    }

    /** sales (amount), cash in and number of pieces sold for one period */
    public static function period(\Illuminate\Support\Carbon $from, \Illuminate\Support\Carbon $to): array
    {
        $s = PeriodStats::compute($from, $to);
        $a = $from->toDateString();
        $b = $to->toDateString();
        $mv = fn (string $type, array $refs) => (float) StockMovement::where('type', $type)->whereIn('reference_type', $refs)
            ->whereDate('date', '>=', $a)->whereDate('date', '<=', $b)->sum('quantity');
        $pieces = $mv('exit', ['facture', 'bon_livraison', 'caisse_ticket']) - $mv('entry', ['caisse_ticket']);

        return ['ventes' => $s['ventes'], 'encaisse' => $s['encaisse'], 'pieces' => max(0.0, $pieces)];
    }

    public static function data(): array
    {
        $today = now()->startOfDay();

        return [
            'stock' => self::stock(),
            'periods' => [
                'jour' => self::period($today, $today),
                'semaine' => self::period($today->copy()->subDays(6), $today),
                'annee' => self::period($today->copy()->startOfYear(), $today),
            ],
            'currency' => \App\Models\Societe::current()->currency ?: 'MAD',
            'storesOn' => Magasins::enabled(),
        ];
    }
}
