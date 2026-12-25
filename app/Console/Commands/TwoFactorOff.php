<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\TwoFactor;
use Illuminate\Console\Command;

/** Emergency door when the phone and the recovery codes are both lost: needs access to the server. */
class TwoFactorOff extends Command
{
    protected $signature = 'securite:2fa-off {email}';

    protected $description = 'Coupe le code de sécurité (2FA) d’un compte';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('Compte introuvable.');

            return self::FAILURE;
        }
        TwoFactor::disable($user);
        $this->info('Code de sécurité coupé pour '.$user->email.'.');

        return self::SUCCESS;
    }
}
