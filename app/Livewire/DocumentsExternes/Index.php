<?php
namespace App\Livewire\DocumentsExternes;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\DocumentExterne;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

class Index extends Component
{
    use \App\Livewire\Concerns\DeletesSelection;

    use WithFileUploads, \App\Livewire\Concerns\ScrollsList, RequiresPermission;

    public bool $showModal = false;

    public function mount()
    {
        $this->requirePermission('documents_externes');
    }

    #[Validate('required|string|max:255')]
    public $title = '';

    /** The file is served from our own address, so only types a browser cannot run as a page (2026-12-25). */
    public const TYPES = 'jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,odt,ods,csv,txt';

    #[Validate('required|file|mimes:'.self::TYPES.'|max:10240', message: [
        'file.mimes' => 'Envoyez un PDF, une photo (JPG, PNG), un fichier Word ou Excel.',
        'file.max' => 'Fichier trop lourd (10 Mo maximum).',
    ])]
    public $file;

    public $notes = '';

    public function create()
    {
        $this->reset(['title', 'file', 'notes']);
        $this->showModal = true;
    }

    public function save()
    {
        $this->validate();

        $path = $this->file->store('documents', 'public');

        DocumentExterne::create([
            'title' => $this->title,
            'file_path' => $path,
            'uploaded_by' => auth()->id(),
            'notes' => $this->notes,
        ]);

        $this->showModal = false;
        session()->flash('success', 'Document televerse.');
    }

    public function delete($id)
    {
        $doc = DocumentExterne::findOrFail($id);
        \Illuminate\Support\Facades\Storage::disk('public')->delete($doc->file_path);
        $doc->delete();
        session()->flash('success', 'Document supprimé.');
    }

    public function render()
    {
        return view('livewire.documents-externes.index', [
            'documents' => DocumentExterne::with('uploader')->latest()->paginate(...$this->scrollPage()),
        ])->layout('layouts.app');
    }
}
