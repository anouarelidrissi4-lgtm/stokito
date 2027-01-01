<?php

namespace App\Livewire\Products;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Fournisseur;
use App\Models\Product;
use App\Support\ProductColumns;
use App\Support\ProductSheet;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

class Index extends Component
{
    use \App\Livewire\Concerns\DeletesSelection;

    use WithFileUploads, RequiresPermission;

    /** one page: this many rows first, as many again each time the bottom is reached (2026-12-05) */
    public const STEP = 100;

    public int $shown = self::STEP;

    #[\Livewire\Attributes\Url(as: 'q', except: '')]
    public string $search = '';
    public string $categoryFilter = '';

    /** Marque → Série → Couleur, each list narrowed by the choice before it (2027-01-01) */
    public string $brandFilter = '';

    public string $serieFilter = '';

    public string $couleurFilter = '';

    /** depot filter: '' = all, '__none' = products without depot (2026-12-22) */
    public string $depotFilter = '';

    /** photo filter: '' = all, 'avec' / 'sans' (2026-12-25) */
    public string $photoFilter = '';
    public bool $showModal = false;
    public bool $showImportModal = false;
    public ?int $editingId = null;

    // product photo (2026-11-25)
    public $image = null;

    public ?string $imagePath = null;

    public bool $removeImage = false;

    /** product-form fields this company hides (Ma Société › Champs du formulaire produit, 2026-12-21) */
    public array $hiddenFields = [];

    /** columns of the list, in the user's order (2026-11-25) */
    public array $columns = [];

    public function updatedSearch(): void
    {
        $this->shown = self::STEP;
    }

    public function updatedCategoryFilter(): void
    {
        $this->shown = self::STEP;
    }

    public function updatedBrandFilter(): void
    {
        $this->reset(['serieFilter', 'couleurFilter']);
        $this->shown = self::STEP;
    }

    public function updatedSerieFilter(): void
    {
        $this->reset(['couleurFilter']);
        $this->shown = self::STEP;
    }

    public function updatedCouleurFilter(): void
    {
        $this->shown = self::STEP;
    }

    public function updatedDepotFilter(): void
    {
        $this->shown = self::STEP;
    }

    public function updatedPhotoFilter(): void
    {
        $this->shown = self::STEP;
    }

    public function loadMore(): void
    {
        $this->shown += self::STEP;
    }

    public function mount(): void
    {
        $this->requirePermission('produits_consulter');
        $this->columns = ProductColumns::for(auth()->user());
        $this->hiddenFields = \App\Models\Societe::current()->hiddenProductFields();
    }

    /** Shortcut in the form: switch between the simple form and all fields (ProductFormFields), for the whole company (who manages the company only). */
    public function basculerSimple(): void
    {
        abort_unless(auth()->user()?->hasPermission('gestion_societe'), 403);
        $s = \App\Models\Societe::current();
        abort_unless($s->exists, 403);
        $simple = \App\Support\ProductFormFields::hiddenFor(\App\Support\ProductFormFields::SIMPLE_SHOWN);
        // série / couleur stay hidden unless products already carry them
        $unused = array_values(array_filter(\App\Support\ProductFormFields::OPT_IN, fn ($f) => ! Product::whereNotNull($f)->exists()));
        $s->update(['produit_form_hidden' => array_diff($s->hiddenProductFields(), \App\Support\ProductFormFields::OPT_IN) === [] ? $simple : $unused]);
        \App\Models\Societe::flushCurrent();
        $this->hiddenFields = \App\Models\Societe::current()->hiddenProductFields();
    }

    /** "Colonnes" panel: show/hide + order, saved on the user (follows them on every device). */
    public function saveColumns(array $list): void
    {
        $this->columns = ProductColumns::save(auth()->user(), $list);
    }

    #[Validate('required|string|max:255')]
    public string $reference = '';

    public string $barcode = '';

    #[Validate('required|string|max:255')]
    public string $name = '';

    public ?int $category_id = null;
    public ?int $brand_id = null;
    public ?int $fournisseur_id = null;
    public string $depot = '';

    #[Validate('required|string|max:50')]
    public string $unit = 'Unité';

    #[Validate('required|numeric|min:0')]
    public $purchase_price = 0;

    #[Validate('required|numeric|min:0')]
    public $sale_price = 0;

    public $wholesale_price = null;

    public $tva_rate = null;

    #[Validate('required|integer|min:0')]
    public $stock_qty = 0;

    public $stock_alert_threshold = null;

    // 2026-11-25: type, packaging, weight (KG/ML) and purchase price per kg
    public string $type = '';

    public string $conditionnement = '';

    public string $serie = '';

    public string $couleur = '';

    public $poids = null;

    public $longueur = null;

    public $largeur = null;

    public $prix_achat_kg = null;

    public $importFile = null;

    // quick add from the product modal (2026-11-28)
    public string $newCategory = '';

    public string $newBrand = '';

    public ?array $importReport = null;

    public function create(): void
    {
        $this->requirePermission('produits_creer');
        $this->resetForm();
        $this->reset(['image', 'imagePath', 'removeImage', 'newCategory', 'newBrand']);
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->requirePermission('produits_edition');
        $p = Product::findOrFail($id);
        $this->editingId = $p->id;
        $this->reference = $p->reference;
        $this->barcode = $p->barcode ?? '';
        $this->name = $p->name;
        $this->category_id = $p->category_id;
        $this->brand_id = $p->brand_id;
        $this->fournisseur_id = $p->fournisseur_id;
        $this->depot = $p->depot ?? '';
        $this->unit = $p->unit;
        $this->purchase_price = auth()->user()->hasPermission('produits_prix_achat') ? $p->purchase_price : 0;
        $this->sale_price = $p->sale_price;
        $this->wholesale_price = $p->wholesale_price;
        $this->tva_rate = $p->tva_rate;
        $this->stock_qty = \App\Support\Magasins::enabled() ? $p->stock_actif : $p->stock_qty;
        $this->stock_alert_threshold = $p->stock_alert_threshold;
        $this->type = $p->type ?? '';
        $this->conditionnement = $p->conditionnement ?? '';
        $this->serie = $p->serie ?? '';
        $this->couleur = $p->couleur ?? '';
        $this->poids = $p->poids;
        $this->longueur = $p->longueur !== null ? (float) $p->longueur : null;
        $this->largeur = $p->largeur !== null ? (float) $p->largeur : null;
        $this->prix_achat_kg = auth()->user()->hasPermission('produits_prix_achat') ? $p->prix_achat_kg : null;
        $this->reset(['image', 'removeImage', 'newCategory', 'newBrand']);
        $this->imagePath = $p->image_path;
        $this->showModal = true;
    }

    /** « + Nouvelle » next to Catégorie: creates the category (or reuses the one with the same name) and selects it. */
    public function addCategory(): void
    {
        $this->category_id = $this->quickAdd(Category::class, 'newCategory', 'catégorie');
    }

    /** « + Nouvelle » next to Marque. */
    public function addBrand(): void
    {
        $this->brand_id = $this->quickAdd(Brand::class, 'newBrand', 'marque');
    }

    private function quickAdd(string $cls, string $prop, string $label): int
    {
        $u = auth()->user();
        abort_unless($u && ($u->hasPermission('produits_creer') || $u->hasPermission('produits_edition')), 403);
        $this->validate([$prop => 'required|string|max:255'], [], [$prop => $label]);
        $name = trim($this->{$prop});
        $m = $cls::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first() ?? $cls::create(['name' => $name]);
        $this->{$prop} = '';
        $this->dispatch('quick-added');

        return $m->id;
    }

    /**
     * Called by the barcode-scanner component inside the create/edit modal.
     */
    public function onBarcodeField(string $code): void
    {
        $this->barcode = $code;
    }

    /**
     * Called by the barcode-scanner component on the list toolbar: scan to search/find a product.
     */
    public function onBarcodeSearch(string $code): void
    {
        $this->search = $code;
        $this->shown = self::STEP;
    }

    public function save(): void
    {
        $this->requirePermission($this->editingId ? 'produits_edition' : 'produits_creer');
        $this->name = trim($this->name);
        $this->reference = trim($this->reference);
        if ($this->reference === '' && ! $this->editingId) {
            $this->reference = Product::nextReference();   // no code typed: the next free reference (2026-12-06)
        }
        // one product per name: checked on creation and when the name changes (old duplicates can still be edited)
        $oldName = $this->editingId ? (string) Product::find($this->editingId)?->name : null;
        $nameRule = $oldName !== null && mb_strtolower(trim($oldName)) === mb_strtolower($this->name)
            ? [] : [Product::uniqueNameRule($this->editingId)];

        $this->validate([
            'reference' => ['required', 'string', 'max:255', \App\Support\Tenant::unique('products', 'reference', $this->editingId)],
            'barcode' => ['nullable', 'string', 'max:255', \App\Support\Tenant::unique('products', 'barcode', $this->editingId)],
            'name' => array_merge(['required', 'string', 'max:255'], $nameRule),
            'unit' => 'required|string|max:50',
            'purchase_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'tva_rate' => 'nullable|numeric|min:0|max:100',
            'stock_qty' => 'required|integer|min:0',
            'stock_alert_threshold' => 'nullable|integer|min:0',
            'type' => 'nullable|string|max:100',
            'depot' => 'nullable|string|max:100',
            'conditionnement' => 'nullable|string|max:100',
            'serie' => 'nullable|string|max:100',
            'couleur' => 'nullable|string|max:60',
            'poids' => 'nullable|numeric|min:0',
            'longueur' => 'nullable|numeric|min:0|max:100000',
            'largeur' => 'nullable|numeric|min:0|max:100000',
            'prix_achat_kg' => 'nullable|numeric|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192',
        ], ['reference.unique' => 'Cette référence existe déjà.', 'name.unique' => 'Un produit porte déjà ce nom.', 'barcode.unique' => 'Ce code-barres est déjà utilisé par un autre produit.']);

        $old = $this->editingId ? Product::find($this->editingId)?->image_path : null;
        $newPath = $old;
        if ($this->image) {
            $newPath = Product::storeImage($this->image->getRealPath(), auth()->user()->project_id) ?? $old;
        } elseif ($this->removeImage) {
            $newPath = null;
        }
        // the demo pictures are shared files (database/demo-images): never deleted from the demo
        if ($old && $old !== $newPath && ! str_starts_with($old, 'products/demo/')) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($old);
        }

        $multi = \App\Support\Magasins::enabled() && $this->editingId;   // several stores: the figure typed is the one of the active store
        Product::updateOrCreate(['id' => $this->editingId], [
            'reference' => $this->reference,
            'barcode' => $this->barcode ?: null,
            'name' => $this->name,
            'category_id' => $this->category_id,
            'brand_id' => $this->brand_id,
            'fournisseur_id' => $this->fournisseur_id,
            // depot: only when the company lists depots, otherwise the value already saved stays
            'depot' => \App\Models\Societe::current()?->depotsList() !== []
                ? (trim($this->depot) ?: null)
                : ($this->editingId ? Product::find($this->editingId)?->depot : null),
            'unit' => $this->unit,
            'purchase_price' => auth()->user()->hasPermission('produits_prix_achat') ? $this->purchase_price : ($this->editingId ? Product::find($this->editingId)?->purchase_price ?? 0 : 0),
            'sale_price' => $this->sale_price,
            'wholesale_price' => $this->wholesale_price ?: null,
            'tva_rate' => $this->tva_rate === '' || $this->tva_rate === null ? null : $this->tva_rate,
            'stock_qty' => $multi ? Product::whereKey($this->editingId)->value('stock_qty') : $this->stock_qty,
            'stock_alert_threshold' => $this->stock_alert_threshold === '' || $this->stock_alert_threshold === null ? null : (int) $this->stock_alert_threshold,
            'image_path' => $newPath,
            'type' => trim($this->type) ?: null,
            'conditionnement' => trim($this->conditionnement) ?: null,
            'serie' => trim($this->serie) ?: null,
            'couleur' => trim($this->couleur) ?: null,
            'poids' => $this->poids === '' || $this->poids === null ? null : $this->poids,
            'longueur' => is_numeric($this->longueur) && $this->longueur > 0 ? $this->longueur : null,
            'largeur' => is_numeric($this->largeur) && $this->largeur > 0 ? $this->largeur : null,
            'prix_achat_kg' => auth()->user()->hasPermission('produits_prix_achat')
                ? ($this->prix_achat_kg === '' || $this->prix_achat_kg === null ? null : $this->prix_achat_kg)
                : ($this->editingId ? Product::find($this->editingId)?->prix_achat_kg : null),
        ]);
        if ($multi && ($saved = Product::find($this->editingId))) {
            \App\Support\Magasins::setStockOfActive($saved, (float) $this->stock_qty);
        }
        $this->reset(['image', 'imagePath', 'removeImage']);

        $this->showModal = false;
        $this->resetForm();
        session()->flash('success', 'Produit enregistré.');
    }

    /** weight x price per kg = purchase price (still editable afterwards) */
    public function updatedPoids(): void
    {
        $this->computePurchaseFromKg();
    }

    public function updatedPrixAchatKg(): void
    {
        $this->computePurchaseFromKg();
    }

    private function computePurchaseFromKg(): void
    {
        if (is_numeric($this->poids) && is_numeric($this->prix_achat_kg) && $this->poids > 0 && $this->prix_achat_kg > 0
            && auth()->user()->hasPermission('produits_prix_achat')) {
            $this->purchase_price = round((float) $this->poids * (float) $this->prix_achat_kg, 2);
        }
    }

    public function delete(int $id): void
    {
        $this->requirePermission('produits_supprimer');
        if (\App\Support\Tenant::tryDelete(Product::findOrFail($id))) {
            session()->flash('success', 'Produit supprimé.');
        }
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->tva_rate = null;
        $this->reference = '';
        $this->barcode = '';
        $this->name = '';
        $this->category_id = null;
        $this->brand_id = null;
        $this->fournisseur_id = null;
        $this->depot = '';
        $this->unit = \App\Support\Units::DEFAULT;
        $this->purchase_price = 0;
        $this->sale_price = 0;
        $this->wholesale_price = null;
        $this->stock_qty = 0;
        $this->stock_alert_threshold = null;
        $this->type = '';
        $this->conditionnement = '';
        $this->serie = '';
        $this->couleur = '';
        $this->poids = null;
        $this->longueur = null;
        $this->largeur = null;
        $this->prix_achat_kg = null;
        $this->resetValidation();
    }

    protected function filteredQuery()
    {
        return Product::with(['category', 'brand', 'fournisseur'])
            ->matching($this->search)
            ->when($this->brandFilter, fn ($q) => $q->where('brand_id', $this->brandFilter))
            ->when($this->serieFilter !== '', fn ($q) => $q->where('serie', $this->serieFilter))
            ->when($this->couleurFilter !== '', fn ($q) => $q->where('couleur', $this->couleurFilter))
            ->when($this->categoryFilter, fn ($q) => $q->where('category_id', $this->categoryFilter))
            ->when($this->depotFilter === '__none', fn ($q) => $q->whereNull('depot'))
            ->when($this->depotFilter !== '' && $this->depotFilter !== '__none', fn ($q) => $q->where('depot', $this->depotFilter))
            ->when($this->photoFilter === 'avec', fn ($q) => $q->whereNotNull('image_path'))
            ->when($this->photoFilter === 'sans', fn ($q) => $q->whereNull('image_path'))
            ->orderBy('name')->orderBy('id');
    }

    /** the selected products only */
    public function exportSelection(array $ids)
    {
        abort_unless(auth()->user()->hasPermission('telecharger'), 403, \App\Http\Middleware\ProtegeTelechargements::REFUS);
        $path = ProductSheet::export(Product::with(['category', 'brand', 'fournisseur'])->whereIn('id', array_map('intval', $ids))->orderBy('name')->get(),
            auth()->user()->hasPermission('produits_prix_achat'));

        return response()->download($path, 'produits-selection-'.now()->format('Y-m-d').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    /** Real .xlsx export of the filtered list (2026-11-25, the old comma CSV opened in one column in Excel FR). */
    public function exportExcel()
    {
        abort_unless(auth()->user()->hasPermission('telecharger'), 403, \App\Http\Middleware\ProtegeTelechargements::REFUS);
        $path = ProductSheet::export($this->filteredQuery()->get(), auth()->user()->hasPermission('produits_prix_achat'));

        return response()->download($path, 'produits-'.now()->format('Y-m-d').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    public function openImport(): void
    {
        $this->requirePermission('produits_creer');
        $this->importFile = null;
        $this->importReport = null;
        $this->showImportModal = true;
    }

    /**
     * Import .xlsx / .ods / .csv. Columns are found by their header name; a product is
     * matched by its reference (created when new). A list without references is matched
     * by barcode, then by name, and new products get the next free reference (2027-01-01).
     * On an existing product an empty cell keeps the current value, so a re-imported export
     * never wipes data.
     */
    public function importExcel(): void
    {
        $this->requirePermission('produits_creer');
        $this->validate(['importFile' => 'required|file|max:5120|mimes:xlsx,ods,csv,txt'], [], ['importFile' => 'fichier']);

        $ext = strtolower($this->importFile->getClientOriginalExtension() ?: $this->importFile->extension());
        try {
            $sheet = ProductSheet::read($this->importFile->getRealPath(), $ext);
        } catch (\Throwable $e) {
            report($e);
            $this->addError('importFile', __('Fichier illisible. Enregistrez-le au format Excel (.xlsx) puis réessayez.'));

            return;
        }

        $canBuy = auth()->user()->hasPermission('produits_prix_achat');
        // depots: names matched without case; a new name is added to the company list (30 at most), nothing when the company uses no depots
        $depotList = \App\Models\Societe::current()?->depotsList() ?? [];
        $depotOn = $depotList !== [];
        $depotKnown = [];
        foreach ($depotList as $d) {
            $depotKnown[mb_strtolower($d)] = $d;
        }
        $depotsAdded = [];
        $created = $updated = 0;
        $errors = [];
        $cats = $brands = $fourns = [];
        $str = fn ($v) => $v === null ? '' : trim(is_float($v) && floor($v) == $v ? (string) (int) $v : (string) $v);

        // lists without references: names already in stock, and the next free code (2027-01-01)
        @set_time_limit(600);
        $parNom = [];
        foreach (Product::query()->get(['id', 'name']) as $p) {
            $parNom[mb_strtolower(trim($p->name))] = $p->id;
        }
        $suivante = (int) substr(Product::nextReference(), 2);
        $vus = [];

        foreach ($sheet['rows'] as $r) {
            $ref = $str($r['reference'] ?? null);
            $name = $str($r['name'] ?? null);
            if ($ref === '' && $name === '') {
                $errors[] = __('Ligne :n : désignation manquante', ['n' => $r['_line']]);

                continue;
            }
            $cle = mb_strtolower(trim(mb_substr($name, 0, 255)));
            if ($ref === '') {
                if (isset($vus[$cle])) {
                    $errors[] = __('Ligne :n : désignation en double dans le fichier', ['n' => $r['_line']]);

                    continue;
                }
                $vus[$cle] = true;
            }
            $data = [];
            if ($name !== '') {
                $data['name'] = mb_substr($name, 0, 255);
            }
            if (($v = $str($r['barcode'] ?? null)) !== '') {
                $data['barcode'] = $v;
            }
            if ($depotOn && ($v = mb_substr($str($r['depot'] ?? null), 0, 100)) !== '') {
                if (isset($depotKnown[mb_strtolower($v)])) {
                    $data['depot'] = $depotKnown[mb_strtolower($v)];
                } elseif (count($depotKnown) < 30) {
                    $depotKnown[mb_strtolower($v)] = $v;
                    $depotsAdded[] = $v;
                    $data['depot'] = $v;
                } else {
                    $errors[] = __('Ligne :n : dépôt non ajouté (30 dépôts au maximum)', ['n' => $r['_line']]);
                }
            }
            foreach (['type', 'conditionnement', 'serie', 'couleur'] as $f) {
                if (($v = $str($r[$f] ?? null)) !== '') {
                    $data[$f] = mb_substr($v, 0, $f === 'couleur' ? 60 : 100);
                }
            }
            if (($v = $str($r['unit'] ?? null)) !== '') {
                $data['unit'] = mb_substr($v, 0, 50);
            }
            if (($v = $str($r['category'] ?? null)) !== '') {
                $data['category_id'] = $cats[mb_strtolower($v)] ??= Category::firstOrCreate(['name' => $v])->id;
            }
            if (($v = $str($r['brand'] ?? null)) !== '') {
                $data['brand_id'] = $brands[mb_strtolower($v)] ??= Brand::firstOrCreate(['name' => $v])->id;
            }
            if (($v = $str($r['fournisseur'] ?? null)) !== '') {
                $data['fournisseur_id'] = $fourns[mb_strtolower($v)] ??= Fournisseur::firstOrCreate(['name' => $v])->id;
            }
            foreach (array_merge(['sale_price', 'wholesale_price', 'stock_qty', 'stock_alert_threshold', 'poids', 'longueur', 'largeur'], $canBuy ? ['purchase_price', 'prix_achat_kg'] : []) as $f) {
                if (array_key_exists($f, $r) && ($n = ProductSheet::num($r[$f])) !== null) {
                    $data[$f] = $f === 'stock_qty' || $f === 'stock_alert_threshold' ? (int) round($n) : max(0, $n);
                }
            }

            try {
                if ($ref !== '') {
                    $product = Product::where('reference', $ref)->first();
                } else {
                    $product = (isset($data['barcode']) ? Product::where('barcode', $data['barcode'])->first() : null)
                        ?? (isset($parNom[$cle]) ? Product::find($parNom[$cle]) : null);
                }
                $newName = $data['name'] ?? ($product ? null : $ref);
                // a new product without reference was not found by its name, so its name is free
                if ($newName !== null && ($ref !== '' || $product) && Product::nameTaken($newName, $product?->id)
                    && ! ($product && mb_strtolower(trim($product->name)) === mb_strtolower($newName))) {
                    $errors[] = __('Ligne :n : un autre produit porte déjà ce nom', ['n' => $r['_line']]);

                    continue;
                }
                if ($product) {
                    $product->update($data);
                    $updated++;
                } else {
                    $code = $ref;
                    if ($code === '') {
                        do {
                            $code = 'P-'.str_pad((string) ($suivante++), 5, '0', STR_PAD_LEFT);
                        } while (Product::withTrashed()->where('reference', $code)->exists());
                    }
                    $neuf = Product::create($data + ['reference' => $code, 'name' => $name !== '' ? mb_substr($name, 0, 255) : $code,
                        'unit' => $data['unit'] ?? \App\Support\Units::DEFAULT, 'purchase_price' => $data['purchase_price'] ?? 0, 'sale_price' => $data['sale_price'] ?? 0,
                        'stock_qty' => $data['stock_qty'] ?? 0]);
                    $parNom[mb_strtolower(trim($neuf->name))] = $neuf->id;
                    $created++;
                }
            } catch (\Illuminate\Database\QueryException $e) {
                $errors[] = str_contains($e->getMessage(), 'barcode')
                    ? __('Ligne :n : ce code-barres est déjà utilisé par un autre produit', ['n' => $r['_line']])
                    : __('Ligne :n : non enregistrée', ['n' => $r['_line']]);
            }
        }

        $s = \App\Models\Societe::current();
        if (($created || $updated) && $s->exists && auth()->user()->hasPermission('gestion_societe')) {
            $brought = array_filter(\App\Support\ProductFormFields::OPT_IN, fn ($f) => in_array($f, $s->hiddenProductFields(), true)
                && collect($sheet['rows'])->contains(fn ($r) => trim((string) ($r[$f] ?? '')) !== ''));
            if ($brought) {
                $s->update(['produit_form_hidden' => array_values(array_diff($s->hiddenProductFields(), $brought))]);
                \App\Models\Societe::flushCurrent();
                $this->hiddenFields = \App\Models\Societe::current()->hiddenProductFields();
                $this->columns = ProductColumns::for(auth()->user());
            }
        }

        if ($depotsAdded) {
            \App\Models\Societe::current()->update(['depots' => array_values($depotKnown)]);
            \App\Models\Societe::flushCurrent();
        }
        $this->importReport = ['depots_added' => $depotsAdded, 'created' => $created, 'updated' => $updated, 'errors' => $errors, 'unknown' => $sheet['unknown'], 'empty' => ! $sheet['rows']];
        $this->importFile = null;
        if ($created || $updated) {
            session()->flash('success', __(':c produit(s) créé(s), :u mis à jour.', ['c' => $created, 'u' => $updated]));
        }
    }

    /**
     * Stock totals of the filtered list (all pages), 2026-11-25:
     * purchase = qty x purchase price, sale = qty x sale price TTC, margin = sale HT - purchase.
     * Negative stock counts as 0.
     */
    protected function totals(): array
    {
        $tva = (float) (\App\Models\Societe::current()?->tva_rate_default ?? 0);
        $qty = 'CASE WHEN products.stock_qty > 0 THEN products.stock_qty ELSE 0 END';
        $row = $this->filteredQuery()->reorder()->toBase()->selectRaw(
            "COUNT(*) AS n, SUM($qty * products.purchase_price) AS achat, SUM($qty * products.sale_price) AS vente, "
            ."SUM($qty * products.sale_price / (1 + COALESCE(products.tva_rate, ?) / 100.0)) AS vente_ht",
            [$tva]
        )->first();
        $achat = round((float) ($row->achat ?? 0), 2);
        $venteHt = round((float) ($row->vente_ht ?? 0), 2);

        return ['n' => (int) ($row->n ?? 0), 'achat' => $achat, 'vente' => round((float) ($row->vente ?? 0), 2), 'marge' => round($venteHt - $achat, 2)];
    }

    /** the séries / couleurs already typed, narrowed to a brand and a série when given */
    private function valeurs(string $col, string $brand = '', string $serie = ''): \Illuminate\Support\Collection
    {
        if (in_array($col, $this->hiddenFields, true)) {
            return collect();
        }

        return Product::whereNotNull($col)
            ->when($brand !== '', fn ($q) => $q->where('brand_id', $brand))
            ->when($serie !== '', fn ($q) => $q->where('serie', $serie))
            ->distinct()->orderBy($col)->pluck($col);
    }

    /** « Marque / Série / Couleur » on all the ticked rows at once (2027-01-01) */
    public bool $showLot = false;

    public array $lotIds = [];

    public string $lotBrand = '';

    public string $lotSerie = '';

    public string $lotCouleur = '';

    public function ouvrirLot(array $ids): void
    {
        $this->requirePermission('produits_edition');
        $this->lotIds = Product::whereIn('id', array_map('intval', $ids))->pluck('id')->all();
        $this->reset(['lotBrand', 'lotSerie', 'lotCouleur']);
        $this->resetValidation();
        $this->showLot = $this->lotIds !== [];
    }

    /** a field left empty is not touched */
    public function appliquerLot(): void
    {
        $this->requirePermission('produits_edition');
        $this->validate(['lotSerie' => 'nullable|string|max:100', 'lotCouleur' => 'nullable|string|max:60']);
        $data = array_filter(['serie' => trim($this->lotSerie), 'couleur' => trim($this->lotCouleur)], fn ($v) => $v !== '');
        $data = array_diff_key($data, array_flip($this->hiddenFields));
        if ($this->lotBrand !== '' && ($brand = Brand::find((int) $this->lotBrand))) {
            $data['brand_id'] = $brand->id;
        }
        if (! $data) {
            $this->addError('lotBrand', __('Remplissez au moins un champ'));

            return;
        }
        $n = 0;
        foreach (Product::whereIn('id', array_map('intval', $this->lotIds))->get() as $product) {
            $product->update($data);
            $n++;
        }
        $this->showLot = false;
        $this->lotIds = [];
        $this->dispatch('lot-applique');
        session()->flash('success', __(':n produit(s) modifié(s).', ['n' => $n]));
    }

    public function render()
    {
        return view('livewire.products.index', [
            'products' => $this->filteredQuery()->limit($this->shown)->get(),
            'categories' => Category::orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(),
            'series' => $this->valeurs('serie', $this->brandFilter),
            'couleurs' => $this->valeurs('couleur', $this->brandFilter, $this->serieFilter),
            'seriesForm' => $this->showModal ? $this->valeurs('serie', (string) $this->brand_id) : collect(),
            'couleursForm' => $this->showModal ? $this->valeurs('couleur') : collect(),
            'depots' => \App\Models\Societe::current()?->depotsList() ?? [],
            'hasPhotos' => in_array('photo', array_column($this->columns, 'key'), true),
            'fournisseurs' => Fournisseur::orderBy('name')->get(),
            'types' => Product::whereNotNull('type')->distinct()->orderBy('type')->limit(50)->pluck('type'),
            'totals' => $this->totals(),
            'currency' => \App\Models\Societe::current()?->currency,
            'tvaDefault' => \App\Models\Societe::current()?->tva_rate_default,
        ])->layout('layouts.app');
    }
}
