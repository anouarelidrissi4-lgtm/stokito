<?php
namespace App\Models;

use App\Models\Concerns\ScopedToDemoMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Societe extends Model
{
    use ScopedToDemoMode;

    protected $table = 'societe';

    /** The insurance line as printed on quotes / invoices: the label is added only when the text doesn't already start with « Assurance ». */
    public function mentionAssurance(): ?string
    {
        $a = trim((string) $this->assurance_pro);
        if ($a === '') {
            return null;
        }

        return mb_stripos($a, 'assurance') === 0 ? $a : 'Assurance professionnelle : '.$a;
    }

    /** a new company prints its letterhead: the seller's identity must be on the documents (2026-12-03) */
    protected $attributes = ['facture_type' => 'avec_entete'];

    protected $fillable = [
        'name', 'activite', 'rib', 'country', 'country_code', 'city', 'address', 'phone', 'phone2', 'fax', 'email', 'ice',
        'identifiant_fiscal', 'registre_commerce', 'patente', 'cnss', 'conditions_paiement', 'assurance_pro', 'logo_path', 'cachet_path', 'pdf_color', 'pdf_layout',
        'currency', 'tva_rate_default', 'qty_decimals', 'price_decimals',
        'tva_franchise', 'penalites_taux', 'indemnite_40', 'escompte_neant', 'tva_debits', 'nature_operation_default', 'devis_validite_jours', 'relances_auto',
        'stock_threshold_default', 'facture_type', 'stock_verification', 'demander_stock',
        'show_ref_facture', 'show_ref_bl', 'show_credit_bl', 'ticket_bluetooth', 'bons_chargement_enabled', 'caisse_enabled', 'caisse_verrou', 'menu_config', 'produit_form_simple', 'produit_form_hidden', 'produit_activite_libre', 'depots', 'depense_categories',
    ];

    protected $casts = [
        'stock_verification' => 'boolean',
        'demander_stock' => 'boolean',
        'tva_franchise' => 'boolean',
        'indemnite_40' => 'boolean',
        'escompte_neant' => 'boolean',
        'tva_debits' => 'boolean',
        'relances_auto' => 'boolean',
        'show_ref_facture' => 'boolean',
        'show_ref_bl' => 'boolean',
        'show_credit_bl' => 'boolean',
        'bons_chargement_enabled' => 'boolean',
        'produit_form_simple' => 'boolean',
        'produit_form_hidden' => 'array',
        'depots' => 'array',
        'depense_categories' => 'array',
        'menu_config' => 'array',
    ];

    /** Names of the company's depots (Ma Société › Dépôts, 2026-12-22); empty = feature off */
    public function depotsList(): array
    {
        return array_values(array_filter(array_map(fn ($d) => trim((string) $d), (array) $this->depots), fn ($d) => $d !== ''));
    }

    /** Keys of the product-form fields this company hides (2026-12-21); « Désignation » is never hidden. */
    public function hiddenProductFields(): array
    {
        $h = $this->produit_form_hidden;
        if ($h === null) {
            return $this->produit_form_simple ? \App\Support\ProductFormFields::hiddenFor(\App\Support\ProductFormFields::SIMPLE_SHOWN) : \App\Support\ProductFormFields::OPT_IN;
        }

        return array_values(array_intersect(array_keys(\App\Support\ProductFormFields::FIELDS), (array) $h));
    }

    /** @var array<string, self> memo of current(), per user/project/demo flag */
    protected static array $currentCache = [];

    /** Forget the memoised companies (tests, long-running workers). */
    public static function flushCurrent(): void
    {
        static::$currentCache = [];
    }

    public static function current(): self
    {
        $user = auth()->user();
        if (! $user || ! $user->project_id) {
            // Guest / superadmin without a project: in-memory defaults, never saved
            // (this used to insert a new empty 'Ma Societe' row on every call).
            return new static(['name' => 'Ma Societe', 'country' => 'Maroc', 'currency' => 'MAD', 'tva_rate_default' => 20, 'qty_decimals' => 2, 'price_decimals' => 2]);
        }

        // memoised per user for the request: Fmt::money() calls this for every amount on a page
        $cache = &static::$currentCache;
        $key = $user->id.'-'.$user->project_id.'-'.(int) $user->is_demo;
        if (isset($cache[$key]) && $cache[$key]->exists) {
            return $cache[$key];
        }

        return $cache[$key] = static::firstOrCreate([], [
            'name' => 'Ma Societe',
            'country' => 'Maroc',
            'currency' => 'MAD',
            'tva_rate_default' => 20,
            'qty_decimals' => 2,
            'price_decimals' => 2,
            'facture_type' => 'avec_entete',
            'show_ref_facture' => true,
            'show_ref_bl' => true,
            'bons_chargement_enabled' => true,
        ]);
    }

    /**
     * Base64 data URI for the logo, safe to embed directly in a dompdf view
     * (dompdf's remote/disk image loading can be unreliable, so PDF templates
     * should always use this instead of Storage::url()).
     */
    /** Ready-made colours offered for the PDF documents (label => hex). */
    public const PDF_COLORS = [
        'Jaune' => '#ffcc00', 'Orange' => '#ea580c', 'Rouge' => '#dc2626', 'Bordeaux' => '#9f1239',
        'Violet' => '#7c3aed', 'Bleu' => '#2563eb', 'Bleu marine' => '#1e3a8a', 'Turquoise' => '#0d9488',
        'Vert' => '#16a34a', 'Anthracite' => '#374151',
    ];

    /**
     * Colours of the PDF documents: accent (table header, total), text on the accent, light tint (total rows).
     * Text is black on light accents and white on dark ones, so any chosen colour stays readable.
     */
    public function pdfColors(): array
    {
        $hex = preg_match('/^#[0-9a-f]{6}$/i', (string) $this->pdf_color) ? strtolower($this->pdf_color) : '#ffcc00';
        [$r, $g, $b] = array_map('hexdec', str_split(substr($hex, 1), 2));
        $lin = fn ($c) => ($c /= 255) <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        $lum = 0.2126 * $lin($r) + 0.7152 * $lin($g) + 0.0722 * $lin($b);
        $tint = sprintf('#%02x%02x%02x', ...array_map(fn ($c) => (int) round(255 - (255 - $c) * 0.22), [$r, $g, $b]));

        return ['accent' => $hex, 'on' => $lum > 0.4 ? '#111111' : '#ffffff', 'tint' => $tint];
    }

    /** « Modèle à encadrés » (Ma Société): only for the delivery note and the purchase order (2026-12-24) */
    public function usesCadres(?string $title): bool
    {
        return $this->pdf_layout === 'cadres' && in_array($title, ['Bon de Livraison', 'Bon de commande', 'Bon de livraison fournisseur', 'Facture'], true);
    }

    /** the company stamp printed in the « Magasinier » box of the « à encadrés » documents (2026-12-25) */
    public function cachetDataUri(): ?string
    {
        if (! $this->cachet_path || ! Storage::disk('public')->exists($this->cachet_path)) {
            return null;
        }

        return 'data:'.(Storage::disk('public')->mimeType($this->cachet_path) ?: 'image/png').';base64,'.base64_encode(file_get_contents(Storage::disk('public')->path($this->cachet_path)));
    }

    public function logoDataUri(): ?string
    {
        if (! $this->logo_path || ! Storage::disk('public')->exists($this->logo_path)) {
            return null;
        }

        $path = Storage::disk('public')->path($this->logo_path);
        $mime = Storage::disk('public')->mimeType($this->logo_path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode(file_get_contents($path));
    }

    /**
     * Faint copy of the logo for the PDF watermark (2026-12-16): transparent PNG at about 9 % strength, cached 30 days.
     * Logos without transparency lose their white background. null when there is no logo or it cannot be read (SVG).
     */
    public function watermarkDataUri(float $strength = 0.09): ?string
    {
        if (! $this->logo_path || ! Storage::disk('public')->exists($this->logo_path) || ! function_exists('imagecreatefromstring')) {
            return null;
        }
        $disk = Storage::disk('public');
        $key = 'wm1:'.md5($this->logo_path.'|'.$disk->lastModified($this->logo_path).'|'.$strength);
        $uri = \Illuminate\Support\Facades\Cache::remember($key, 60 * 60 * 24 * 30, function () use ($disk, $strength) {
            $src = @imagecreatefromstring($disk->get($this->logo_path));
            if (! $src) {
                return '';
            }
            if (! imageistruecolor($src)) {   // palette image (GIF, 8-bit PNG) -> truecolor with alpha
                $tc = imagecreatetruecolor(imagesx($src), imagesy($src));
                imagealphablending($tc, false);
                imagesavealpha($tc, true);
                imagefill($tc, 0, 0, imagecolorallocatealpha($tc, 0, 0, 0, 127));
                imagealphablending($tc, true);
                imagecopy($tc, $src, 0, 0, 0, 0, imagesx($src), imagesy($src));
                imagedestroy($src);
                $src = $tc;
            }
            $w = imagesx($src);
            $h = imagesy($src);
            if ($w > 700) {
                $nh = max(1, (int) round($h * 700 / $w));
                $r = imagecreatetruecolor(700, $nh);
                imagealphablending($r, false);
                imagesavealpha($r, true);
                imagefill($r, 0, 0, imagecolorallocatealpha($r, 0, 0, 0, 127));
                imagecopyresampled($r, $src, 0, 0, 0, 0, 700, $nh, $w, $h);
                imagedestroy($src);
                $src = $r;
                $w = 700;
                $h = $nh;
            }
            $transparent = (((imagecolorat($src, 0, 0) >> 24) & 127) > 20);   // corner pixel already transparent
            $out = imagecreatetruecolor($w, $h);
            imagealphablending($out, false);
            imagesavealpha($out, true);
            imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
            for ($y = 0; $y < $h; $y++) {
                for ($x = 0; $x < $w; $x++) {
                    $c = imagecolorat($src, $x, $y);
                    $a = ($c >> 24) & 127;
                    $rr = ($c >> 16) & 255;
                    $gg = ($c >> 8) & 255;
                    $bb = $c & 255;
                    $op = $transparent ? 1 - $a / 127 : (1 - min($rr, $gg, $bb) / 255) * (1 - $a / 127);
                    $al = 127 - (int) round(min(1, $op) * $strength * 127);
                    if ($al < 127) {
                        imagesetpixel($out, $x, $y, ($al << 24) | ($rr << 16) | ($gg << 8) | $bb);
                    }
                }
            }
            ob_start();
            imagepng($out, null, 6);
            $png = ob_get_clean();
            imagedestroy($src);
            imagedestroy($out);

            return 'data:image/png;base64,'.base64_encode($png);
        });

        return $uri ?: null;
    }

    /**
     * Sidebar sections/items, with this company's Menu lateral customizations
     * (if any) merged over the App\Support\MenuItems catalog defaults.
     */
    public function resolvedMenu(): array
    {
        return \App\Support\MenuItems::resolve($this->menu_config);
    }
}
