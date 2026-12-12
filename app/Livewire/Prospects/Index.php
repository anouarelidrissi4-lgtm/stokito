<?php

namespace App\Livewire\Prospects;

use App\Models\Prospect;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Superadmin « Prospects » (2026-12-08): paste names and numbers, write on WhatsApp, note who answered. */
class Index extends Component
{
    use \App\Livewire\Concerns\ScrollsList;

    #[Url]
    public string $search = '';

    #[Url]
    public string $statut = '';

    /** one trade section (« Bois », « Fer / Métal »…), empty = all */
    #[Url]
    public string $metier = '';

    public string $lignes = '';

    public string $ville = 'Tanger';

    public string $type = 'Droguerie';

    /** lines of the last paste that could not be read */
    public array $refusees = [];

    public function boot(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'statut', 'metier'])) {
            $this->resetPage();
        }
    }

    public function ajouter(): void
    {
        $this->validate(
            ['lignes' => 'required|string|max:20000', 'ville' => 'nullable|string|max:80', 'type' => 'nullable|string|max:60'],
            ['lignes.required' => 'Collez au moins un nom avec son numéro.']
        );
        $added = $doubles = 0;
        $bad = [];
        foreach (preg_split('/\R/u', $this->lignes) as $line) {
            if (trim($line) === '') {
                continue;
            }
            $read = Prospect::readLine($line);
            if (! $read) {
                $bad[] = trim($line);

                continue;
            }
            $p = Prospect::firstOrCreate(['wa' => $read['wa']], $read + ['ville' => trim($this->ville) ?: null, 'type' => trim($this->type) ?: null]);
            $p->wasRecentlyCreated ? $added++ : $doubles++;
        }
        // unreadable lines stay in the box to be corrected
        $this->refusees = $bad;
        $this->lignes = implode("\n", $bad);
        if ($added || $doubles) {
            session()->flash('success', $added.' ajouté(s)'.($doubles ? ', '.$doubles.' déjà dans la liste' : '').'.');
        }
        $this->resetPage();
    }

    public function changerStatut(int $id, string $statut): void
    {
        abort_unless(isset(Prospect::STATUTS[$statut]), 422);
        $p = Prospect::findOrFail($id);
        $p->update(['statut' => $statut, 'contacted_at' => $statut === 'a_contacter' ? null : ($p->contacted_at ?? now())]);
    }

    /** the WhatsApp button: the chat opens in the browser, the row is noted as sent */
    public function envoyer(int $id): void
    {
        if (Prospect::findOrFail($id)->statut === 'a_contacter') {
            $this->changerStatut($id, 'envoye');
        }
    }

    public function noter(int $id, string $note): void
    {
        Prospect::findOrFail($id)->update(['note' => mb_substr(trim($note), 0, 500) ?: null]);
    }

    public function courriel(int $id, string $email): void
    {
        $email = mb_strtolower(trim($email));
        if ($email !== '' && (mb_strlen($email) > 150 || ! filter_var($email, FILTER_VALIDATE_EMAIL))) {
            session()->flash('error', 'Email invalide.');

            return;
        }
        Prospect::findOrFail($id)->update(['email' => $email ?: null]);
    }

    public function supprimer(int $id): void
    {
        Prospect::findOrFail($id)->delete();
        session()->flash('success', 'Prospect supprimé.');
    }

    public function render()
    {
        $counts = Prospect::selectRaw('statut, count(*) as n')->groupBy('statut')->pluck('n', 'statut');
        $t = '%'.trim($this->search).'%';
        // a search made only of digits finds the number in any writing: 0671351522, +212 671 35 15 22, 212671351522, 7135...
        $digits = preg_match('/^[+\d\s.\-]+$/', trim($this->search)) ? ltrim(preg_replace('/\D/', '', $this->search), '0') : '';
        $rows = Prospect::query()
            ->when($this->statut !== '', fn ($q) => $q->where('statut', $this->statut))
            ->when($this->metier !== '', fn ($q) => $q->where('type', $this->metier))
            ->when(trim($this->search) !== '', function ($q) use ($t, $digits) {
                $q->where(function ($w) use ($t, $digits) {
                    $w->where('nom', 'like', $t)->orWhere('telephone', 'like', $t)->orWhere('email', 'like', $t)->orWhere('ville', 'like', $t)->orWhere('note', 'like', $t);
                    if (strlen($digits) >= 3) {
                        $w->orWhere('wa', 'like', '%'.$digits.'%');
                    }
                });
            })
            // shops not written to yet come first, then the others in the order they were added (2026-12-10)
            ->orderByRaw("CASE WHEN statut = 'a_contacter' OR statut IS NULL THEN 0 ELSE 1 END")->orderBy('id')->paginate(...$this->scrollPage());

        $metiers = Prospect::selectRaw('type, count(*) as n')->whereNotNull('type')->where('type', '!=', '')->groupBy('type')->orderByDesc('n')->pluck('n', 'type');

        return view('livewire.prospects.index', ['rows' => $rows, 'counts' => $counts, 'metiers' => $metiers])->layout('layouts.app');
    }
}
