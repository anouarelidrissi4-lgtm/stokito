<?php

namespace App\Livewire\Caisse;

use App\Support\CodeCaisse;
use App\Support\Magasins;
use App\Support\VerrouCaisse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/** « Changer de caissier » on the till (2027-01-01), see App\Support\CodeCaisse. */
trait ChangeCaissier
{
    public bool $caissierOpen = false;

    public bool $monCodeOuvert = false;

    public string $monCode = '';

    public string $monMotDePasse = '';

    public bool $codeEnregistre = false;

    public function ouvrirCaissiers(): void
    {
        $this->resetErrorBag();
        $this->reset(['monCodeOuvert', 'monCode', 'monMotDePasse', 'codeEnregistre']);
        $this->caissierOpen = true;
    }

    public function changerCaissier(int $id, string $code)
    {
        self::guard();
        $this->resetErrorBag();
        $magasin = Magasins::activeId();
        if ($refus = CodeCaisse::changer($id, $code)) {
            $this->addError('caissier', $refus);

            return null;
        }
        return $this->apresChangement($magasin);
    }

    /** first code of a colleague (password asked), then straight in; passwords come as arguments, never kept on the page */
    public function creerCodeEtEntrer(int $id, string $mdp, string $code)
    {
        self::guard();
        $this->resetErrorBag();
        $magasin = Magasins::activeId();
        if ($refus = CodeCaisse::premierCode($id, $mdp, $code)) {
            $this->addError('caissier', $refus);

            return null;
        }

        return $this->apresChangement($magasin);
    }

    private function apresChangement(?int $magasin)
    {
        // each store has its own stock: the ticket being typed follows only inside the same store
        if (Magasins::activeId() !== $magasin) {
            $this->cart = [];
        }
        $this->skipRender();

        return $this->redirect(route('caisse.pos'));
    }

    /** the ticket being typed survives a locked till and a change of cashier (kept in the server session) */
    public function dehydrateChangeCaissier(): void
    {
        if (! VerrouCaisse::bouton()) {
            return;
        }
        if ($this->cart) {
            session()->put('caisse_panier', ['projet' => auth()->user()->project_id, 'magasin' => Magasins::activeId(),
                'cart' => $this->cart, 'client_id' => $this->client_id]);
        } else {
            session()->forget('caisse_panier');
        }
    }

    /** on opening the till: this device is a till, its ticket comes back, and the product tapped before the code is added */
    protected function reprendrePanier(): void
    {
        session()->put('poste_caisse', true);
        $p = session()->pull('caisse_panier');
        if ($p && $p['projet'] === auth()->user()->project_id && ($p['magasin'] ?? null) === Magasins::activeId()) {
            $this->cart = $p['cart'];
            $this->client_id = $p['client_id'];
        }
        if (! session('caisse_a_confirmer') && ($id = session()->pull('caisse_produit'))) {
            $this->addProduct($id);
        }
    }

    /** « après chaque ticket »: the next sale starts with the cashier's code */
    protected function ticketFini(): void
    {
        if (VerrouCaisse::reglage() === VerrouCaisse::APRES_TICKET) {
            session()->put('caisse_a_confirmer', auth()->id());
        }
    }

    protected function aConfirmer(?int $produit = null): bool
    {
        if (VerrouCaisse::reglage() !== VerrouCaisse::APRES_TICKET || session('caisse_a_confirmer') !== auth()->id()) {
            return false;
        }
        if ($produit) {
            session()->put('caisse_produit', $produit);
        }
        VerrouCaisse::verrouiller();
        $this->redirect(route('caisse.verrou'));

        return true;
    }

    /** each user chooses their own code; the password is asked so that nobody sets it on a till left open */
    public function enregistrerMonCode(): void
    {
        self::guard();
        abort_unless(CodeCaisse::disponible(), 403);
        $this->resetErrorBag();
        $this->codeEnregistre = false;
        if (auth()->user()->is_demo) {   // the demo codes are fixed: all visitors share these accounts
            $this->addError('monCode', 'Action désactivée dans la démo.');

            return;
        }
        if (! preg_match('/^\d{4}$/', $this->monCode)) {
            $this->addError('monCode', 'Le code doit faire exactement 4 chiffres.');

            return;
        }
        $moi = auth()->user();
        $cle = 'mon-code:'.$moi->id;
        if (RateLimiter::tooManyAttempts($cle, CodeCaisse::TRIES)) {
            $this->addError('monCode', 'Trop d’essais. Réessayez plus tard.');

            return;
        }
        if (! Hash::check($this->monMotDePasse, $moi->password)) {
            RateLimiter::hit($cle, CodeCaisse::LOCK);
            $this->addError('monCode', 'Mot de passe incorrect.');

            return;
        }
        RateLimiter::clear($cle);
        CodeCaisse::definir($moi, $this->monCode);
        $this->reset(['monCode', 'monMotDePasse', 'monCodeOuvert']);
        $this->codeEnregistre = true;
    }
}
