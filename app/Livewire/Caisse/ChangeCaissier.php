<?php

namespace App\Livewire\Caisse;

use App\Support\CodeCaisse;
use App\Support\Magasins;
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
        // the ticket being typed stays for the next cashier (same store only: each store has its own stock)
        if ($this->cart && Magasins::activeId() === $magasin) {
            session()->put('caisse_panier', ['projet' => auth()->user()->project_id, 'cart' => $this->cart, 'client_id' => $this->client_id]);
        }
        session()->flash('caisse_caissier', true);
        $this->skipRender();

        return $this->redirect(route('caisse.pos'));
    }

    protected function reprendrePanier(): void
    {
        $p = session()->pull('caisse_panier');
        if ($p && $p['projet'] === auth()->user()->project_id) {
            $this->cart = $p['cart'];
            $this->client_id = $p['client_id'];
        }
    }

    /** each user chooses their own code; the password is asked so that nobody sets it on a till left open */
    public function enregistrerMonCode(): void
    {
        self::guard();
        abort_unless(CodeCaisse::disponible(), 403);
        $this->resetErrorBag();
        $this->codeEnregistre = false;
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
