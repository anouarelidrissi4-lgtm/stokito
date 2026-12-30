<?php

namespace App\Livewire\Concerns;

use App\Models\Client;

/** The client stays compulsory on a sales document, unless « Sans client » is ticked (a passing customer). */
trait OptionSansClient
{
    public bool $sans_client = false;

    // Livewire runs mount<TraitName> after the form's own mount(): an existing or converted document may
    // already be « sans client ». The trait must not be named SansClient, or updatedSansClient() below
    // would become a trait hook and empty the client on every change of the form.
    public function mountOptionSansClient(): void
    {
        $this->sans_client = $this->client_id && Client::find($this->client_id)?->name === Client::COMPTOIR;
    }

    public function updatedSansClient(): void
    {
        $this->client_id = '';
        $this->resetValidation('client_id');
    }
}
