<?php

namespace App\Livewire\Cheques;

use App\Models\ChequeEffetFournisseur;
use App\Models\ChequeModele;
use App\Models\Client;
use App\Models\Fournisseur;
use App\Models\Societe;
use App\Support\Banks;
use App\Support\ChequeLayout;
use App\Support\ChequeSaisie;
use App\Support\Fmt;
use App\Support\MontantEnLettres;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * « Écrire un chèque » (2026-12-08): an assistant asks one question at a time, the cheque fills as you answer,
 * Stokito writes the amount in words and prints on the bank's own cheque. Plain rules, no AI call.
 */
class Ecrire extends Component
{
    use WithFileUploads;

    /** the questions, in order */
    public const ETAPES = [
        'banque' => 'Banque', 'beneficiaire' => 'À l’ordre de', 'montant' => 'Montant', 'date' => 'Date', 'echeance' => 'Échéance',
        'lieu' => 'Fait à', 'motif' => 'Payé pour', 'numero' => 'N° du chèque',
    ];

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

    // the conversation
    public array $fil = [];

    public array $faits = [];

    public string $etape = 'banque';

    public string $reponse = '';

    public bool $manuel = false;

    // layout of the chosen bank
    public array $champs = [];

    public $largeur = ChequeLayout::LARGEUR;

    public $hauteur = ChequeLayout::HAUTEUR;

    public string $papier = 'cheque';

    public $decalage_x = 0;

    public $decalage_y = 0;

    public bool $reglage = false;

    public $photo = null;

    /** a plan that ended while the page was open */
    public function hydrate(): void
    {
        abort_unless(\App\Support\Plans::premium(), 403);
    }

    public function mount(): void
    {
        if (auth()->user()->isDemo()) {
            $this->redirectRoute('dashboard');

            return;
        }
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
            $this->faits = array_keys(self::ETAPES);
        } else {
            $this->chequeId = null;
            $this->banque = $q('banque');
            $this->beneficiaire = $q('beneficiaire');
            $this->montant = (float) $q('montant') ?: '';
            $this->date = $q('date') ?: $this->date;
            $this->echeance = $q('echeance') ?: null;
            $this->motif = $q('motif');
            $this->faits = array_values(array_filter(['banque', 'beneficiaire', 'montant', 'date', 'echeance', 'motif'], fn ($k) => $q($k) !== ''));
        }
        if ($this->banque === '') {
            $this->banque = (string) (ChequeModele::orderByDesc('updated_at')->value('banque') ?? (Banks::for()[0] ?? 'Ma banque'));
        }
        $this->loadModele();
        if (! $c) {
            $this->numero = $this->numeroSuivant();
        }
        $this->dire('Salam 👋 Je remplis le chèque avec vous. Répondez aux questions, ou écrivez tout d’un coup, par exemple « attijari 15000 dh Atlas Transport ».');
        $this->demander();
    }

    // ---------------------------------------------------------------- the assistant

    protected function dire(string $texte, string $qui = 'bot', ?array $recap = null): void
    {
        $this->fil[] = array_filter(['qui' => $qui, 'texte' => $texte, 'recap' => $recap]);
        $this->fil = array_slice($this->fil, -40);
    }

    protected function demander(): void
    {
        $this->etape = collect(array_keys(self::ETAPES))->first(fn ($k) => ! in_array($k, $this->faits, true) && ! ($k === 'numero' && $this->numero !== '')) ?? 'recap';
        $question = match ($this->etape) {
            'banque' => 'Quelle banque ?',
            'beneficiaire' => 'À l’ordre de qui ?',
            'montant' => 'Quel montant ? (15000, 15 000,50 ou 15k)',
            'date' => 'Date du chèque ?',
            'echeance' => 'Date d’échéance ?',
            'lieu' => 'Fait à ?',
            'motif' => 'Payé pour ? (facultatif)',
            'numero' => 'N° du chèque ? (facultatif)',
            default => null,
        };
        if ($question) {
            $this->dire($question);
        } else {
            $this->recapituler();
        }
    }

    protected function recapituler(): void
    {
        $apercu = $this->apercu();
        if ($apercu['errors']) {
            $this->dire(implode(' ', $apercu['errors']).' Touchez « Modifier ».');

            return;
        }
        $d = fn (?string $v) => $v ? Carbon::parse($v)->format('d/m/Y') : '—';
        $this->dire('Voici le chèque. Tout est correct ?', 'bot', array_filter([
            'Banque' => $this->banque,
            'À l’ordre de' => $this->beneficiaire,
            'Montant' => $apercu['figures'],
            'En lettres' => $apercu['words'],
            'Date' => $d($this->date),
            'Échéance' => $d($this->echeance ?: $this->date),
            'Fait à' => $this->lieu,
            'Payé pour' => $this->motif,
            'N° du chèque' => $this->numero,
        ]));
    }

    /** quick answers under the question: [label, value] */
    public function choix(): array
    {
        $d = fn (Carbon $v) => $v->format('d/m/Y');

        return match ($this->etape) {
            'banque' => ChequeModele::orderByDesc('updated_at')->pluck('banque')->merge(Banks::for())->unique()->take(6)->map(fn ($b) => [$b, $b])->values()->all(),
            'beneficiaire' => ChequeEffetFournisseur::with('fournisseur')->latest('id')->take(30)->get()->map(fn ($c) => $c->fournisseur?->name)->filter()->unique()->take(4)
                ->map(fn ($n) => [$n, $n])->values()->all(),
            'montant' => ($last = $this->dernierMontant()) ? [['Même montant que la dernière fois ('.Fmt::money($last).')', (string) $last]] : [],
            'date' => [['Aujourd’hui ('.$d(now()).')', 'aujourd’hui'], ['Demain', 'demain'], ['Fin du mois ('.$d(now()->endOfMonth()).')', 'fin du mois']],
            'echeance' => [['Même date'.($this->date ? ' ('.$d(Carbon::parse($this->date)).')' : ''), '='], ['Dans 30 jours', 'dans 30 jours'], ['Dans 60 jours', 'dans 60 jours'], ['Dans 90 jours', 'dans 90 jours']],
            'lieu' => ($city = (string) Societe::current()->city) !== '' ? [[$city, $city]] : [],
            'motif', 'numero' => [['Passer', '-']],
            default => [],
        };
    }

    protected function dernierMontant(): ?float
    {
        $f = $this->fournisseur();
        $v = $f ? ChequeEffetFournisseur::where('fournisseur_id', $f->id)->latest('id')->value('montant') : null;

        return $v ? (float) $v : null;
    }

    protected function banques(): array
    {
        return collect(Banks::for())->merge(ChequeModele::pluck('banque'))->unique()->values()->all();
    }

    public function repondre(?string $valeur = null): void
    {
        $texte = mb_substr(trim($valeur ?? $this->reponse), 0, 200);
        $this->reponse = '';
        if ($texte === '') {
            return;
        }
        $this->dire($texte === '-' ? 'Passer' : ($texte === '=' ? 'Même date' : $texte), 'moi');
        if ($this->etape === 'recap') {
            $this->etape = 'banque';
            $this->faits = [];
        }
        $etape = $this->etape;
        $lu = ChequeSaisie::parse($texte, $this->banques(), Fournisseur::pluck('name')->all());
        // « 15000 dh », « 15k » or « attijari 5000 Atlas » is a whole line, whatever the question was
        $ligne = isset($lu['montant']) && (isset($lu['banque']) || preg_match('/\d\s*(?:k\b|dh|dirhams?|mad|€|eur)/iu', $texte));

        $ok = match (true) {
            $texte === '=' && $etape === 'echeance' => $this->noter('echeance', $this->date),
            $texte === '-' && in_array($etape, ['motif', 'numero'], true) => $this->noter($etape, ''),
            $etape === 'motif' => $this->noter('motif', mb_substr($texte, 0, 150)),
            $etape === 'numero' => preg_match('/\d+/', $texte, $m) === 1 && $this->noter('numero', $m[0]),
            $ligne && ! in_array($etape, ['lieu'], true) => $this->noterLigne($lu),
            $etape === 'banque' => $this->noterBanque($lu['banque'] ?? null, $texte, $lu),
            $etape === 'beneficiaire' => $this->noter('beneficiaire', $this->nomConnu($texte)),
            $etape === 'montant' => isset($lu['montant']) && $this->noter('montant', $lu['montant']),
            in_array($etape, ['date', 'echeance'], true) => ($v = $lu['date'] ?? $lu['echeance'] ?? null) !== null && $this->noter($etape, $v),
            default => $this->noter($etape, mb_substr($texte, 0, 40)),
        };
        if (! $ok) {
            $this->dire($lu['problemes'][0] ?? 'Je n’ai pas compris. Essayez autrement.');

            return;
        }
        $this->chequeId = null;
        $this->demander();
    }

    protected function noter(string $champ, mixed $valeur): bool
    {
        if ($champ === 'banque' && $valeur !== $this->banque) {
            $this->banque = (string) $valeur;
            $this->updatedBanque();
        } else {
            $this->{$champ} = $valeur;
        }
        if (! in_array($champ, $this->faits, true)) {
            $this->faits[] = $champ;
        }

        return true;
    }

    protected function noterLigne(array $lu): bool
    {
        foreach (['banque', 'beneficiaire', 'montant', 'date', 'echeance', 'motif', 'numero'] as $k) {
            if (isset($lu[$k])) {
                $this->noter($k, $lu[$k]);
            }
        }

        return true;
    }

    protected function noterBanque(?string $trouvee, string $texte, array $lu): bool
    {
        // a line without the currency (« atlas 5000 ») still fills what it says
        if (isset($lu['montant'])) {
            return $this->noterLigne($lu);
        }

        return $this->noter('banque', $trouvee ?? mb_substr($texte, 0, 100));
    }

    /** the supplier's or client's own spelling when the typed name is one of them */
    protected function nomConnu(string $texte): string
    {
        $norm = fn ($v) => \App\Support\InvoiceScanner::norm($v);

        return $this->tiers()->pluck('label')->first(fn ($n) => $norm($n) === $norm($texte)) ?? mb_substr($texte, 0, 80);
    }

    /** who a cheque can be written to: the suppliers, then the clients for who may see them */
    protected function tiers(): \Illuminate\Support\Collection
    {
        $ligne = fn (string $key, string $nom, string $type, $phone, $ice) => [
            'key' => $key, 'label' => $nom, 'type' => $type, 'sub' => (string) $phone, 'search' => trim($phone.' '.$ice),
        ];
        $liste = Fournisseur::orderBy('name')->get()->toBase()->map(fn ($f) => $ligne('f'.$f->id, trim((string) $f->name), 'Fournisseur', $f->phone, $f->ice));
        if (auth()->user()->hasPermission('gestion_clients')) {
            $liste = $liste->concat(Client::orderBy('name')->get()->toBase()->map(fn ($c) => $ligne('c'.$c->id, $c->full_name, 'Client', $c->phone, $c->ice)));
        }

        return $liste->filter(fn ($t) => $t['label'] !== '')->values();
    }

    /** a name touched in the list under « À l’ordre de qui ? » */
    public function choisirBeneficiaire(string $nom): void
    {
        $nom = mb_substr(trim($nom), 0, 80);
        if ($nom === '' || $this->etape !== 'beneficiaire') {
            return;
        }
        $this->reponse = '';
        $this->dire($nom, 'moi');
        $this->noter('beneficiaire', $nom);
        $this->chequeId = null;
        $this->demander();
    }

    protected function estClient(): bool
    {
        $name = mb_strtolower(trim($this->beneficiaire));

        return $name !== '' && auth()->user()->hasPermission('gestion_clients')
            && Client::all()->contains(fn ($c) => mb_strtolower($c->full_name) === $name);
    }

    /** « Modifier » : ask one question again */
    public function corriger(?string $champ = null): void
    {
        if ($champ === null) {
            $this->etape = 'modifier';
            $this->dire('Que voulez-vous changer ?');

            return;
        }
        if (isset(self::ETAPES[$champ])) {
            $this->faits = array_values(array_diff(array_keys(self::ETAPES), [$champ]));
            if ($champ === 'numero') {
                $this->numero = '';
            }
            $this->demander();
        }
    }

    public function nouveau(bool $memeBeneficiaire = false): void
    {
        $garder = $memeBeneficiaire ? $this->beneficiaire : '';
        $this->reset(['chequeId', 'montant', 'beneficiaire', 'echeance', 'motif', 'reponse', 'fil']);
        $this->date = now()->toDateString();
        $this->numero = $this->numeroSuivant();
        $this->beneficiaire = $garder;
        // the same cheque book: the bank is not asked again
        $this->faits = $memeBeneficiaire ? ['banque', 'beneficiaire'] : ['banque'];
        $this->dire('Nouveau chèque '.$this->banque.($this->numero !== '' ? ', n° '.$this->numero : '').'.');
        $this->demander();
    }

    /** the print link was clicked */
    public function imprime(): void
    {
        $this->enregistrer();
        $suivant = $this->numeroSuivant();
        $this->etape = 'fini';
        $this->dire('✅ Chèque envoyé à l’impression.'.($suivant !== '' ? ' Prochain n° : '.$suivant.'.' : ''));
    }

    // ---------------------------------------------------------------- cheque register

    /** the number after the last one recorded for this bank, leading zeros kept */
    protected function numeroSuivant(): string
    {
        $last = (string) ChequeEffetFournisseur::where('banque', trim($this->banque))->where('type', 'cheque')->orderByDesc('id')->value('numero_cheque');
        if (! preg_match('/^\d{1,15}$/', $last)) {
            return '';
        }

        return str_pad((string) ((int) $last + 1), strlen($last), '0', STR_PAD_LEFT);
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
        if ($this->chequeId || ! $f || $numero === '' || $this->apercu()['figures'] === '' || ! $this->date) {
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

    // ---------------------------------------------------------------- positions

    protected function modele(): ?ChequeModele
    {
        return ChequeModele::where('banque', trim($this->banque))->first();
    }

    protected function loadModele(): void
    {
        $m = $this->modele();
        $this->largeur = $m->largeur ?? ChequeLayout::taille(trim($this->banque))[0];
        $this->hauteur = $m->hauteur ?? ChequeLayout::taille(trim($this->banque))[1];
        $this->papier = $m->papier ?? 'cheque';
        $this->decalage_x = $m->decalage_x ?? 0;
        $this->decalage_y = $m->decalage_y ?? 0;
        $this->champs = ChequeLayout::champs($m?->champs, (float) $this->largeur, (float) $this->hauteur, trim($this->banque));
    }

    public function updatedBanque(): void
    {
        $this->loadModele();
        if (! $this->chequeId) {
            $this->numero = $this->numeroSuivant();
        }
    }

    /** a field dragged on the preview */
    public function deplacer(string $champ, float $x, float $y): void
    {
        if (isset(ChequeLayout::DEFAUT[$champ])) {
            $this->champs[$champ]['x'] = $x;
            $this->champs[$champ]['y'] = $y;
            $this->champs = ChequeLayout::champs($this->champs, (float) $this->largeur, (float) $this->hauteur, trim($this->banque));
        }
    }

    /** arrow keys on a zone */
    public function pousser(string $champ, float $dx, float $dy): void
    {
        if (isset($this->champs[$champ])) {
            $this->deplacer($champ, (float) $this->champs[$champ]['x'] + $dx, (float) $this->champs[$champ]['y'] + $dy);
        }
    }

    public function positionsParDefaut(): void
    {
        $this->champs = ChequeLayout::champs(null, (float) $this->largeur, (float) $this->hauteur, trim($this->banque));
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

        $this->champs = ChequeLayout::champs($this->champs, (float) $this->largeur, (float) $this->hauteur, trim($this->banque));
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

    /** sends the saved layout (positions only, never the photo) to the owner, who validates it for every client */
    public function partager(): void
    {
        $m = $this->modele();
        if (! $m || trim($this->banque) === '') {
            session()->flash('error', 'Enregistrez d’abord votre réglage pour cette banque, puis partagez-le.');

            return;
        }
        $user = auth()->user();
        \App\Models\ChequeFormat::updateOrCreate(
            ['projet_source' => $user->project_id, 'banque' => $m->banque, 'statut' => 'en_attente'],
            ['largeur' => $m->largeur, 'hauteur' => $m->hauteur, 'champs' => $m->champs, 'user_id' => $user->id]
        );
        session()->flash('success', 'Merci ! Votre réglage pour '.$m->banque.' a été envoyé pour vérification (la photo n’est jamais envoyée).');
    }

    // ---------------------------------------------------------------- screen

    protected function apercu(): array
    {
        $champs = ChequeLayout::champs($this->champs, (float) $this->largeur, (float) $this->hauteur, trim($this->banque));

        return ChequeLayout::build($champs, (float) $this->montant, $this->beneficiaire, $this->date, $this->lieu, Societe::current()->currency);
    }

    public function render()
    {
        if (! \App\Support\Plans::premium()) {
            // the demo is already on its way to the dashboard
            return view('livewire.cheques.locked')->layout('layouts.app');
        }
        $champs = ChequeLayout::champs($this->champs, (float) $this->largeur, (float) $this->hauteur, trim($this->banque));
        $societe = Societe::current();
        $m = $this->modele();
        $params = ['banque' => trim($this->banque), 'montant' => (float) $this->montant, 'beneficiaire' => trim($this->beneficiaire), 'date' => $this->date, 'lieu' => trim($this->lieu)];

        return view('livewire.cheques.ecrire', [
            'apercu' => $this->apercu(),
            'zones' => $champs,
            'decor' => ChequeLayout::decor($champs, (float) $this->largeur, (float) $this->hauteur, $societe->currency, trim($this->banque)),
            'modele' => $m,
            'formatStatut' => trim($this->banque) === '' ? '' : ($m ? 'perso' : ChequeLayout::statutFormat(trim($this->banque))),
            'dejaPartage' => $m && \App\Models\ChequeFormat::where('projet_source', auth()->user()->project_id)->where('banque', $m->banque)->where('statut', 'en_attente')->exists(),
            'photoUrl' => $m?->photo_path ? route('cheques.photo', $m->id).'?v='.$m->updated_at?->timestamp : null,
            'banques' => $this->banques(),
            'tiers' => $this->manuel || $this->etape === 'beneficiaire' ? $this->tiers() : collect(),
            'fournisseurConnu' => (bool) $this->fournisseur(),
            'estClient' => ! $this->fournisseur() && $this->estClient(),
            'choix' => $this->choix(),
            'derniers' => ChequeEffetFournisseur::with('fournisseur')->where('type', 'cheque')->latest('id')->take(5)->get(),
            'printUrl' => route('cheques.imprimer', $params),
            'essaiUrl' => route('cheques.imprimer', $params + ['essai' => 1]),
            'modeleUrl' => route('cheques.imprimer', $params + ['apercu' => 1]),
        ])->layout('layouts.app');
    }
}
