<?php

namespace App\Support;

use App\Models\Magasin;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Several stores in one company (2026-12-20).
 *
 * Rule that keeps everything else working: products.stock_qty is the TOTAL over all the stores (dashboard, Copilot,
 * exports, alerts read it as before). The default store holds « total - what the other stores hold », so only the
 * other stores have rows in product_stocks. A company with a single store has no row anywhere and nothing changes.
 * A stock movement or a document carries magasin_id; empty means the default store (everything made before).
 */
class Magasins
{
    /** per application instance (one per request, one per test): [cacheKey => value] */
    private static ?\WeakMap $bags = null;

    private static ?int $override = null;

    private static function bag(): \ArrayObject
    {
        self::$bags ??= new \WeakMap();

        return self::$bags[app()] ??= new \ArrayObject();
    }

    public static function flush(): void
    {
        self::bag()->exchangeArray([]);
    }

    private static function key(string $what): string
    {
        $u = auth()->user();

        return $what.':'.($u?->id ?? 0).':'.($u?->project_id ?? 0).':'.(int) ($u?->is_demo ?? 0);
    }

    /** every store of the company, the default first (archived ones included: documents still point to them) */
    public static function all(): Collection
    {
        return self::bag()[self::key('all')] ??= Magasin::orderByDesc('is_default')->orderBy('name')->get();
    }

    /** the stores a document can be made in */
    public static function choices(): Collection
    {
        return self::all()->where('actif', true)->values();
    }

    /** the multi-store mode: two stores or more (a company with one store, or none, works as before) */
    public static function enabled(): bool
    {
        return self::all()->count() >= 2;
    }

    public static function defaultId(): ?int
    {
        return self::all()->firstWhere('is_default', true)?->id;
    }

    /** the store the signed-in user works in (null when there is only one store) */
    public static function activeId(): ?int
    {
        if (self::$override !== null) {
            return self::$override;
        }
        if (! self::enabled()) {
            return null;
        }
        $mine = (int) auth()->user()?->magasin_id;

        return self::choices()->contains('id', $mine) ? $mine : self::defaultId();
    }

    public static function active(): ?Magasin
    {
        $id = self::activeId();

        return $id ? self::all()->firstWhere('id', $id) : null;
    }

    public static function name(?int $id): string
    {
        return (string) (self::all()->firstWhere('id', $id ?: self::defaultId())?->name ?? '');
    }

    public static function setActive(int $id): void
    {
        abort_unless(self::choices()->contains('id', $id), 404);
        $u = auth()->user();
        if ($u && ! $u->is_demo) {
            DB::table('users')->where('id', $u->id)->update(['magasin_id' => $id]);
            $u->magasin_id = $id;
        }
        self::flush();
    }

    /** runs $fn as if $id were the active store (a sale made offline, synced later from another store) */
    public static function using(?int $id, \Closure $fn)
    {
        $id = $id && self::choices()->contains('id', $id) ? $id : null;
        $old = self::$override;
        self::$override = $id ?? $old;
        try {
            return $fn();
        } finally {
            self::$override = $old;
        }
    }

    /** the plan allows several stores: Pro and Premium (the demo is shared by everybody, so no) */
    public static function allowed(): bool
    {
        return Plans::magasinsAllowed();
    }

    /** stores a company may have (the default one included): 2, unless the owner raised it for this company (projects.max_magasins) */
    public static function limit(): int
    {
        return max(2, (int) (auth()->user()?->project?->max_magasins ?? 0));
    }

    /** no room for one more store (archived stores do not count) */
    public static function full(): bool
    {
        return max(1, self::choices()->count()) >= self::limit();
    }

    /** the store printed on a document's PDF (2026-12-20): only with several stores; a document made before them is the default store's */
    public static function pdfLabel($doc): ?string
    {
        if (! self::enabled()) {
            return null;
        }

        return self::name($doc->magasin_id ?? null) ?: null;
    }

    /** the first extra store also creates the default one, which keeps all the existing stock */
    public static function creer(array $data): Magasin
    {
        abort_if(self::full(), 403);
        $societe = \App\Models\Societe::current();
        if (self::all()->isEmpty()) {
            Magasin::create(['name' => 'Magasin principal', 'address' => $societe->address ?? null, 'phone' => $societe->phone ?? null, 'is_default' => true, 'actif' => true]);
        }

        return Magasin::create(['name' => $data['name'], 'address' => $data['address'] ?? null, 'phone' => $data['phone'] ?? null, 'is_default' => false, 'actif' => true]);
    }

    // ------------------------------------------------------------------ the stock

    /** [product_id => [magasin_id => quantity]] of the stores that are not the default one */
    public static function stockMap(): array
    {
        return self::bag()[self::key('map')] ??= (function () {
            $u = auth()->user();
            if (! $u?->project_id || ! self::enabled()) {
                return [];
            }
            $map = [];
            foreach (DB::table('product_stocks')->where('project_id', $u->project_id)->where('is_demo', (bool) $u->is_demo)->get(['product_id', 'magasin_id', 'quantity']) as $r) {
                $map[$r->product_id][$r->magasin_id] = (float) $r->quantity;
            }

            return $map;
        })();
    }

    /** what a store holds of a product (the active store by default) */
    public static function stockOf(Product $p, ?int $magasinId = null): float
    {
        $total = (float) $p->stock_qty;
        if (! self::enabled()) {
            return $total;
        }
        $mid = $magasinId ?: self::activeId();
        $others = self::stockMap()[$p->id] ?? [];
        if (! $mid || $mid === self::defaultId()) {
            return round($total - array_sum($others), 3);
        }

        return round((float) ($others[$mid] ?? 0), 3);
    }

    private static function bumpRow(int $productId, int $magasinId, float $delta): void
    {
        $m = self::all()->firstWhere('id', $magasinId);
        if (! $m) {
            return;
        }
        $row = DB::table('product_stocks')->where('product_id', $productId)->where('magasin_id', $magasinId)->lockForUpdate()->first();
        if ($row) {
            DB::table('product_stocks')->where('id', $row->id)->update(['quantity' => round((float) $row->quantity + $delta, 3), 'updated_at' => now()]);
        } else {
            DB::table('product_stocks')->insert(['project_id' => $m->project_id, 'is_demo' => $m->is_demo, 'product_id' => $productId, 'magasin_id' => $magasinId,
                'quantity' => round($delta, 3), 'created_at' => now(), 'updated_at' => now()]);
        }
        unset(self::bag()[self::key('map')]);
    }

    /** the goods come in (+) or go out (-) of a store: the total moves, and the store's own row when it is not the default one */
    public static function bump(int $productId, float $delta, ?int $magasinId = null): void
    {
        if ($delta == 0.0) {
            return;
        }
        $q = Product::whereKey($productId);
        $delta > 0 ? $q->increment('stock_qty', $delta) : $q->decrement('stock_qty', -$delta);
        $d = self::defaultId();
        if ($magasinId && $d && $magasinId !== $d) {
            self::bumpRow($productId, $magasinId, $delta);
        }
    }

    /** takes a movement back, in the store it was made in */
    public static function reverse(StockMovement $m): void
    {
        self::bump($m->product_id, $m->type === 'exit' ? (float) $m->quantity : -(float) $m->quantity, $m->magasin_id);
    }

    /** moves goods between two stores; the total does not change */
    public static function shift(int $productId, float $qty, ?int $from, ?int $to): void
    {
        $d = self::defaultId();
        if ($from && $from !== $d) {
            self::bumpRow($productId, $from, -$qty);
        }
        if ($to && $to !== $d) {
            self::bumpRow($productId, $to, $qty);
        }
    }

    /** a product made with a starting stock while another store than the default one is active: that store owns it */
    public static function placeStarting(Product $p): void
    {
        $mid = self::activeId();
        if ($mid && $mid !== self::defaultId() && (float) $p->stock_qty != 0.0) {
            self::bumpRow($p->id, $mid, (float) $p->stock_qty);
        }
    }

    /** the stock figure typed on the product form is the one of the active store: moves the total by the difference */
    public static function setStockOfActive(Product $p, float $new): void
    {
        $delta = $new - self::stockOf($p);
        if ($delta != 0.0) {
            self::bump($p->id, $delta, self::activeId());
        }
    }
}
