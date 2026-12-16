<?php

namespace App\Http\Controllers;

use App\Livewire\Caisse\Pos;
use App\Models\Societe;
use App\Support\CaisseHorsLigne;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Caisse hors ligne (2026-12-16): the page kept by the service worker, its catalogue and the sync of the sales. */
class CaisseHorsLigneController extends Controller
{
    public function page()
    {
        Pos::guard();
        $s = Societe::current();

        return response()->view('caisse.offline', ['cfg' => [
            'key' => CaisseHorsLigne::key(),
            'company' => (string) $s->name,
            'address' => trim((string) $s->address.($s->city && ! str_contains(mb_strtolower((string) $s->address), mb_strtolower($s->city)) ? ', '.$s->city : ''), ' ,'),
            'phone' => (string) $s->phone,
            'currency' => $s->currency ?: 'EUR',
            'decimals' => (int) ($s->price_decimals ?? 2),
            'user' => (string) auth()->user()->name,
            'catalogue' => route('caisse.offline.catalogue'),
            'sync' => route('caisse.offline.sync'),
            'pos' => route('caisse.pos'),
            'tickets' => route('caisse.tickets'),
            'login' => route('login'),
        ]])->header('Cache-Control', 'no-store');
    }

    public function catalogue(): JsonResponse
    {
        Pos::guard();

        return response()->json(CaisseHorsLigne::catalogue())->header('Cache-Control', 'no-store');
    }

    public function sync(Request $request): JsonResponse
    {
        Pos::guard();
        if ((string) $request->input('key') !== CaisseHorsLigne::key()) {
            return response()->json(['message' => 'Ces ventes ont été faites sur un autre compte Stokito : connectez-vous avec ce compte pour les envoyer.'], 409);
        }

        return response()->json(['results' => CaisseHorsLigne::sync((array) $request->input('tickets', []))]);
    }
}
