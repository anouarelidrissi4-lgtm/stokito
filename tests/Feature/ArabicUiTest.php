<?php

namespace Tests\Feature;

use App\Support\ArabicUi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Arabic interface (2026-12-20): French texts left in the screens are replaced when the locale is "ar". */
class ArabicUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_text_nodes_and_attributes_are_translated_but_not_values_or_scripts(): void
    {
        $html = '<div><h3>Total d\'achat</h3><button title="Supprimer ce produit ?">Supprimer</button>'
            .'<input type="text" name="q" value="Supprimer" placeholder="Rechercher...">'
            .'<script>var t = "Supprimer";</script><textarea>Supprimer</textarea>'
            .'<p>+ Ajouter un produit</p><span>Fer rond à béton</span></div>';
        $out = ArabicUi::html($html);

        $this->assertStringContainsString('<h3>إجمالي الشراء</h3>', $out);
        $this->assertStringContainsString('title="حذف هذا المنتج؟"', $out);
        $this->assertStringContainsString('>حذف</button>', $out);
        $this->assertStringContainsString('value="Supprimer"', $out);          // a form value is never changed
        $this->assertStringContainsString('var t = "Supprimer";', $out);       // scripts untouched
        $this->assertStringContainsString('<textarea>Supprimer</textarea>', $out);
        $this->assertStringContainsString('placeholder="بحث..."', $out);
        $this->assertStringContainsString('+ إضافة منتج', $out);
        $this->assertStringContainsString('Fer rond à béton', $out);          // user data stays as typed
    }

    public function test_counts_dates_and_labels(): void
    {
        $this->assertStringStartsWith('3 منتج', ArabicUi::lookup('3 produit(s)'));
        $this->assertSame('نونبر 2026', ArabicUi::lookup('Novembre 2026'));
        $this->assertSame('للتحصيل (9)', ArabicUi::lookup('À encaisser (9)'));
        $this->assertSame('300 قضيب', ArabicUi::lookup('300 barre'));
        // a count pattern must not eat a sentence ("Scanner un produit" is not "<n> produit")
        $this->assertSame('مسح منتج', ArabicUi::lookup('Scanner un produit'));
        $this->assertNull(ArabicUi::lookup('Supprimer cette chose étrange'));
    }

    public function test_livewire_update_translates_only_the_html(): void
    {
        $json = json_encode(['components' => [['snapshot' => '{"data":{"q":"Supprimer"}}', 'effects' => ['html' => '<div><button>Annuler</button></div>']]]]);
        $out = json_decode(ArabicUi::livewireJson($json), true);
        $this->assertSame('<div><button>إلغاء</button></div>', $out['components'][0]['effects']['html']);
        $this->assertSame('{"data":{"q":"Supprimer"}}', $out['components'][0]['snapshot']);
    }

    public function test_notifications_and_validation_messages_are_arabic(): void
    {
        $json = json_encode(['components' => [['snapshot' => '{}', 'effects' => ['html' => '<div></div>',
            'dispatches' => [['name' => 'stk-toast', 'params' => ['type' => 'success', 'message' => 'Enregistré avec succès.']]]]]]]);
        $out = json_decode(ArabicUi::livewireJson($json), true);
        $this->assertSame('تم الحفظ بنجاح.', $out['components'][0]['effects']['dispatches'][0]['params']['message']);
        $this->assertSame('success', $out['components'][0]['effects']['dispatches'][0]['params']['type']);
        // Arabic validation message with a French field name given by a component
        $this->assertSame('«التسمية» إلزامي.', ArabicUi::lookup('«désignation» إلزامي.'));
        $this->app->setLocale('ar');
        $this->assertStringContainsString('إلزامي', __('validation.required', ['attribute' => 'x']));
        // the layout's own script texts
        $this->assertStringContainsString("'تم حفظ كل شيء. يمكنك المتابعة.'", ArabicUi::html("<script>var m = 'Tout est enregistré. Vous pouvez continuer.';</script>"));
    }

    public function test_flash_message_of_the_previous_action_is_arabic(): void
    {
        $this->actingAs($this->companyUser('MA'));
        $html = $this->withSession(['locale' => 'ar', 'success' => 'Client enregistré.'])->get(route('clients.index'))->assertOk()->getContent();
        $this->assertStringContainsString('تم حفظ العميل.', $html);
    }

    public function test_products_page_in_arabic_and_unchanged_in_french(): void
    {
        $u = $this->companyUser('MA');
        $this->actingAs($u);
        $this->product('REF1');

        $fr = $this->withSession(['locale' => 'fr'])->get(route('products.index'))->assertOk()->getContent();
        $this->assertStringContainsString("Total d'achat", $fr);

        $ar = $this->withSession(['locale' => 'ar'])->get(route('products.index'))->assertOk()->getContent();
        $this->assertStringNotContainsString("Total d'achat", $ar);
        $this->assertStringContainsString('إجمالي الشراء', $ar);
        $this->assertStringContainsString('إجمالي الهامش', $ar);
        $this->assertStringContainsString('Produit REF1', $ar);                // the product's own name
    }

    public function test_dictionary_is_valid(): void
    {
        $d = ArabicUi::dict();
        $this->assertGreaterThan(2000, count($d['exact']));
        foreach (array_keys($d['patterns']) as $rx) {
            $this->assertNotFalse(@preg_match($rx, ''), 'bad pattern '.$rx);
        }
    }
}
