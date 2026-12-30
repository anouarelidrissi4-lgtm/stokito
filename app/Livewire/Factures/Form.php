<?php
namespace App\Livewire\Factures;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\BonLivraison;
use App\Models\Client;
use App\Models\Facture;
use App\Models\Product;
use Livewire\Attributes\Validate;
use Livewire\Component;

class Form extends Component
{
    use \App\Livewire\Concerns\OptionSansClient;

    use \App\Livewire\Concerns\AsksStock;
    use RequiresPermission;
    use \App\Livewire\Concerns\CopilotPrefill;
    use \App\Livewire\Concerns\HasLineVat;
    use \App\Livewire\Concerns\HasLineDimensions;
    use \App\Livewire\Concerns\HasLineTools;

    public ?Facture $facture = null;

    #[Validate('required|exists:clients,id')]
    public $client_id = '';

    public ?int $bon_livraison_id = null;

    #[\Livewire\Attributes\Locked]
    public ?int $devis_id = null;

    /** Invoice made for a till ticket (2026-11-25). */
    public ?int $caisse_ticket_id = null;

    #[\Livewire\Attributes\Locked]
    public string $devis_numero = '';

    #[Validate('required|date')]
    public $date;

    public $due_date = '';

    public $tva_rate = 20;

    public $status = 'brouillon';

    public $notes = '';

    public $objet = '';

    /** CHANTIER */
    public $chantier_id = '';

    public $adresse_livraison = '';

    public $nature_operation = '';

    #[Validate('required|in:percent,fixed')]
    public $remise_type = 'fixed';

    #[Validate('nullable|numeric|min:0')]
    public $remise_value = 0;

    public array $items = [];

    public bool $tarif_gros = false;

    // --- Recherche d'une facture existante par numero ---
    public string $numeroSearch = '';

    public array $numeroSearchResults = [];

    public bool $numeroSearchPerformed = false;

    // --- Quick-create: Product ---
    public bool $showProductModal = false;

    public ?int $productModalItemIndex = null;

    public $new_product_reference = '';

    public $new_product_barcode = '';

    public ?int $new_product_category_id = null;

    public $new_product_name = '';

    public ?int $new_product_brand_id = null;

    public ?int $new_product_fournisseur_id = null;

    public $new_product_unit = 'Unité';

    public $new_product_stock_alert_threshold = null;

    public $new_product_purchase_price = 0;

    public $new_product_sale_price = 0;

    public $new_product_wholesale_price = null;

    public $new_product_stock_qty = 0;

    public function mount($factureId = null, $blId = null)
    {
        $this->requirePermission('factures_consulter');

        $this->date = now()->format('Y-m-d');
        $this->due_date = now()->addDays(30)->format('Y-m-d');
        $this->nature_operation = \App\Models\Societe::current()->nature_operation_default ?? '';

        $prixFinal = false;

        if ($factureId) {
            $this->facture = Facture::with('items')->findOrFail($factureId);
            if ($this->facture->isAcompte()) {
                session()->flash('error', 'Une facture d’acompte ne se modifie pas : faites un avoir.');
                $this->redirect(route('factures.index'), navigate: true);

                return;
            }
            if ($suite = $this->facture->remplacement) {
                session()->flash('error', 'Cette facture a été annulée puis refaite ('.$suite->numero.') : elle ne se modifie plus.');
                $this->redirect(route('factures.index'), navigate: true);

                return;
            }
            $this->client_id = $this->facture->client_id;
            $this->bon_livraison_id = $this->facture->bon_livraison_id;
            $this->devis_id = $this->facture->devis_id;
            $this->caisse_ticket_id = $this->facture->caisse_ticket_id;
            $this->devis_numero = (string) ($this->facture->devis?->numero ?? '');
            $this->date = $this->facture->date->format('Y-m-d');
            $this->due_date = optional($this->facture->due_date)->format('Y-m-d') ?? '';
            $this->tva_rate = $this->facture->tva_rate;
            $this->avecTva = ! $this->facture->sans_tva;
            $this->sans_stock = (bool) $this->facture->sans_stock;
            $this->tarif_gros = (bool) $this->facture->tarif_gros;
            $this->status = $this->facture->status;
            $this->notes = $this->facture->notes ?? '';
            $this->objet = $this->facture->objet ?? '';
            $this->chantier_id = $this->facture->chantier_id ?? '';
            $this->adresse_livraison = $this->facture->adresse_livraison ?? '';
            $this->nature_operation = $this->facture->nature_operation ?? '';
            $this->remise_type = $this->facture->remise_type ?? 'percent';
            $this->remise_value = $this->facture->remise_value ?? 0;
            $this->items = $this->facture->items->whereNull('acompte_facture_id')->values()->map(fn ($i) => [
                'product_id' => $i->product_id,
                ...$this->dimensionsOf($i),
                'quantity' => (float) $i->quantity,
                'unit_price' => (float) $i->unit_price,
                'remise_type' => $i->remise_type ?? 'percent',
                'remise_value' => (float) ($i->remise_value ?? 0),
                'tva_rate' => $i->tva_rate !== null ? (float) $i->tva_rate : (float) $this->tva_rate,
            ])->toArray();
        } elseif ($blId) {
            $bl = BonLivraison::with('items')->findOrFail($blId);
            if ($ancienne = $bl->facture) {
                if (! $ancienne->peutEtreRefacturee()) {
                    $this->redirect(route('factures.edit', $ancienne->id), navigate: true);

                    return;
                }
                $this->objet = 'Remplace la facture '.$ancienne->numero.' du '.$ancienne->date->format('d/m/Y');
            }
            $this->client_id = $bl->client_id;
            $this->bon_livraison_id = $bl->id;
            $this->avecTva = ! $bl->sans_tva;
            $prixFinal = (bool) $bl->sans_tva;
            $this->tarif_gros = (bool) $bl->tarif_gros;
            // keep the delivery note's VAT and discount, so the invoice matches what was agreed
            $this->tva_rate = $bl->tva_rate !== null ? (float) $bl->tva_rate : $this->defaultVatRate();
            $this->remise_type = $bl->remise_type ?? 'percent';
            $this->remise_value = (float) ($bl->remise_value ?? 0);
            $this->items = $bl->items->map(fn ($i) => [
                'product_id' => $i->product_id,
                ...$this->dimensionsOf($i),
                'quantity' => (float) $i->quantity,
                'unit_price' => (float) ($i->unit_price ?? 0),
                'remise_type' => $i->remise_type ?? 'percent',      // the BL's line discount is kept on the invoice line
                'remise_value' => (float) ($i->remise_value ?? 0),
                'tva_rate' => $i->tva_rate !== null ? (float) $i->tva_rate : (float) $this->tva_rate,
            ])->toArray();
            // goods brought back are not invoiced (2026-12-04)
            if ($retours = \App\Support\Retours::dejaRetourne($bl)) {
                $avant = $bl->montantApresLignes();
                $this->items = $bl->items->values()->map(function ($i, $n) use ($retours) {
                    $garde = round((float) $i->quantity - ($retours[$i->id] ?? 0), 2);
                    $line = $this->items[$n];
                    if ($garde < (float) $i->quantity && ($line['remise_type'] ?? '') === 'fixed') {
                        $line['remise_value'] = round($line['remise_value'] * $garde / (float) $i->quantity, 2);
                    }
                    if ($garde < (float) $i->quantity) {
                        unset($line['nombre'], $line['longueur'], $line['largeur']);
                    }
                    $line['quantity'] = $garde;

                    return $line;
                })->filter(fn ($l) => $l['quantity'] > 0.004)->values()->all();
                if ($this->remise_type === 'fixed' && $this->remise_value > 0 && $avant > 0) {
                    $apres = collect($this->items)->sum(fn ($l) => $this->ligneTotal($l));
                    $this->remise_value = round($this->remise_value * $apres / $avant, 2);
                }
            }
        } elseif ($ticketId = (int) request()->query('ticket')) {
            // invoice asked by a till customer: same lines and prices; the ticket already paid and took the stock
            $t = \App\Models\CaisseTicket::with('lignes')->findOrFail($ticketId);
            abort_if($t->isAnnulation() || \App\Models\CaisseTicket::where('annule_ticket_id', $t->id)->exists(), 403, 'Ce ticket est annulé.');
            if ($existing = Facture::where('caisse_ticket_id', $t->id)->first()) {
                $this->redirect(route('factures.edit', $existing->id), navigate: true);

                return;
            }
            $this->caisse_ticket_id = $t->id;
            $this->client_id = $t->client_id ?: '';
            $this->date = $t->created_at->format('Y-m-d');
            $this->due_date = $t->created_at->format('Y-m-d');
            $this->tva_rate = $this->defaultVatRate();
            $this->notes = 'Facture du ticket de caisse '.$t->numero.' du '.$t->created_at->format('d/m/Y').', réglé à la caisse.';
            $this->items = $t->lignes->map(fn ($l) => [
                'product_id' => $l->product_id,
                'quantity' => (float) $l->quantity,
                'unit_price' => (float) $l->quantity != 0.0 ? round((float) $l->total_ht / (float) $l->quantity, 2) : 0,
                'tva_rate' => (float) $l->tva_rate,
            ] + \App\Support\Units::parseDetail((string) $l->designation))->values()->all();
        } elseif ($devisId = (int) request()->query('devis')) {
            // invoice straight from an accepted quote (no delivery note): same lines, VAT and discount
            $devis = \App\Models\Devis::findOrFail($devisId);
            $this->devis_id = $devis->id;
            $this->avecTva = ! $devis->sans_tva;
            $prixFinal = (bool) $devis->sans_tva;
            $this->tarif_gros = (bool) $devis->tarif_gros;
            $this->devis_numero = $devis->numero;
            $this->objet = (string) ($devis->objet ?? '');
            $this->chantier_id = $devis->chantier_id ?? '';   // CHANTIER-FROM-DEVIS
            $this->client_id = $devis->client_id;
            $this->tva_rate = (float) $devis->tva_rate;
            $this->remise_type = $devis->remise_type ?? 'percent';
            $this->remise_value = (float) ($devis->remise_value ?? 0);
            $this->items = $devis->linesForConversion();      // a line discount of the quote is carried in the net unit price
        } else {
            $this->tva_rate = $this->defaultVatRate();
            $this->avecTva = true;   // an invoice always carries its VAT (owner, 2026-12-15); quotes and delivery notes open without
            $this->addItem();
        }
        // « + document » from the customer's file (2026-12-04)
        if (! $factureId && ! $blId && ($cid = (int) request()->query('client')) && \App\Models\Client::find($cid)) {
            $this->client_id = $cid;
        }
        $this->applyCopilotPrefill();
        $this->restoreLineRates();
        // Morocco: a new invoice is at 20 % only, on every line (owner, 2026-12-15)
        if (! $factureId && $this->seulVingt()) {
            $this->tva_rate = 20;
            foreach ($this->items as $k => $l) {
                $this->items[$k]['tva_rate'] = 20.0;
            }
        }
        if ($prixFinal) {
            $this->prixFinalAvecTva();
        }
        // « Remise » is an amount in the company currency unless the document already carries a percentage (2026-12-05)
        if ((float) $this->remise_value == 0) {
            $this->remise_type = 'fixed';
        }
    }

    /**
     * A delivery note or quote without VAT carries the final price the customer paid: the invoice made from it keeps that total
     * and shows the VAT inside it (10 000 sans TVA -> HT 8 333,33 + TVA 1 666,67 = 10 000 TTC), instead of adding 20 % on top (2026-12-15).
     */
    /** Morocco: invoices carry 20 % VAT only, the other rates leave the list (owner, 2026-12-15). */
    protected function seulVingt(): bool
    {
        return \App\Support\Plans::currency() === 'MAD';
    }

    public function vatRateOptions(): array
    {
        if ($this->seulVingt()) {
            return [20];
        }
        $c = \App\Support\Countries::for(\App\Models\Societe::current());

        return $c['rates'] ?? [$c['vat'], 0];
    }

    protected function productRate(Product $product): float
    {
        return $this->seulVingt() ? 20.0 : ($product->tva_rate !== null ? (float) $product->tva_rate : (float) $this->tva_rate);
    }

    protected function prixFinalAvecTva(): void
    {
        // the rate is the invoice's own (20 % in Morocco even when the company default is 0: STE BELLA METAL, 2026-12-15)
        if ($this->avecTva || (float) $this->tva_rate <= 0) {
            return;
        }
        foreach ($this->items as $i => $line) {
            $f = 1 + (float) ($line['tva_rate'] ?? 0) / 100;
            if ($f > 1) {
                $this->items[$i]['unit_price'] = round((float) $line['unit_price'] / $f, 2);
                if (($line['remise_type'] ?? '') === 'fixed') {
                    $this->items[$i]['remise_value'] = round((float) ($line['remise_value'] ?? 0) / $f, 2);
                }
            }
        }
        if ($this->remise_type === 'fixed' && (float) $this->remise_value > 0) {
            $this->remise_value = round((float) $this->remise_value / (1 + (float) $this->tva_rate / 100), 2);
        }
        $this->avecTva = true;
    }

    /** Deposits taken off this invoice: shown read-only, never edited by hand. */
    public function lignesAcompte(): array
    {
        if ($this->facture) {
            return $this->facture->items()->whereNotNull('acompte_facture_id')->get()->map(fn ($i) => [
                'designation' => $i->designation, 'acompte_facture_id' => $i->acompte_facture_id,
                'quantity' => (float) $i->quantity, 'unit_price' => (float) $i->unit_price, 'tva_rate' => (float) $i->tva_rate,
            ])->all();
        }
        if ($this->caisse_ticket_id) {
            return [];
        }
        $devisId = $this->devis_id ?: ($this->bon_livraison_id ? BonLivraison::find($this->bon_livraison_id)?->devis_id : null);

        return \App\Support\Acompte::deductions($devisId, $this->client_id, $this->factureRemplacee());
    }

    /** The cancelled invoice that a new invoice of this delivery note takes the place of. */
    private function factureRemplacee(): ?Facture
    {
        return ! $this->facture && $this->bon_livraison_id
            ? Facture::where('bon_livraison_id', $this->bon_livraison_id)->orderByDesc('id')->first()
            : null;
    }

    /** [net HT, VAT rate] of the deducted deposits, for the totals (never discounted). */
    public function lignesFixes(): array
    {
        return array_map(fn ($l) => [round($l['quantity'] * $l['unit_price'], 2), $l['tva_rate']], $this->lignesAcompte());
    }

    public function addItem()
    {
        $this->items[] = ['product_id' => '', 'quantity' => 0, 'unit_price' => 0, 'remise_type' => 'percent', 'remise_value' => 0, 'tva_rate' => (float) $this->tva_rate];
    }

    public function removeItem($index)
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    /**
     * Returns the unit price to use for this product, respecting the
     * "Tarif: En Gros" toggle (falls back to the retail price when no
     * wholesale price is set on the product).
     */
    protected function priceForProduct(Product $product): float
    {
        // Catalogue prices (vente / gros) are TTC; document lines are HT and the
        // TVA is added on the total, so convert here (2026-11-22, owner decision).
        $ttc = ($this->tarif_gros && $product->wholesale_price !== null)
            ? (float) $product->wholesale_price
            : (float) $product->sale_price;

        return round($ttc / (1 + $this->productRate($product) / 100), 2);
    }

    public function updatedItems($value, $key)
    {
        [$index, $field] = explode('.', $key);
        $this->updatedDimension($index, $field);
        if ($field === 'product_id' && $value) {
            $product = Product::find($value);
            if ($product) {
                $this->items[$index]['unit_price'] = $this->priceForProduct($product);
                $this->items[$index]['tva_rate'] = $this->productRate($product);
                $this->fillDimensions($index);
            }
        }
    }

    /**
     * When the "Tarif: En Gros" toggle changes, re-price every line that
     * already has a product selected (not just future selections).
     */
    public function updatedTarifGros(): void
    {
        $productIds = collect($this->items)->pluck('product_id')->filter()->unique()->values();

        if ($productIds->isEmpty()) {
            return;
        }

        $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

        foreach ($this->items as $index => $item) {
            if (empty($item['product_id']) || ! $products->has($item['product_id'])) {
                continue;
            }

            $this->items[$index]['unit_price'] = $this->priceForProduct($products[$item['product_id']]);

            $this->items[$index]['tva_rate'] = $this->productRate($products[$item['product_id']]);
        }
    }

    // --- Recherche d'une facture existante par numero ---
    public function searchByNumero()
    {
        $this->numeroSearchPerformed = true;

        if (trim($this->numeroSearch) === '') {
            $this->numeroSearchResults = [];

            return;
        }

        $this->numeroSearchResults = Facture::query()
            ->with('client')
            ->where('numero', 'like', '%'.$this->numeroSearch.'%')
            ->latest('date')
            ->limit(10)
            ->get()
            ->map(fn ($f) => [
                'id' => $f->id,
                'numero' => $f->numero,
                'client' => $f->client->name ?? '-',
                'date' => $f->date->format('d/m/Y'),
                'total_ttc' => $f->total_ttc,
            ])
            ->toArray();
    }

    public function clearNumeroSearch()
    {
        $this->numeroSearch = '';
        $this->numeroSearchResults = [];
        $this->numeroSearchPerformed = false;
    }

    // --- Quick-create product ---
    public function openProductModal($itemIndex = null)
    {
        $this->productModalItemIndex = $itemIndex;
        $this->reset([
            'new_product_reference', 'new_product_barcode', 'new_product_category_id',
            'new_product_name', 'new_product_brand_id', 'new_product_fournisseur_id',
            'new_product_unit', 'new_product_stock_alert_threshold', 'new_product_purchase_price',
            'new_product_sale_price', 'new_product_wholesale_price', 'new_product_stock_qty',
        ]);
        $this->new_product_unit = \App\Support\Units::DEFAULT;
        $this->resetValidation();
        $this->showProductModal = true;
    }

    /**
     * Called by the barcode-scanner component inside the "Nouveau produit" modal.
     */
    public function onNewProductBarcodeScanned(string $code): void
    {
        $this->new_product_barcode = $code;
    }

    public function saveProduct()
    {
        $this->new_product_name = trim((string) $this->new_product_name);
        // no reference typed: the next free one, so a trader without codes is not stopped (2026-12-06)
        $this->new_product_reference = trim((string) $this->new_product_reference) ?: \App\Models\Product::nextReference();
        $this->validate([
            'new_product_reference' => ['required', 'string', 'max:255', \App\Support\Tenant::unique('products', 'reference')],
            'new_product_barcode' => ['nullable', 'string', 'max:255', \App\Support\Tenant::unique('products', 'barcode')],
            'new_product_name' => ['required', 'string', 'max:255', \App\Models\Product::uniqueNameRule()],
            'new_product_unit' => 'required|string|max:50',
            'new_product_purchase_price' => 'required|numeric|min:0',
            'new_product_sale_price' => 'required|numeric|min:0',
            'new_product_wholesale_price' => 'nullable|numeric|min:0',
            'new_product_stock_qty' => 'required|integer|min:0',
            'new_product_stock_alert_threshold' => 'nullable|integer|min:0',
        ], ['new_product_reference.unique' => 'Cette référence existe déjà.', 'new_product_name.unique' => 'Un produit porte déjà ce nom.', 'new_product_barcode.unique' => 'Ce code-barres est déjà utilisé par un autre produit.'], ['new_product_name' => 'désignation', 'new_product_reference' => 'référence', 'new_product_unit' => 'unité', 'new_product_purchase_price' => 'prix d’achat', 'new_product_sale_price' => 'prix de vente', 'new_product_wholesale_price' => 'prix de gros', 'new_product_stock_qty' => 'stock initial', 'new_product_stock_alert_threshold' => 'seuil d’alerte']);

        $product = Product::create([
            'reference' => $this->new_product_reference,
            'barcode' => $this->new_product_barcode ?: null,
            'name' => $this->new_product_name,
            'category_id' => $this->new_product_category_id,
            'brand_id' => $this->new_product_brand_id,
            'fournisseur_id' => $this->new_product_fournisseur_id,
            'unit' => $this->new_product_unit,
            'purchase_price' => $this->new_product_purchase_price,
            'sale_price' => $this->new_product_sale_price,
            'wholesale_price' => $this->new_product_wholesale_price ?: null,
            'stock_qty' => $this->new_product_stock_qty,
            'stock_alert_threshold' => $this->new_product_stock_alert_threshold ?: null,
        ]);

        if (! is_null($this->productModalItemIndex) && isset($this->items[$this->productModalItemIndex])) {
            $this->items[$this->productModalItemIndex]['product_id'] = $product->id;
            $this->items[$this->productModalItemIndex]['unit_price'] = $this->priceForProduct($product);
            $this->items[$this->productModalItemIndex]['tva_rate'] = $this->productRate($product);
            $this->fillDimensions($this->productModalItemIndex);
        } else {
            $this->items[] = [
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_price' => $this->priceForProduct($product),
                'tva_rate' => $this->productRate($product),
            ];
            $this->fillDimensions(array_key_last($this->items));
        }

        $this->showProductModal = false;
        session()->flash('success', 'Produit "'.$product->name.'" cree et ajoute.');
    }

    public function getBrutHtProperty()
    {
        return collect($this->items)->sum(fn ($i) => (float) ($i['quantity'] ?? 0) * (float) ($i['unit_price'] ?? 0));
    }

    /** Document discount, on the lines after their own discounts (2026-11-27). */
    public function getMontantRemiseProperty()
    {
        $brut = $this->brutHt - $this->montantRemiseLignes;

        if ($this->remise_type === 'percent') {
            return round($brut * ((float) ($this->remise_value ?: 0)) / 100, 2);
        }

        return min((float) ($this->remise_value ?: 0), $brut);
    }

    public function getTotalHtProperty()
    {
        return $this->brutHt - $this->montantRemiseLignes - $this->montantRemise + array_sum(array_column($this->lignesFixes(), 0));
    }

    public function getTotalTtcProperty()
    {
        return $this->vat['ttc'];
    }

    public function getMargeTotaleProperty()
    {
        $productIds = collect($this->items)->pluck('product_id')->filter()->unique()->values();

        if ($productIds->isEmpty()) {
            return 0;
        }

        $purchasePrices = Product::whereIn('id', $productIds)->pluck('purchase_price', 'id');

        return collect($this->items)->sum(function ($i) use ($purchasePrices) {
            if (empty($i['product_id'])) {
                return 0;
            }

            $purchase = (float) ($purchasePrices[$i['product_id']] ?? 0);

            return ((float) ($i['unit_price'] ?? 0) - $purchase) * (float) ($i['quantity'] ?? 0) - $this->ligneRemiseMontant($i);
        });
    }

    /**
     * When "Verification du stock" is active on Ma Societe, block the save
     * if any line asks for more than the product's current stock_qty.
     */
    protected function checkStockAvailability(): bool
    {
        if (! \App\Models\Societe::current()->stock_verification || $this->caisse_ticket_id || $this->sans_stock) {
            return true; // a till invoice does not take stock
        }

        $productIds = collect($this->items)->pluck('product_id')->filter()->unique()->values();
        $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

        $ok = true;
        foreach ($this->items as $index => $item) {
            if (empty($item['product_id']) || ! $products->has($item['product_id'])) {
                continue;
            }

            $product = $products[$item['product_id']];
            $quantity = (float) ($item['quantity'] ?? 0);

            if ($quantity > (float) $product->stock_actif) {
                $this->addError("items.{$index}.quantity", "Stock insuffisant pour \"{$product->name}\" (disponible : {$product->stock_actif}).");
                $ok = false;
            }
        }

        return $ok;
    }

    public function save()
    {
        if (! $this->facture && ! \App\Support\Plans::canCreateFacture()) {
            $this->addError('plan', \App\Support\Plans::factureLimitMessage());

            return;
        }
        $this->validate([
            'client_id' => $this->sans_client ? 'nullable' : 'required|exists:clients,id',
            'date' => 'required|date',
            'remise_type' => 'required|in:percent,fixed',
            'remise_value' => 'nullable|numeric|min:0',
        ], ['client_id.required' => 'Choisissez un client, ou cochez « Sans client ».']);

        if (empty($this->items)) {
            $this->addError('items', 'Ajoutez au moins une ligne.');

            return;
        }

        $this->validate([
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.remise_type' => 'nullable|in:percent,fixed',
            'items.*.remise_value' => 'nullable|numeric|min:0',
            'items.*.tva_rate' => 'nullable|numeric|min:0|max:100',
        ], [], ['items.*.remise_value' => 'réduction']);
        if (! $this->lineDiscountsValid()) {
            return;
        }

        $ancienne = $this->factureRemplacee();
        if ($ancienne && ! $ancienne->peutEtreRefacturee()) {
            $this->addError('items', 'Ce bon de livraison est déjà facturé ('.$ancienne->numero.').');

            return;
        }
        if ($this->facture && $this->facture->remplacement()->exists()) {
            $this->addError('items', 'Cette facture a été annulée puis refaite : elle ne se modifie plus.');

            return;
        }

        if ($this->sans_stock && $this->facture && \App\Support\AvoirStock::existePourFacture($this->facture->id)) {
            $this->addError('items', 'Un avoir a remis de la marchandise de cette facture en stock : elle doit continuer à diminuer le stock.');

            return;
        }

        if ($this->questionStock(! $this->bon_livraison_id && ! $this->caisse_ticket_id, ! $this->facture)) {
            return;
        }

        if (! $this->checkStockAvailability()) {
            return;
        }

        $acomptes = $this->lignesAcompte();   // read before the existing lines are deleted
        if ($acomptes && $this->vat['ttc'] < -0.005) {
            $this->addError('items', 'Les acomptes déjà facturés dépassent le montant de cette facture. Faites un avoir sur l’acompte.');

            return;
        }

        if ($this->facture && $this->facture->status !== 'brouillon' && $this->status === 'brouillon') {
            $this->addError('status', 'Une facture émise ne revient pas en brouillon. Pour la corriger ou l’annuler, faites un avoir.');

            return;
        }

        if ($this->sans_client) {
            $this->client_id = \App\Models\Client::comptoirId();
        }

        $data = [
            'tarif_gros' => $this->tarif_gros,
            'client_id' => $this->client_id,
            'bon_livraison_id' => $this->bon_livraison_id,
            'devis_id' => $this->devis_id,
            'caisse_ticket_id' => $this->caisse_ticket_id,
            'date' => $this->date,
            'due_date' => $this->due_date ?: null,
            'tva_rate' => $this->avecTva ? $this->tva_rate : 0,
            'sans_tva' => ! $this->avecTva,
            'sans_stock' => $this->sans_stock,
            'status' => $this->status,
            'notes' => $this->notes,
            'objet' => mb_substr(trim((string) $this->objet), 0, 255) ?: null,
            'chantier_id' => \App\Models\Chantier::ownId($this->chantier_id),
            'adresse_livraison' => trim((string) $this->adresse_livraison) ?: null,
            'nature_operation' => in_array($this->nature_operation, ['biens', 'services', 'mixte'], true) ? $this->nature_operation : null,
            'remise_type' => $this->remise_type,
            'remise_value' => $this->remise_value ?: 0,
        ];

        if ($this->facture) {
            $this->facture->update($data);
            $this->facture->items()->delete();
        } else {
            $data['numero'] = \App\Support\Tenant::nextNumero(Facture::class, 'FAC-');
            $this->facture = Facture::create($data + ['remplace_facture_id' => $ancienne?->id]);
        }

        foreach ($this->items as $item) {
            $total = $this->ligneTotal($item);      // after the line's own discount
            $this->facture->items()->create([
                'product_id' => $item['product_id'],
                ...$this->dimensionsForSave($item),
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'remise_type' => ($item['remise_type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent',
                'remise_value' => (float) ($item['remise_value'] ?? 0) ?: 0,
                'tva_rate' => $this->lineRate($item),
                'total' => $total,
            ]);
        }

        foreach ($acomptes as $l) {
            $this->facture->items()->create($l + ['remise_type' => 'percent', 'remise_value' => 0, 'total' => round($l['quantity'] * $l['unit_price'], 2)]);
        }

        $this->facture->recalculateTotals();
        if ($this->facture->bon_livraison_id) {
            \App\Models\ReglementClient::where('bon_livraison_id', $this->facture->bon_livraison_id)->whereNull('facture_id')
                ->update(['facture_id' => $this->facture->id]);
        }
        if ($ancienne) {
            // the customer already paid for these goods: the payments follow them to the new invoice
            \App\Models\ReglementClient::where('facture_id', $ancienne->id)->update(['facture_id' => $this->facture->id]);
            $ancienne->refreshStatus();
        }
        $this->facture->refreshStatus();
        // invoicing a delivery note that is still « Brouillon » means the goods left: mark it delivered so the stock moves (2026-12-17)
        if ($this->bon_livraison_id && ($bl = BonLivraison::find($this->bon_livraison_id)) && $bl->status === 'draft') {
            $bl->update(['status' => 'delivered']);
            \App\Support\StockSync::bonLivraison($bl->fresh());
        }
        \App\Support\StockSync::facture($this->facture->fresh());

        session()->flash('success', 'Facture enregistrée.');

        return $this->redirect(route('factures.index'), navigate: true);
    }

    public function render()
    {
        return view('livewire.factures.form', [
            'clients' => Client::orderBy('name')->get(),
            'products' => Product::with(['brand', 'category'])->orderBy('name')->get(),
            'categories' => \App\Models\Category::orderBy('name')->get(),
            'brands' => \App\Models\Brand::orderBy('name')->get(),
            'fournisseurs' => \App\Models\Fournisseur::orderBy('name')->get(),
        ])->layout('layouts.app');
    }
}
