<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * « Entrer dans son compte » (2026-12-05): the superadmin uses Stokito as one of a client's users, with a red bar on
 * every page. The superadmin id stays in the server session; start and end are written to the log. The client's
 * password, remember-me sessions and « Dernière visite » are left alone, and the profile page is closed.
 */
class Impersonation
{
    public const KEY = 'impersonator_id';

    public static function active(): bool
    {
        return session()->has(self::KEY) && auth()->check() && ! auth()->user()->isSuperAdmin();
    }

    /** the superadmin behind this session, whether in their own account or in a client's */
    public static function admin(): ?User
    {
        $u = auth()->user();
        if ($u?->isSuperAdmin()) {
            return $u;
        }
        $a = self::active() ? User::find(session(self::KEY)) : null;

        return $a?->isSuperAdmin() ? $a : null;
    }

    /** the account opened for a company: the first active administrator */
    public static function userOf(int $projectId): ?User
    {
        return User::where('project_id', $projectId)->where('is_demo', false)->where('is_superadmin', false)
            ->orderByRaw("role = 'admin' desc")->orderByRaw("status = 'inactive'")->orderBy('id')->first();
    }

    public static function start(User $target): void
    {
        $admin = auth()->user();
        abort_unless($admin?->isSuperAdmin() && ! $target->isSuperAdmin() && ! $target->is_demo && $target->project_id, 403);
        Log::info('superadmin.entrer', ['par' => $admin->id, 'user' => $target->id, 'projet' => $target->project_id]);
        Auth::guard('web')->login($target);
        session()->forget('copilot.thread');
        session()->put(self::KEY, $admin->id);
    }

    /** back to the superadmin account; returns the company that was opened */
    public static function stop(): ?int
    {
        $client = auth()->user();
        $admin = User::find(session()->pull(self::KEY));
        abort_unless($admin && $admin->isSuperAdmin(), 403);
        Auth::guard('web')->login($admin);
        session()->forget('copilot.thread');
        Log::info('superadmin.sortir', ['par' => $admin->id, 'user' => $client?->id, 'projet' => $client?->project_id]);

        return $client?->project_id;
    }
}
