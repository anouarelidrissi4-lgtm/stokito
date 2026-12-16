<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\ActivationRappel;
use App\Support\MailRetry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Sends ONE reminder email to a self sign-up, 24 to 72 h after it, if the company still has no quote and no invoice of its own.
 * Accounts created by the superadmin, demo accounts and phone-only accounts (no email) are skipped.
 */
class OnboardingRappel extends Command
{
    protected $signature = 'onboarding:rappel {--dry : list who would receive it, send nothing}';

    protected $description = 'One activation reminder for sign-ups that created nothing yet';

    public function handle(): int
    {
        $sent = 0;

        $users = User::withoutGlobalScopes()
            ->whereNull('onboarding_reminded_at')
            ->whereNotNull('email')->where('email', '!=', '')
            ->where('role', 'admin')->where('is_demo', false)->where('is_superadmin', false)
            ->whereNotNull('project_id')
            ->whereBetween('created_at', [now()->subHours(72), now()->subHours(24)])
            ->get();

        foreach ($users as $u) {
            $source = DB::table('projects')->where('id', $u->project_id)->value('signup_source');
            if ($source !== 'self' || $this->aDejaTravaille((int) $u->project_id)) {
                continue;
            }

            $this->line(($this->option('dry') ? '[dry] ' : '').'rappel → user '.$u->id);
            if ($this->option('dry')) {
                continue;
            }
            // marked first: a mail failure must never make the same person receive it twice
            $u->forceFill(['onboarding_reminded_at' => now()])->save();
            try {
                MailRetry::run(fn () => $u->notify(new ActivationRappel));
                $sent++;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $this->info("rappels envoyés : {$sent}");

        return self::SUCCESS;
    }

    /** Own quote or own invoice (examples do not count). */
    private function aDejaTravaille(int $projectId): bool
    {
        $real = fn (string $table) => DB::table($table)->where('project_id', $projectId)
            ->when(\Illuminate\Support\Facades\Schema::hasColumn($table, 'is_example'), fn ($q) => $q->where('is_example', false))
            ->when(\Illuminate\Support\Facades\Schema::hasColumn($table, 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
            ->exists();

        return $real('devis') || $real('factures');
    }
}
