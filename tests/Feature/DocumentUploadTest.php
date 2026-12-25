<?php

namespace Tests\Feature;

use App\Livewire\DocumentsExternes\Index;
use App\Models\DocumentExterne;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** « Documents externes » files are public on our own address: a page or a script must never get in. */
class DocumentUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    public function test_a_file_a_browser_could_run_is_refused(): void
    {
        foreach (['page.html' => 'text/html', 'image.svg' => 'image/svg+xml', 'code.php' => 'text/x-php', 'feed.xml' => 'text/xml'] as $name => $mime) {
            Livewire::test(Index::class)
                ->set('title', 'Essai')
                ->set('file', UploadedFile::fake()->create($name, 1, $mime))
                ->call('save')
                ->assertHasErrors('file');
        }

        $this->assertSame(0, DocumentExterne::withoutGlobalScopes()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_usual_documents_are_accepted(): void
    {
        foreach (['scan.pdf' => 'application/pdf', 'photo.jpg' => 'image/jpeg', 'tarif.xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'liste.csv' => 'text/csv'] as $name => $mime) {
            Livewire::test(Index::class)
                ->set('title', $name)
                ->set('file', UploadedFile::fake()->create($name, 1, $mime))
                ->call('save')
                ->assertHasNoErrors();
        }

        $this->assertSame(4, DocumentExterne::withoutGlobalScopes()->count());
        $this->assertCount(4, Storage::disk('public')->allFiles());
    }
}
