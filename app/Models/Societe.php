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
        'identifiant_fiscal', 'registre_commerce', 'patente', 'cnss', 'conditions_paiement', 'assurance_pro', 'logo_path', 'pdf_color',
        'currency', 'tva_rate_default', 'qty_decimals', 'price_decimals',
        'tva_franchise', 'penalites_taux', 'indemnite_40', 'escompte_neant', 'tva_debits', 'nature_operation_default', 'devis_validite_jours', 'relances_auto',
        'stock_threshold_default', 'facture_type', 'stock_verification',
        'show_ref_facture', 'show_ref_bl', 'bons_chargement_enabled', 'caisse_enabled', 'menu_config',
    ];

    protected $casts = [
        'stock_verification' => 'boolean',
        'tva_franchise' => 'boolean',
        'indemnite_40' => 'boolean',
        'escompte_neant' => 'boolean',
        'tva_debits' => 'boolean',
        'relances_auto' => 'boolean',
        'show_ref_facture' => 'boolean',
        'show_ref_bl' => 'boolean',
        'bons_chargement_enabled' => 'boolean',
        'menu_config' => 'array',
    ];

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
     * Sidebar sections/items, with this company's Menu lateral customizations
     * (if any) merged over the App\Support\MenuItems catalog defaults.
     */
    public function resolvedMenu(): array
    {
        return \App\Support\MenuItems::resolve($this->menu_config);
    }
}
