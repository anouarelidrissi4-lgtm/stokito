<?php

namespace App\Livewire\Concerns;

use App\Models\Societe;

/**
 * « Faut-il diminuer le stock ? » (2026-12-26, asked by YORDIS): with the option on in « Ma société », saving a new
 * delivery note or a new direct invoice asks first. « Non » saves the document and leaves the stock alone
 * (sans_stock); when the document is edited later, a checkbox keeps or changes that choice.
 */
trait AsksStock
{
    public bool $sans_stock = false;

    public bool $askStock = false;

    public ?string $choixStock = null;

    public function choisirStock(string $choix)
    {
        abort_unless(in_array($choix, ['oui', 'non'], true), 422);
        $this->choixStock = $choix;
        $this->askStock = false;

        return $this->save();
    }

    public function annulerStock(): void
    {
        $this->askStock = false;
    }

    /** true = the question is on screen, save() stops here. $concerne: this document moves the stock at all. */
    protected function questionStock(bool $concerne, bool $nouveau): bool
    {
        $choix = $this->choixStock;
        $this->choixStock = null;   // a refused save asks again

        if (! $concerne) {
            $this->sans_stock = false;

            return false;
        }
        if (! $nouveau) {
            return false;   // the checkbox of the form decides
        }
        if (! Societe::current()->demander_stock) {
            $this->sans_stock = false;

            return false;
        }
        if ($choix === null) {
            $this->askStock = true;

            return true;
        }
        $this->sans_stock = $choix === 'non';

        return false;
    }
}
