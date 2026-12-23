<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * One-time « Bienvenue, 15 jours offerts » pop-up on the dashboard (2026-12-22): shown once to the owner of a company
 * that is still in its free Premium trial. Marked as seen as soon as it is rendered (users.ui_prefs.trial_welcome_seen).
 */
class TrialWelcome
{
    /** accounts created before this day never get it (it was not there when they signed up) */
    public const SINCE = '2026-12-22 00:00:00';

    /** end date of the trial when the pop-up must show now, null otherwise (and then remembers it was shown) */
    public static function pending(): ?Carbon
    {
        $u = auth()->user();
        if (! $u || $u->is_demo || $u->is_superadmin || ! $u->project_id) {
            return null;
        }
        $prefs = (array) ($u->ui_prefs ?? []);
        if (! empty($prefs['trial_welcome_seen'])) {
            return null;
        }
        $p = $u->project;
        if (! $p || ! $p->plan_trial || $p->plan === 'free' || ! $p->plan_ends_at || $p->plan_ends_at->isPast()) {
            return null;
        }
        // the owner only: the first user of the company, created after the pop-up existed
        if ((int) \App\Models\User::withoutGlobalScopes()->where('project_id', $p->id)->min('id') !== (int) $u->id
            || ! $u->created_at || $u->created_at->lt(Carbon::parse(self::SINCE))) {
            return null;
        }
        $prefs['trial_welcome_seen'] = now()->toDateTimeString();
        $u->forceFill(['ui_prefs' => $prefs])->save();

        return $p->plan_ends_at;
    }
}
