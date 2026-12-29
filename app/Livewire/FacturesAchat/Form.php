<?php

namespace App\Livewire\FacturesAchat;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\CommandeFournisseur;
use App\Models\FactureAchat;
use App\Models\Fournisseur;
use App\Models\Product;
use App\Models\ReglementFournisseur;
use App\Support\FacturesAchat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Ajouter / modifier une facture d'achat (2026-11-28). From received purchase orders (?bc=1,2 or the picker) or typed directly.
 * Lines, quick product creation and the payments panel work like the purchase order form.
 */
class Form extends Component
{
    use RequiresPermission, WithFileUploads;
    use \App\Livewire\Concerns\HasLineDimensions;

    public ?FactureAchat $facture = null;

    public $fournisseur_id = '';

    public $numero_fournisseur = '';

    public $date;

    public $due_date = null;

    use \App\Livewire\Concerns\SaisitAchatTtc;

    public $tva_rate = 20;

    public $remise_type = 'fixed';

    public $remise_value = 0;

    public $notes = '';

    /** CHANTIER */
    public $chantier_id = '';

    public array $items = [];

    /** purchase orders billed by this invoice */
    public array $commandeIds = [];

    public $document = null;

    public ?string $documentPath = null;

    public bool $removeDocument = false;

    /* ---- payments (same panel as the delivery note and the purchase order) ---- */
    public string $payGroup = '';

    public $payMode = 'especes';

    public $payMontant = null;

    public $payDate = null;

    public $payCompte = null;

    public $payBanque = '';

    public $payNumero = '';

    public $payEcheance = null;

    public $payTireur = '';

    public $payNotes = '';

    public $payEditKey = null;

    public array $pendingPayments = [];

    /* ---- quick-create product ---- */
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

    public function mount($factureId = null)
    {
        $this->requirePermission('gestion_commandes_fournisseurs');
        $this->date = now()->format('Y-m-d');

        if ($factureId) {
            $f = FactureAchat::with(['items', 'commandes'])->findOrFail($factureId);
            $this->facture = $f;
            $this->fournisseur_id = $f->fournisseur_id;
            $this->numero_fournisseur = (string) $f->numero_fournisseur;
            $this->date = $f->date->format('Y-m-d');
            $this->due_date = $f->due_date?->format('Y-m-d');
            $this->tva_rate = (float) $f->tva_rate;
            $this->remise_type = $f->remise_type ?: 'percent';
            $this->remise_value = (float) $f->remise_value;
            if ($this->remise_value == 0) {
                $this->remise_type = 'fixed';
            }
            $this->notes = (string) $f->notes;
            $this->chantier_id = $f->chantier_id ?? '';
            $this->items = $f->items->map(fn ($i) => [...$this->dimensionsOf($i), 'product_id' => $i->product_id, 'quantity' => (float) $i->quantity, 'unit_price' => (float) $i->unit_price])->toArray();
            $this->commandeIds = $f->commandes->pluck('id')->all();
            $this->documentPath = $f->document_path;
            if (request()->boolean('payer') && $this->canPay()) {
                $this->openPayment('cash');
            }

            return;
        }

        $this->tva_rate = \App\Models\Societe::current()->tva_rate_default ?? 20;
        $ids = array_values(array_filter(array_map('intval', explode(',', (string) request()->query('bc', '')))));
        if ($ids) {
            $this->useCommandes($ids);
        }
        if (! $this->items) {
            $this->addItem();
        }
    }

    /** supplier, lines, VAT and discount taken from received purchase orders not invoiced yet (one supplier) */
    public function useCommandes(array $ids): void
    {
        $cmds = FacturesAchat::facturables()->with('items')->whereIn('id', $ids)->orderBy('date')->orderBy('id')->get();
        if ($cmds->isEmpty()) {
            $this->commandeIds = [];

            return;
        }
        $fid = (int) $cmds->first()->fournisseur_id;
        $cmds = $cmds->where('fournisseur_id', $fid)->values();
        $this->fournisseur_id = $fid;
        $this->commandeIds = $cmds->pluck('id')->all();
        $this->items = FacturesAchat::lignes($cmds);
        [$this->tva_rate, $this->remise_type, $this->remise_value] = FacturesAchat::tvaRemise($cmds);
        if (trim((string) $this->numero_fournisseur) === '') {
            $this->numero_fournisseur = (string) ($cmds->pluck('reference_fournisseur')->filter()->first() ?? '');
        }
    }

    /** the « Bons de commande reçus » picker of a new invoice */
    public function toggleCommande(int $id): void
    {
        if ($this->facture) {
            return;
        }
        $ids = in_array($id, $this->commandeIds, true) ? array_values(array_diff($this->commandeIds, [$id])) : array_merge($this->commandeIds, [$id]);
        if ($ids) {
            $this->useCommandes($ids);
        } else {
            $this->commandeIds = [];
            $this->items = [];
            $this->addItem();
        }
    }

    public function updatedFournisseurId(): void
    {
        // the orders belong to one supplier: changing it on a new invoice drops them
        if (! $this->facture && $this->commandeIds) {
            $this->commandeIds = [];
            $this->items = [];
            $this->addItem();
        }
    }

    public function addItem()
    {
        $this->items[] = ['product_id' => '', 'quantity' => 0, 'unit_price' => 0];
    }

    public function removeItem($index)
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function updatedItems($value, $key)
    {
        if (substr_count((string) $key, '.') !== 1) {
            return;
        }
        [$index, $field] = explode('.', $key);
        $this->updatedDimension($index, $field);
        if ($field === 'product_id' && $value && ($p = Product::find($value))) {
            $this->items[$index]['unit_price'] = (float) $p->purchase_price;
            $this->fillDimensions($index);
        }
    }

    public function onBarcodeScanned(string $code): void
    {
        $product = Product::where('barcode', $code)->first();
        if (! $product) {
            $this->addError('items', "Aucun produit trouvé pour le code-barres {$code}.");

            return;
        }
        foreach ($this->items as $index => $item) {
            if ((int) ($item['product_id'] ?? 0) === $product->id) {
                $this->oneMorePiece($index);

                return;
            }
        }
        foreach ($this->items as $index => $item) {
            if (empty($item['product_id'])) {
                $this->items[$index]['product_id'] = $product->id;
                $this->items[$index]['unit_price'] = (float) $product->purchase_price;
                $this->fillDimensions($index);

                return;
            }
        }
        $this->items[] = ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => (float) $product->purchase_price];
        $this->fillDimensions(array_key_last($this->items));
    }

    /* ---------------- quick product ---------------- */
    public function openProductModal($itemIndex = null)
    {
        $this->productModalItemIndex = $itemIndex;
        $this->reset([
            'new_product_reference', 'new_product_barcode', 'new_product_category_id', 'new_product_name', 'new_product_brand_id',
            'new_product_fournisseur_id', 'new_product_unit', 'new_product_stock_alert_threshold', 'new_product_purchase_price',
            'new_product_sale_price', 'new_product_wholesale_price', 'new_product_stock_qty',
        ]);
        $this->new_product_unit = \App\Support\Units::DEFAULT;
        $this->new_product_fournisseur_id = $this->fournisseur_id ? (int) $this->fournisseur_id : null;
        $this->resetValidation();
        $this->showProductModal = true;
    }

    public function onNewProductBarcodeScanned(string $code): void
    {
        $this->new_product_barcode = $code;
    }

    public function saveProduct()
    {
        $this->new_product_name = trim((string) $this->new_product_name);
        $this->validate([
            'new_product_reference' => ['required', 'string', 'max:255', \App\Support\Tenant::unique('products', 'reference')],
            'new_product_barcode' => ['nullable', 'string', 'max:255', \App\Support\Tenant::unique('products', 'barcode')],
            'new_product_name' => ['required', 'string', 'max:255', Product::uniqueNameRule()],
            'new_product_unit' => 'required|string|max:50',
            'new_product_purchase_price' => 'required|numeric|min:0',
            'new_product_sale_price' => 'required|numeric|min:0',
            'new_product_wholesale_price' => 'nullable|numeric|min:0',
            'new_product_stock_qty' => 'required|integer|min:0',
            'new_product_stock_alert_threshold' => 'nullable|integer|min:0',
        ], ['new_product_reference.unique' => 'Cette référence existe déjà.', 'new_product_name.unique' => 'Un produit porte déjà ce nom.', 'new_product_barcode.unique' => 'Ce code-barres est déjà utilisé par un autre produit.']);

        $product = Product::create([
            'reference' => $this->new_product_reference, 'barcode' => $this->new_product_barcode ?: null, 'name' => $this->new_product_name,
            'category_id' => $this->new_product_category_id, 'brand_id' => $this->new_product_brand_id, 'fournisseur_id' => $this->new_product_fournisseur_id,
            'unit' => $this->new_product_unit, 'purchase_price' => $this->new_product_purchase_price, 'sale_price' => $this->new_product_sale_price,
            'wholesale_price' => $this->new_product_wholesale_price ?: null, 'stock_qty' => $this->new_product_stock_qty,
            'stock_alert_threshold' => $this->new_product_stock_alert_threshold ?: null,
        ]);
        $line = ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => (float) $product->purchase_price];
        if (! is_null($this->productModalItemIndex) && isset($this->items[$this->productModalItemIndex])) {
            $this->items[$this->productModalItemIndex]['product_id'] = $product->id;
            $this->items[$this->productModalItemIndex]['unit_price'] = (float) $product->purchase_price;
            $this->fillDimensions($this->productModalItemIndex);
        } else {
            $this->items[] = $line;
            $this->fillDimensions(array_key_last($this->items));
        }
        $this->showProductModal = false;
        session()->flash('success', 'Produit "'.$product->name.'" créé et ajouté.');
    }

    /* ---------------- totals ---------------- */
    public function getBrutHtProperty()
    {
        return collect($this->items)->sum(fn ($i) => (float) ($i['quantity'] ?? 0) * (float) ($i['unit_price'] ?? 0));
    }

    public function getMontantRemiseProperty()
    {
        $brut = $this->brutHt;

        return $this->remise_type === 'percent' ? round($brut * ((float) ($this->remise_value ?: 0)) / 100, 2) : min((float) ($this->remise_value ?: 0), $brut);
    }

    public function getTotalHtProperty()
    {
        return $this->brutHt - $this->montantRemise;
    }

    public function getTotalTtcProperty()
    {
        return $this->totalHt * (1 + ((float) $this->tva_rate) / 100);
    }

    /* ---------------- payments ---------------- */
    private function canPay(): bool
    {
        return (bool) auth()->user()?->hasPermission('gestion_reglements_fournisseurs');
    }

    public function openPayment(string $group): void
    {
        abort_unless($this->canPay(), 403);
        $this->resetValidation();
        $mode = in_array($group, ['especes', 'virement', 'versement', 'transfert', 'cheque', 'effet'], true) ? $group : null;
        if ($mode) {
            $group = in_array($mode, \App\Support\SalesLists::MODES_PAPIER, true) ? 'papier' : 'cash';
        }
        $this->payEditKey = null;
        $this->payGroup = in_array($group, ['cash', 'papier'], true) ? $group : '';
        $this->payMode = $mode ?? ($group === 'papier' ? 'cheque' : 'especes');
        $this->payDate = now()->format('Y-m-d');
        $this->payEcheance = $group === 'papier' ? now()->format('Y-m-d') : null;
        $this->payBanque = '';
        $this->payNumero = '';
        $this->payTireur = '';
        $this->payNotes = '';
        $this->payCompte = null;
        $this->payMontant = max(0, round($this->resteAPayer(), 2)) ?: null;
    }

    public function closePayment(): void
    {
        $this->payGroup = '';
        $this->payEditKey = null;
    }

    public function editPayment($key): void
    {
        abort_unless($this->canPay(), 403);
        $this->resetValidation();
        if ($this->facture) {
            $r = ReglementFournisseur::where('facture_achat_id', $this->facture->id)->findOrFail((int) $key);
            $p = ['montant' => (float) $r->montant, 'date' => $r->date?->format('Y-m-d'), 'mode' => $r->mode, 'tresorerie_compte_id' => $r->tresorerie_compte_id,
                'banque' => $r->banque, 'numero_cheque' => $r->numero_cheque, 'date_echeance' => $r->date_echeance?->format('Y-m-d'), 'tireur' => $r->tireur, 'notes' => $r->notes];
        } elseif (! ($p = $this->pendingPayments[(int) $key] ?? null)) {
            return;
        }
        $this->payMode = $p['mode'];
        $this->payGroup = in_array($p['mode'], \App\Support\SalesLists::MODES_PAPIER, true) ? 'papier' : 'cash';
        $this->payMontant = (float) $p['montant'];
        $this->payDate = $p['date'];
        $this->payCompte = $p['tresorerie_compte_id'] ?? null;
        $this->payBanque = (string) ($p['banque'] ?? '');
        $this->payNumero = (string) ($p['numero_cheque'] ?? '');
        $this->payEcheance = $p['date_echeance'] ?? null;
        $this->payTireur = (string) ($p['tireur'] ?? '');
        $this->payNotes = (string) ($p['notes'] ?? '');
        $this->payEditKey = (int) $key;
    }

    /** a cheque or an effet also goes to the « Chèques / effets fournisseurs » follow-up */
    private function syncCheque(ReglementFournisseur $r): void
    {
        $existing = \App\Models\ChequeEffetFournisseur::where('reglement_fournisseur_id', $r->id)->first();
        if (! in_array($r->mode, \App\Support\SalesLists::MODES_PAPIER, true)) {
            if ($existing && $existing->status === 'en_attente') {
                $existing->delete();
            }

            return;
        }
        $vals = [
            'fournisseur_id' => $r->fournisseur_id, 'reglement_fournisseur_id' => $r->id, 'type' => $r->mode === 'effet' ? 'effet' : 'cheque',
            'numero_cheque' => $r->numero_cheque ?: '—', 'banque' => $r->banque, 'montant' => $r->montant, 'date_emission' => $r->date,
            'date_echeance' => $r->date_echeance ?? $r->date,
            'notes' => trim(implode(' · ', array_filter([$r->mode === 'effet' ? 'Effet' : null, $r->tireur, $r->notes]))) ?: null,
        ];
        $existing ? $existing->update($vals) : \App\Models\ChequeEffetFournisseur::create($vals + ['status' => 'en_attente']);
    }

    public function resteAPayer(): float
    {
        $paid = $this->facture ? (float) $this->facture->reglements()->sum('montant') : array_sum(array_column($this->pendingPayments, 'montant'));

        return round((float) $this->totalTtc - $paid, 2);
    }

    public function addPayment(): void
    {
        abort_unless($this->canPay(), 403);
        $modes = $this->payGroup === 'papier' ? \App\Support\SalesLists::MODES_PAPIER : ['especes', 'virement', 'versement', 'transfert'];
        if ($this->payEditKey !== null) {
            $modes = array_keys(\App\Support\SalesLists::MODES);
        }
        $this->validate([
            'payMode' => 'required|in:'.implode(',', $modes), 'payMontant' => 'required|numeric|min:0.01', 'payDate' => 'required|date',
            'payEcheance' => 'nullable|date', 'payBanque' => 'nullable|string|max:100', 'payNumero' => 'nullable|string|max:60',
            'payTireur' => 'nullable|string|max:120', 'payNotes' => 'nullable|string|max:500',
        ], [], ['payMontant' => 'montant', 'payDate' => 'date', 'payTireur' => 'nom sur le chèque', 'payNotes' => 'observation']);
        if ($this->payCompte && ! \App\Models\TresorerieCompte::find($this->payCompte)) {
            $this->addError('payCompte', 'Compte introuvable.');

            return;
        }
        $data = [
            'montant' => round((float) $this->payMontant, 2), 'date' => $this->payDate, 'mode' => $this->payMode,
            'tresorerie_compte_id' => $this->payCompte ?: null,
            'banque' => in_array($this->payMode, ['cheque', 'effet', 'virement', 'versement'], true) ? (trim($this->payBanque) ?: null) : null,
            'numero_cheque' => trim($this->payNumero) ?: null,
            'date_echeance' => $this->payGroup === 'papier' ? ($this->payEcheance ?: null) : null,
            'tireur' => $this->payGroup === 'papier' ? (trim((string) $this->payTireur) ?: null) : null,
            'notes' => trim((string) $this->payNotes) ?: null,
        ];
        if ($this->payEditKey !== null) {
            if ($this->facture) {
                DB::transaction(function () use ($data) {
                    $r = ReglementFournisseur::where('facture_achat_id', $this->facture->id)->findOrFail((int) $this->payEditKey);
                    $r->removeEffects();
                    $r->update($data);
                    $r->refresh()->applyEffects();
                    $this->syncCheque($r);
                });
                $this->facture->refresh()->refreshStatus();
            } elseif (isset($this->pendingPayments[(int) $this->payEditKey])) {
                $this->pendingPayments[(int) $this->payEditKey] = $data;
            }
        } elseif ($this->facture) {
            $this->createPayment($data);
            $this->facture->refresh()->refreshStatus();
        } else {
            $this->pendingPayments[] = $data;
        }
        $this->payGroup = '';
        $this->payEditKey = null;
    }

    public function removePayment($key): void
    {
        abort_unless($this->canPay(), 403);
        $this->payGroup = '';
        $this->payEditKey = null;
        if ($this->facture) {
            $r = ReglementFournisseur::where('facture_achat_id', $this->facture->id)->findOrFail((int) $key);
            \App\Support\Tenant::tryDelete($r);
            $this->facture->refresh()->refreshStatus();
        } else {
            unset($this->pendingPayments[(int) $key]);
            $this->pendingPayments = array_values($this->pendingPayments);
        }
    }

    private function createPayment(array $data): void
    {
        DB::transaction(function () use ($data) {
            $r = ReglementFournisseur::create($data + ['fournisseur_id' => $this->facture->fournisseur_id, 'facture_achat_id' => $this->facture->id]);
            $r->applyEffects();
            $this->syncCheque($r);
        });
    }

    /* ---------------- save ---------------- */
    public function save()
    {
        $this->validate([
            'fournisseur_id' => 'required|exists:fournisseurs,id',
            'numero_fournisseur' => 'nullable|string|max:100',
            'date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:date',
            'remise_type' => 'required|in:percent,fixed',
            'remise_value' => 'nullable|numeric|min:0',
            'tva_rate' => 'required|numeric|min:0|max:100',
            'notes' => 'nullable|string|max:2000',
            'document' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
        ], ['document.mimes' => 'Envoyez une photo (JPG, PNG) ou un PDF.', 'document.max' => 'Fichier trop lourd (10 Mo maximum).', 'due_date.after_or_equal' => 'L’échéance ne peut pas être avant la date de la facture.'],
            ['fournisseur_id' => 'fournisseur', 'due_date' => 'échéance']);
        if (! Fournisseur::find($this->fournisseur_id)) {
            $this->addError('fournisseur_id', 'Fournisseur introuvable.');

            return;
        }
        $this->items = array_values(array_filter($this->items, fn ($i) => ! empty($i['product_id'])));
        if (empty($this->items)) {
            $this->addItem();
            $this->addError('items', 'Ajoutez au moins une ligne.');

            return;
        }
        $this->validate([
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        $creating = ! $this->facture;
        DB::transaction(function () use ($creating) {
            $data = [
                'fournisseur_id' => $this->fournisseur_id, 'numero_fournisseur' => trim((string) $this->numero_fournisseur) ?: null,
                'date' => $this->date, 'due_date' => $this->due_date ?: null, 'tva_rate' => $this->tva_rate,
                'remise_type' => $this->remise_type, 'remise_value' => $this->remise_value ?: 0, 'notes' => trim((string) $this->notes) ?: null,
                'chantier_id' => \App\Models\Chantier::ownId($this->chantier_id),
            ];
            if ($creating) {
                $data['numero'] = \App\Support\Tenant::nextNumero(FactureAchat::class, 'FA-');
                $this->facture = FactureAchat::create($data);
            } else {
                FacturesAchat::sortirStock($this->facture);
                $this->facture->update($data);
                $this->facture->items()->delete();
            }
            foreach ($this->items as $i) {
                $this->facture->items()->create([...$this->dimensionsForSave($i), 'product_id' => $i['product_id'], 'quantity' => $i['quantity'], 'unit_price' => $i['unit_price'],
                    'total' => round((float) $i['quantity'] * (float) $i['unit_price'], 2)]);
            }
            $this->facture->recalculateTotals();
            if ($creating && $this->commandeIds) {
                FacturesAchat::lierCommandes($this->facture, $this->commandeIds);
            }
            // a direct invoice (no purchase order) brings its goods into stock
            if (! $this->facture->commandes()->exists()) {
                FacturesAchat::entrerStock($this->facture->fresh());
            }
            if ($this->canPay()) {
                foreach ($this->pendingPayments as $p) {
                    $this->createPayment($p);
                }
            }
            // payments follow the invoice's supplier if it was changed
            ReglementFournisseur::where('facture_achat_id', $this->facture->id)->where('fournisseur_id', '!=', $this->facture->fournisseur_id)
                ->update(['fournisseur_id' => $this->facture->fournisseur_id]);
        });
        $this->pendingPayments = [];

        // the supplier's invoice (photo or PDF), kept private
        if ($this->removeDocument && $this->facture->document_path) {
            Storage::disk('local')->delete($this->facture->document_path);
            $this->facture->update(['document_path' => null]);
        }
        if ($this->document) {
            if ($this->facture->document_path) {
                Storage::disk('local')->delete($this->facture->document_path);
            }
            $path = $this->document->store('factures-achat/'.(auth()->user()->project_id ?? 0), 'local');
            $this->facture->update(['document_path' => $path]);
        }
        $this->facture->refresh()->refreshStatus();

        session()->flash('success', $creating
            ? 'Facture d’achat '.$this->facture->numero.' enregistrée'.($this->facture->stock_entre ? ' : stock mis à jour.' : '.')
            : 'Facture d’achat enregistrée.');

        return $this->redirect(route('factures-achat.index'), navigate: true);
    }

    public function render()
    {
        $fid = (int) ($this->fournisseur_id ?: 0);

        return view('livewire.factures-achat.form', [
            'fournisseurs' => Fournisseur::orderBy('name')->get(),
            'products' => Product::with('brand')->orderBy('name')->get(),
            'categories' => \App\Models\Category::orderBy('name')->get(),
            'brands' => \App\Models\Brand::orderBy('name')->get(),
            // new invoice: the supplier's received orders not invoiced yet (+ the ones already picked)
            'commandesDispo' => ! $this->facture && $fid ? FacturesAchat::facturables()->where('fournisseur_id', $fid)->orderBy('date')->get() : collect(),
            'commandesLiees' => $this->facture ? $this->facture->commandes()->orderBy('date')->get() : collect(),
            'canPay' => $this->canPay(),
            'payments' => $this->facture ? $this->facture->reglements()->with('tresorerieCompte')->orderBy('date')->orderBy('id')->get() : null,
            'banks' => \App\Support\Banks::for(),
            'comptes' => \App\Models\TresorerieCompte::where('is_active', true)->orderBy('name')->get(),
        ])->layout('layouts.app');
    }
}
