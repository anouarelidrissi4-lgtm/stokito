<?php

namespace Tests\Feature;

use App\Livewire\Products\Index;
use App\Support\ProductColumns;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Products list: photo column and « Avec photo / Sans photo » filter (2026-12-25). */
class ProductPhotoColumnTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_company_without_photos_sees_no_photo_column(): void
    {
        $u = $this->companyUser('MA');
        $this->product('A1');
        $this->assertNotContains('photo', array_column(ProductColumns::for($u), 'key'));
        Livewire::test(Index::class)->assertDontSee('Sans photo')->assertDontSee('Ajouter une photo');
    }

    public function test_the_thumbnail_shows_and_the_filter_splits_the_list(): void
    {
        $this->companyUser('MA');
        $this->product('A1')->update(['image_path' => 'products/9/abc.webp']);
        $this->product('A2');

        Livewire::test(Index::class)
            ->assertSee('storage/products/9/abc.webp')->assertSee('Agrandir la photo')->assertSeeHtml('title="Ajouter une photo"')
            ->assertSee('Produit A1')->assertSee('Produit A2')
            ->set('photoFilter', 'avec')->assertSee('Produit A1')->assertDontSee('Produit A2')->assertSee('1 produit(s)')
            ->set('photoFilter', 'sans')->assertSee('Produit A2')->assertDontSee('Produit A1')
            ->set('photoFilter', '')->assertSee('2 produit(s)');

        $this->get(route('products.print', ['photo' => 'sans', 'cols' => 'photo,ref,name']))->assertOk()
            ->assertSee('Produit A2')->assertDontSee('Produit A1')->assertDontSee('abc.webp');
    }

    public function test_the_photo_comes_first_for_a_choice_saved_before_and_can_be_hidden(): void
    {
        $u = $this->companyUser('MA');
        $this->product('A1')->update(['image_path' => 'products/9/abc.webp']);
        $u->forceFill(['ui_prefs' => ['products_columns' => [['key' => 'name', 'visible' => true], ['key' => 'ref', 'visible' => false]]]])->save();
        $cols = ProductColumns::for($u->fresh());
        $this->assertSame(['photo', 'name', 'ref'], array_slice(array_column($cols, 'key'), 0, 3));
        $this->assertTrue($cols[0]['visible']);

        Livewire::test(Index::class)->call('saveColumns', [['key' => 'name', 'visible' => true], ['key' => 'photo', 'visible' => false]])->assertDontSee('abc.webp');
        $this->assertSame(['name', 'photo'], array_slice(array_column(ProductColumns::for($u->fresh()), 'key'), 0, 2));
    }

    public function test_the_new_texts_exist_in_arabic(): void
    {
        foreach (['Photo', 'Photo : tous', 'Avec photo', 'Sans photo', 'Filtrer par photo', 'Agrandir la photo', 'Ajouter une photo'] as $t) {
            $this->assertNotNull(\App\Support\ArabicUi::lookup($t), $t);
        }
    }
}
