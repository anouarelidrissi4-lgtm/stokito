<?php

namespace App\Livewire\Cheques;

use App\Models\ChequeEffetFournisseur;
use App\Models\ChequeModele;
use App\Models\Fournisseur;
use App\Models\Societe;
use App\Support\Banks;
use App\Support\ChequeLayout;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/** « Écrire un chèque » (2026-12-08): type the amount once, Stokito writes it out and prints on the bank's cheque. */
class Ecrire extends Component
{
    use WithFileUploads;

    #[Url(as: 'cheque')]
    public ?int $chequeId = null;

    public string $banque = '';

    public $montant = '';

    public string $beneficiaire = '';

    public ?string $date = null;

    public string $lieu = '';

    public string $numero = '';

    public ?string $echeance = null;

    public string $motif = '';

    /** the one-line entry */
    public string $saisie = '';

    public array $problemes = [];

    // layout of the chosen bank
    public array $champs = [];

    public $largeur = ChequeLayout::LARGEUR;

    public $hauteur = ChequeLayout::HAUTEUR;

    public string $papier = 'cheque';

    public $decalage_x = 0;

    public $decalage_y = 0;

    public bool $reglage = false;

    public $photo = null;

    public function mount(): void
    {
        $this->date = now()->toDateString();
        $this->lieu = (string) Societe::current()->city;
        $c = $this->chequeId ? ChequeEffetFournisseur::with('fournisseur')->find($this->chequeId) : null;
        // prepared by the Copilot
        $q = fn (string $k) => is_string($v = request()->query($k)) ? mb_substr(trim($v), 0, 100) : '';
        if ($c) {
            $this->montant = (float) $c->montant;
            $this->beneficiaire = (string) $c->fournisseur?->name;
            $this->date = $c->date_emission?->toDateString() ?? $this->date;
            $this->banque = (string) $c->banque;
            $this->numero = (string) $c->numero_cheque;
            $this->echeance = $c->date_echeance?->toDateString();
            $this->motif = (string) $c->notes;
        } else {
            $this->chequeId = null;
            $this->banque = $q('banque');
            $this->beneficiaire = $q('beneficiaire');
            $this->montant = (float) $q('montant') ?: '';
            $this->date = $q('date') ?: $this->date;
            $this->echeance = $q('echeance') ?: null;
            $this->motif = $q('motif');
        }
        if ($this->banque === '') {
            $this->banque = (string) (ChequeModele::orderByDesc('updated_at')->value('banque') ?? (Banks::for()[0] ?? 'Ma banque'));
        }
        $this->loadModele();
        if (! $c) {
            $this->numero = $this->numeroSuivant();
        }
    }

    /** the number after the last one recorded for this bank, leading zeros kept */
    protected function numeroSuivant(): string
    {
        $last = (string) ChequeEffetFournisseur::where('banque', trim($this->banque))->where('type', 'cheque')->orderByDesc('id')->value('numero_cheque');
        if (! preg_match('/^\d{1,15}$/', $last)) {
            return '';
        }

        return str_pad((string) ((int) $last + 1), strlen($last), '0', STR_PAD_LEFT);
    }

    /** « attijari 15k Atlas fin du mois » fills the fields; what is not in the line is left as it is */
    public function remplir(): void
    {
        $r = \App\Support\ChequeSaisie::parse(mb_substr($this->saisie, 0, 200), collect(Banks::for())->merge(ChequeModele::pluck('banque'))->unique()->all(),
            Fournisseur::pluck('name')->all());
        $this->problemes = $r['problemes'];
        if (isset($r['banque']) && $r['banque'] !== $this->banque) {
            $this->banque = $r['banque'];
            $this->updatedBanque();
        }
        foreach (['montant', 'beneficiaire', 'date', 'echeance', 'motif', 'numero'] as $k) {
            if (isset($r[$k])) {
                $this->{$k} = $r[$k];
            }
        }
        if ($r !== ['problemes' => $r['problemes']]) {
            $this->chequeId = null;
        }
    }

    public function nouveau(): void
    {
        $this->reset(['chequeId', 'montant', 'beneficiaire', 'echeance', 'motif', 'saisie', 'problemes']);
        $this->date = now()->toDateString();
        $this->numero = $this->numeroSuivant();
    }

    protected function fournisseur(): ?Fournisseur
    {
        $name = mb_strtolower(trim($this->beneficiaire));

        return $name === '' ? null : Fournisseur::all()->first(fn ($f) => mb_strtolower(trim($f->name)) === $name);
    }

    public function creerFournisseur(): void
    {
        $name = trim($this->beneficiaire);
        if ($name !== '' && auth()->user()->hasPermission('gestion_fournisseurs') && ! $this->fournisseur()) {
            Fournisseur::create(['name' => mb_substr($name, 0, 255)]);
        }
    }

    /** printing keeps the cheque in « Chèques / effets fournisseurs », once */
    public function enregistrer(): void
    {
        $f = $this->fournisseur();
        $numero = trim($this->numero);
        $apercu = ChequeLayout::build(ChequeLayout::champs($this->champs), (float) $this->montant, $this->beneficiaire, $this->date, $this->lieu, Societe::current()->currency);
        if ($this->chequeId || ! $f || $numero === '' || $apercu['figures'] === '' || ! $this->date) {
            return;
        }
        if (ChequeEffetFournisseur::where('numero_cheque', $numero)->where('banque', trim($this->banque))->exists()) {
            session()->flash('error', 'Le chèque n° '.$numero.' est déjà dans la liste : vérifiez le numéro.');

            return;
        }
        $c = ChequeEffetFournisseur::create([
            'fournisseur_id' => $f->id, 'type' => 'cheque', 'numero_cheque' => mb_substr($numero, 0, 50), 'banque' => trim($this->banque) ?: null,
            'montant' => round((float) $this->montant, 2), 'date_emission' => $this->date, 'date_echeance' => $this->echeance ?: $this->date,
            'status' => 'en_attente', 'notes' => trim($this->motif) ?: null,
        ]);
        $this->chequeId = $c->id;
        session()->flash('success', 'Chèque n° '.$numero.' ajouté aux chèques fournisseurs.');
    }

    protected function modele(): ?ChequeModele
    {
        return ChequeModele::where('banque', trim($this->banque))->first();
    }

    protected function loadModele(): void
    {
        $m = $this->modele();
        $this->largeur = $m->largeur ?? ChequeLayout::LARGEUR;
        $this->hauteur = $m->hauteur ?? ChequeLayout::HAUTEUR;
        $this->papier = $m->papier ?? 'cheque';
        $this->decalage_x = $m->decalage_x ?? 0;
        $this->decalage_y = $m->decalage_y ?? 0;
        $this->champs = ChequeLayout::champs($m?->champs, (float) $this->largeur, (float) $this->hauteur);
    }

    public function updatedBanque(): void
    {
        $this->loadModele();
        if (! $this->chequeId) {
            $this->numero = $this->numeroSuivant();
        }
    }

    /** arrow keys on a zone */
    public function pousser(string $champ, float $dx, float $dy): void
    {
        if (isset($this->champs[$champ])) {
            $this->deplacer($champ, (float) $this->champs[$champ]['x'] + $dx, (float) $this->champs[$champ]['y'] + $dy);
        }
    }

    /** a field dragged on the preview */
    public function deplacer(string $champ, float $x, float $y): void
    {
        if (isset(ChequeLayout::DEFAUT[$champ])) {
            $this->champs[$champ]['x'] = $x;
            $this->champs[$champ]['y'] = $y;
            $this->champs = ChequeLayout::champs($this->champs, (float) $this->largeur, (float) $this->hauteur);
        }
    }

    public function positionsParDefaut(): void
    {
        $this->champs = ChequeLayout::champs(null, (float) $this->largeur, (float) $this->hauteur);
    }

    public function enregistrerModele(): void
    {
        $this->banque = trim($this->banque);
        $this->validate([
            'banque' => 'required|string|max:100',
            'largeur' => 'required|numeric|min:120|max:220',
            'hauteur' => 'required|numeric|min:60|max:110',
            'papier' => 'required|in:'.implode(',', array_keys(ChequeLayout::PAPIERS)),
            'decalage_x' => 'required|numeric|between:-30,30',
            'decalage_y' => 'required|numeric|between:-30,30',
            'photo' => 'nullable|image|max:8192',
        ], [], ['banque' => 'banque', 'largeur' => 'largeur', 'hauteur' => 'hauteur', 'decalage_x' => 'décalage horizontal', 'decalage_y' => 'décalage vertical']);

        $this->champs = ChequeLayout::champs($this->champs, (float) $this->largeur, (float) $this->hauteur);
        $m = $this->modele() ?? new ChequeModele(['banque' => $this->banque]);
        $m->fill(['champs' => $this->champs, 'largeur' => $this->largeur, 'hauteur' => $this->hauteur, 'papier' => $this->papier,
            'decalage_x' => $this->decalage_x, 'decalage_y' => $this->decalage_y])->save();

        if ($this->photo && ! auth()->user()->isDemo()) {
            $this->savePhoto($m);
        }
        $this->photo = null;
        session()->flash('success', 'Réglage enregistré pour '.$m->banque.'.');
    }

    /** private disk: a cheque shows the account number */
    protected function savePhoto(ChequeModele $m): void
    {
        $img = @imagecreatefromstring((string) file_get_contents($this->photo->getRealPath()));
        if (! $img) {
            $this->addError('photo', 'Cette image n’a pas pu être ouverte.');

            return;
        }
        if (imagesx($img) > 1600) {
            $img = imagescale($img, 1600);
        }
        ob_start();
        imagejpeg($img, null, 82);
        $path = 'cheques/'.auth()->user()->project_id.'/modele-'.$m->id.'.jpg';
        Storage::disk('local')->put($path, ob_get_clean());
        $m->update(['photo_path' => $path]);
    }

    public function supprimerPhoto(): void
    {
        if (($m = $this->modele()) && $m->photo_path) {
            Storage::disk('local')->delete($m->photo_path);
            $m->update(['photo_path' => null]);
        }
    }

    public function render()
    {
        $champs = ChequeLayout::champs($this->champs, (float) $this->largeur, (float) $this->hauteur);
        $apercu = ChequeLayout::build($champs, (float) $this->montant, $this->beneficiaire, $this->date, $this->lieu, Societe::current()->currency);
        $m = $this->modele();
        $params = ['banque' => trim($this->banque), 'montant' => (float) $this->montant, 'beneficiaire' => trim($this->beneficiaire), 'date' => $this->date, 'lieu' => trim($this->lieu)];

        return view('livewire.cheques.ecrire', [
            'apercu' => $apercu,
            'zones' => $champs,
            'modele' => $m,
            'photoUrl' => $m?->photo_path ? route('cheques.photo', $m->id).'?v='.$m->updated_at?->timestamp : null,
            'banques' => collect(Banks::for())->merge(ChequeModele::pluck('banque'))->unique()->values(),
            'beneficiaires' => Fournisseur::orderBy('name')->pluck('name'),
            'fournisseurConnu' => (bool) $this->fournisseur(),
            'cur' => Societe::current()->currency ?: 'MAD',
            'printUrl' => route('cheques.imprimer', $params),
            'essaiUrl' => route('cheques.imprimer', $params + ['essai' => 1]),
        ])->layout('layouts.app');
    }
}
