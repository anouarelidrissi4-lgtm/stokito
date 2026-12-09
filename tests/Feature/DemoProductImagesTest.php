<?php

namespace Tests\Feature;

use App\Console\Commands\DemoReset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Console\Input\ArrayInput;
use Tests\TestCase;

/** The demo till shows a picture on every product (2026-12-09). */
class DemoProductImagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_demo_product_has_a_picture_that_exists(): void
    {
        Storage::fake('public');
        $this->companyUser('FR', [], ['is_demo' => true]);
        \App\Models\Societe::flushCurrent();
        $cmd = new DemoReset();
        $cmd->setLaravel($this->app);
        $cmd->setInput(new ArrayInput(['--country' => 'FR'], $cmd->getDefinition()));
        (new \ReflectionMethod($cmd, 'seed'))->invoke($cmd);

        $rows = DB::table('products')->where('is_demo', true)->get(['reference', 'image_path']);
        $this->assertCount(20, $rows);
        foreach ($rows as $r) {
            $this->assertNotNull($r->image_path, $r->reference.' has no picture');
            Storage::disk('public')->assertExists($r->image_path);
        }
    }
}
