<?php

namespace App\Livewire\Concerns;

use App\Models\AiScan;
use App\Models\Societe;
use App\Support\CompanyLookup;
use App\Support\Plans;

/** « Chercher dans l'annuaire » on the client / supplier form (Morocco, Premium). Needs $name, $ice, $address. */
trait LooksUpCompany
{
    public array $companyResults = [];

    public string $companyMsg = '';

    public function lookupCompany(): void
    {
        $this->companyResults = [];
        $this->companyMsg = '';
        if (! Plans::premium()) {
            $this->companyMsg = Plans::aiNotIncluded('La recherche d’entreprise');

            return;
        }
        $lookup = app(CompanyLookup::class);
        if (Societe::current()->country_code !== 'MA' || ! $lookup->isConfigured()) {
            return;
        }
        $q = trim($this->name);
        if (mb_strlen($q) < 3) {
            $this->companyMsg = 'Écrivez au moins 3 lettres du nom de l’entreprise.';

            return;
        }
        $today = AiScan::where('kind', 'entreprise')->where('user_id', auth()->id())->where('created_at', '>=', now()->startOfDay())->count();
        if ($today >= CompanyLookup::PER_DAY) {
            $this->companyMsg = 'Limite de '.CompanyLookup::PER_DAY.' recherches par jour atteinte. Remplissez à la main.';

            return;
        }
        $log = ['user_id' => auth()->id(), 'kind' => 'entreprise'];
        try {
            $res = $lookup->search($q);
        } catch (\Throwable $e) {
            AiScan::create($log + ['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 2000)]);
            $this->companyMsg = 'La recherche a échoué. Réessayez ou remplissez à la main.';

            return;
        }
        if (! $res['cached']) {
            AiScan::create($log + ['status' => 'ok', 'input_tokens' => $res['input_tokens'], 'output_tokens' => $res['output_tokens'],
                'cost_usd' => CompanyLookup::cost($res['input_tokens'], $res['output_tokens'], $res['searches'])]);
        }
        $this->companyResults = $res['results'];
        if (! $res['results']) {
            $this->companyMsg = 'Entreprise introuvable dans l’annuaire. Écrivez l’ICE à la main : sa clé de contrôle est vérifiée.';
        }
    }

    public function pickCompany(int $i): void
    {
        $c = $this->companyResults[$i] ?? null;
        if (! $c) {
            return;
        }
        $this->name = (string) $c['nom'];
        if (! empty($c['ice'])) {
            $this->ice = $c['ice'];
        }
        $this->rc = (string) ($c['rc'] ?? $this->rc);
        $this->forme_juridique = (string) ($c['forme_juridique'] ?? $this->forme_juridique);
        if ($addr = trim(implode(', ', array_filter([$c['adresse'] ?? null, $c['ville'] ?? null])))) {
            $this->address = $addr;
        }
        $this->companyResults = [];
        $this->companyMsg = 'Fiche remplie depuis l’annuaire : vérifiez avant d’enregistrer.';
    }
}
