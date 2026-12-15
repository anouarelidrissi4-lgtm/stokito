<?php

namespace App\Livewire\Concerns;

use App\Support\PartyImport;
use App\Support\PartySheet;
use Livewire\WithFileUploads;

/**
 * « Importer Excel » of the customers and suppliers lists (2026-12-15). The component gives partyKind() ('client' | 'fournisseur')
 * and partyQuery() (what its list shows).
 */
trait ImportsParties
{
    use WithFileUploads;

    public bool $showImportModal = false;

    public $importFile = null;

    public ?array $importReport = null;

    public function openImport(): void
    {
        $this->importFile = null;
        $this->importReport = null;
        $this->showImportModal = true;
    }

    public function importExcel(): void
    {
        $this->validate(['importFile' => 'required|file|max:5120|mimes:xlsx,ods,csv,txt'], [], ['importFile' => 'fichier']);
        $ext = strtolower($this->importFile->getClientOriginalExtension() ?: $this->importFile->extension());
        try {
            $sheet = PartySheet::read($this->importFile->getRealPath(), $ext, $this->partyKind());
        } catch (\Throwable $e) {
            report($e);
            $this->addError('importFile', 'Fichier illisible. Enregistrez-le au format Excel (.xlsx) puis réessayez.');

            return;
        }
        $res = PartyImport::run($this->partyKind(), $sheet['rows']);
        $this->importReport = $res + ['unknown' => $sheet['unknown'], 'empty' => ! $sheet['rows']];
        $this->importFile = null;
        if ($res['created'] || $res['updated']) {
            session()->flash('success', $res['created'].' créé(s), '.$res['updated'].' mis à jour.');
        }
    }

    /** the list as an Excel file: it can be corrected and imported again */
    public function exportExcel()
    {
        abort_unless(auth()->user()->hasPermission('telecharger'), 403, \App\Http\Middleware\ProtegeTelechargements::REFUS);

        return $this->download(PartySheet::export($this->partyKind(), $this->partyQuery()->orderBy('name')->get()), ($this->partyKind() === 'client' ? 'clients-' : 'fournisseurs-').now()->format('Y-m-d').'.xlsx');
    }

    /** blank model with one example line */
    public function modele()
    {
        return $this->download(PartySheet::export($this->partyKind(), null), 'modele-'.($this->partyKind() === 'client' ? 'clients' : 'fournisseurs').'.xlsx');
    }

    private function download(string $path, string $name)
    {
        return response()->download($path, $name, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
    }
}
