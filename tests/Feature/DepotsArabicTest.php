<?php

namespace Tests\Feature;

use App\Livewire\Products\Index;
use App\Livewire\Societe\Edit as SocieteEdit;
use App\Models\Societe;
use App\Support\ArabicUi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** The Dépôts screens are fully translated in the Arabic interface (2026-12-22). */
class DepotsArabicTest extends TestCase
{
    use RefreshDatabase;

    public function test_societe_section_is_arabic(): void
    {
        $this->companyUser();
        $html = ArabicUi::html(Livewire::test(SocieteEdit::class)->html());
        $this->assertStringContainsString('المستودعات (أماكن التخزين)', $html);
        $this->assertStringContainsString('لديك مخزون واحد لكن عدة مستودعات', $html);
        $this->assertStringContainsString('30 مستودعاً كحد أقصى', $html);
        $this->assertStringContainsString('placeholder="مثال : المستودع 1، المستودع 2"', $html);
        $this->assertStringNotContainsString('Vous avez un seul stock', $html);
    }

    public function test_product_screens_are_arabic(): void
    {
        $this->companyUser();
        Societe::current()->update(['depots' => ['Dépôt 1']]);
        Societe::flushCurrent();
        $html = ArabicUi::html(Livewire::test(Index::class)->call('create')->html());
        $this->assertStringContainsString('كل المستودعات', $html);
        $this->assertStringContainsString('بدون مستودع', $html);
        $this->assertStringContainsString('>مستودع المنتج</label>', $html);
        $this->assertStringContainsString('— لا شيء —', $html);
        $this->assertStringContainsString('aria-label="تصفية حسب المستودع"', $html);
        $this->assertStringNotContainsString('>Dépôt du produit<', $html);
        $this->assertStringContainsString('Dépôt 1', $html);   // the company's own depot names stay as typed

        $this->assertSame('مستودعات أُضيفت إلى قائمتك : A, B', ArabicUi::lookup('Dépôts ajoutés à votre liste : A, B'));
        app()->setLocale('ar');
        $this->assertStringContainsString('لم تتم إضافة المستودع', __('Ligne :n : dépôt non ajouté (30 dépôts au maximum)', ['n' => 3]));
    }
}
