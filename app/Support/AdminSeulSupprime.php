<?php

namespace App\Support;

use function Livewire\on;

/**
 * Only the administrator deletes (2026-12-14). Employees never get a delete right, even when one was ticked:
 *  - User::hasPermission() refuses every « *_supprimer » key,
 *  - Tenant::tryDelete() refuses for them,
 *  - every Livewire delete action is stopped here (one choke point), and
 *  - the buttons are hidden by the « sp-no-del » body class.
 * Still allowed for everyone: personal reminders and the cashier's parked sales.
 */
class AdminSeulSupprime
{
    public const MESSAGE = 'Seul l’administrateur peut supprimer.';

    public const ACTIONS = ['delete', 'deleteSelected', 'deleteSelection', 'supprimer', 'supprimerAttente', 'removePayment', 'deletePaie', 'deleteAvance', 'deleteCredit'];

    public const LIBRES = [
        \App\Livewire\Rappels\Index::class,
        \App\Livewire\Caisse\CreditEtAttente::class,
    ];

    public static function autorise(): bool
    {
        $u = auth()->user();

        return ! $u || $u->isAdmin() || $u->isSuperAdmin();
    }

    public static function register(): void
    {
        on('call', function ($component, $method, $params, $context, $returnEarly) {
            if (! is_string($method) || ! in_array($method, self::ACTIONS, true) || self::autorise()) {
                return;
            }
            if (in_array($component::class, self::LIBRES, true)) {
                return;
            }
            session()->flash('error', self::MESSAGE);
            $returnEarly(null);
        });
    }
}
