<?php

namespace App\Livewire\Concerns;

use App\Support\Prevente;

/** The page of one field role: checked on every request, not only when it opens (role changed, module switched off). */
trait PageTerrain
{
    public ?string $ok = null;

    public ?string $erreur = null;

    public function bootPageTerrain(): void
    {
        $u = auth()->user();
        abort_unless($u && $u->terrain_role === static::ROLE, 403);
        abort_unless(Prevente::enabled($u), 403, 'Le module Prévente n’est pas actif pour cette société.');
        $this->ok = $this->erreur = null;
    }

    /** runs an action and shows its result, or the reason why it was refused */
    protected function faire(\Closure $fn): bool
    {
        try {
            $this->ok = $fn();

            return true;
        } catch (\App\Support\PreventeException $e) {
            $this->erreur = $e->getMessage();

            return false;
        }
    }
}
