<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductPhotoPaletteTest extends TestCase
{
    public function test_une_photo_png_a_palette_est_enregistree_en_webp(): void
    {
        Storage::fake('public');
        foreach ([[200, 100], [1200, 800]] as [$w, $h]) {
            $img = imagecreate($w, $h);
            imagecolorallocate($img, 255, 255, 255);
            imageline($img, 0, 0, $w - 1, $h - 1, imagecolorallocate($img, 0, 0, 0));
            $tmp = tempnam(sys_get_temp_dir(), 'pal');
            imagepng($img, $tmp);

            $path = Product::storeImage($tmp, 1);
            unlink($tmp);

            Storage::disk('public')->assertExists($path);
            $this->assertSame('WEBP', substr(Storage::disk('public')->get($path), 8, 4));
        }
    }
}
