<?php

namespace App\Livewire\Concerns;

use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * « Supprimer » on the selected rows of a list (2026-12-05). Each row goes through the list's own delete method,
 * so the same permissions, refusals and stock / balance corrections apply as for a single delete.
 */
trait DeletesSelection
{
    public function deleteSelection(array $ids): void
    {
        $method = method_exists($this, 'delete') ? 'delete' : 'supprimer';
        $ids = array_slice(array_unique(array_filter(array_map('intval', $ids))), 0, 500);
        rsort($ids);                          // newest first: what was made from an older row goes before it
        $done = $kept = 0;
        $why = null;

        foreach ($ids as $id) {
            session()->forget(['success', 'error']);
            try {
                $this->{$method}($id);
            } catch (ModelNotFoundException) {
                continue;
            }
            if (session()->has('error')) {
                $kept++;
                $why = session('error');
            } else {
                $done++;
            }
        }

        session()->forget(['success', 'error']);
        if ($kept) {
            session()->flash('error', ($done ? $done.' supprimé(s). ' : '').$kept.' non supprimé(s) : '.$why);
        } elseif ($done) {
            session()->flash('success', $done.' élément(s) supprimé(s).');
        }
    }
}
