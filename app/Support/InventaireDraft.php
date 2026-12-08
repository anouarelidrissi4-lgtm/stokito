<?php

namespace App\Support;

use App\Models\InventaireBrouillon;
use Illuminate\Support\Carbon;

/**
 * The stock count in progress: counted quantities, the system stock at the moment each one was typed
 * (to warn when a sale or a delivery moved it since) and the notes. One per user.
 * The demo account is shared by all visitors, so its draft stays in the visitor's session.
 */
class InventaireDraft
{
    private const SESSION = 'inventaire_brouillon';

    /** @return array{counted: array, seen: array, notes: string, at: Carbon}|null */
    public static function get(): ?array
    {
        $user = auth()->user();
        if ($user->is_demo) {
            $d = session(self::SESSION);
        } else {
            $row = InventaireBrouillon::where('user_id', $user->id)->first();
            $d = $row ? ['counted' => $row->counted, 'seen' => $row->seen, 'notes' => $row->notes, 'at' => $row->updated_at] : null;
        }
        if (! $d) {
            return null;
        }

        return ['counted' => $d['counted'] ?? [], 'seen' => $d['seen'] ?? [], 'notes' => (string) ($d['notes'] ?? ''), 'at' => Carbon::parse($d['at'])];
    }

    public static function put(array $counted, array $seen, string $notes): void
    {
        $user = auth()->user();
        if (! $counted && trim($notes) === '') {
            self::forget();

            return;
        }
        $seen = array_intersect_key($seen, $counted);
        if ($user->is_demo) {
            session()->put(self::SESSION, ['counted' => $counted, 'seen' => $seen, 'notes' => $notes, 'at' => now()->toIso8601String()]);
        } elseif ($user->project_id) {
            InventaireBrouillon::updateOrCreate(['user_id' => $user->id], ['counted' => $counted, 'seen' => $seen, 'notes' => $notes ?: null]);
        }
    }

    public static function forget(): void
    {
        $user = auth()->user();
        if ($user->is_demo) {
            session()->forget(self::SESSION);
        } else {
            InventaireBrouillon::where('user_id', $user->id)->delete();
        }
    }
}
