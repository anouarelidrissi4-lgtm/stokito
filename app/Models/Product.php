<?php
namespace App\Models;

use App\Models\Concerns\ScopedToDemoMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    /** The next free reference « P-00001 », for a product typed without one (2026-12-06). */
    public static function nextReference(): string
    {
        $max = static::withTrashed()->where('reference', 'like', 'P-%')->pluck('reference')
            ->map(fn ($r) => (int) preg_replace('/\D/', '', substr((string) $r, 2)))->max() ?? 0;

        return 'P-'.str_pad((string) ($max + 1), 5, '0', STR_PAD_LEFT);
    }

    use ScopedToDemoMode;
    use Concerns\Corbeille;

    protected $fillable = [
        'category_id', 'brand_id', 'serie', 'couleur', 'fournisseur_id', 'reference', 'barcode', 'name', 'image_path', 'unit',
        'purchase_price', 'sale_price', 'wholesale_price', 'tva_rate', 'stock_qty', 'stock_alert_threshold',
        'type', 'conditionnement', 'poids', 'prix_achat_kg', 'longueur', 'largeur', 'depot',
    ];

    protected $casts = [
        'purchase_price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'wholesale_price' => 'decimal:2',
        'poids' => 'decimal:3',
        'prix_achat_kg' => 'decimal:3',
    ];

    /**
     * Search by several words in any order: « galaxy blanc » finds a white product of the Galaxy series.
     * Every word must be in the designation, reference, série, couleur or brand; a barcode matches whole.
     */
    public function scopeMatching($query, string $term)
    {
        $term = trim($term);
        if ($term === '') {
            return $query;
        }
        $words = array_slice(preg_split('/\s+/u', $term), 0, 8);

        return $query->where(fn ($w) => $w->where('barcode', $term)->orWhere(function ($all) use ($words) {
            foreach ($words as $word) {
                $like = "%{$word}%";
                $all->where(fn ($o) => $o->where('name', 'like', $like)->orWhere('reference', 'like', $like)
                    ->orWhere('serie', 'like', $like)->orWhere('couleur', 'like', $like)
                    ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', $like)));
            }
        }));
    }

    /** what the product pickers of the documents search in */
    public function searchText(): string
    {
        return mb_strtolower(implode(' ', array_filter([$this->name, $this->reference, $this->brand?->name, $this->serie, $this->couleur])));
    }

    /** « Galaxy · Blanc », '' for a product without série nor couleur */
    public function variante(): string
    {
        return implode(' · ', array_filter([$this->serie, $this->couleur]));
    }

    /** one product per name in a company, case and spaces ignored (2026-11-25) */
    public static function nameTaken(string $name, ?int $ignoreId = null): bool
    {
        return static::query()->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($name))])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists();
    }

    public static function uniqueNameRule(?int $ignoreId = null): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($ignoreId) {
            if (is_string($value) && trim($value) !== '' && static::nameTaken($value, $ignoreId)) {
                $fail('Un produit porte déjà ce nom.');
            }
        };
    }

    /** the stock of the store the user works in; the whole stock when the company has one store (2026-12-20) */
    public function getStockActifAttribute(): float
    {
        return \App\Support\Magasins::stockOf($this);
    }

    protected static function booted(): void
    {
        static::created(fn (Product $p) => \App\Support\Magasins::placeStarting($p));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function fournisseur(): BelongsTo
    {
        return $this->belongsTo(Fournisseur::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? asset('storage/'.$this->image_path) : null;
    }

    /** Saves an uploaded photo as a light square-ish WebP (max 600 px) and returns its public-disk path. */
    public static function storeImage(string $tmpPath, ?int $projectId): ?string
    {
        $img = @imagecreatefromstring((string) file_get_contents($tmpPath));
        if (! $img) {
            return null;
        }
        // PNG 8 bits / GIF : WebP refuse les images à palette.
        imagepalettetotruecolor($img);
        if (function_exists('exif_read_data') && ($o = (int) (@exif_read_data($tmpPath)['Orientation'] ?? 1)) && ($a = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0)) {
            $img = imagerotate($img, $a, 0);
        }
        $w = imagesx($img);
        $h = imagesy($img);
        if (max($w, $h) > 600) {
            $r = 600 / max($w, $h);
            $img = imagescale($img, (int) round($w * $r), (int) round($h * $r), IMG_BICUBIC);
        }
        $path = 'products/'.($projectId ?: 0).'/'.\Illuminate\Support\Str::random(32).'.webp';
        ob_start();
        imagewebp($img, null, 80);
        \Illuminate\Support\Facades\Storage::disk('public')->put($path, ob_get_clean());

        return $path;
    }

    public function isLowStock(): bool
    {
        return $this->stock_alert_threshold !== null && $this->stock_qty <= $this->stock_alert_threshold;
    }
}
