<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Every public page must describe Stokito as one single entity in its JSON-LD. */
class EntitySchemaTest extends TestCase
{
    use RefreshDatabase;

    private const ORG = 'https://stokito.com/#org';

    private const SOFTWARE = 'https://stokito.com/#software';

    public function test_every_page_points_to_the_same_stokito_entity(): void
    {
        BlogPost::create([
            'title' => 'Article test', 'slug' => 'article-test', 'description' => 'Test', 'content' => 'Texte',
            'author' => 'Stokito', 'status' => 'published', 'published_at' => now()->subDay(),
        ]);

        preg_match_all('#<loc>(.*?)</loc>#', $this->get(route('sitemap.blog'))->getContent(), $m);
        $this->assertGreaterThan(20, count($m[1]));

        $seen = ['Organization' => 0, 'SoftwareApplication' => 0];
        foreach ($m[1] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $blocks);
            foreach ($blocks[1] as $block) {
                $data = json_decode(trim($block), true);
                $this->assertNotNull($data, "invalid JSON-LD on $url");
                $this->walk($data, $url, $seen);
            }
        }

        $this->assertGreaterThan(20, $seen['Organization']);
        $this->assertGreaterThanOrEqual(9, $seen['SoftwareApplication']);
    }

    private function walk(array $node, string $url, array &$seen): void
    {
        $type = $node['@type'] ?? null;
        if ($type === 'Organization' && ($node['name'] ?? '') === 'Stokito') {
            $this->assertSame(self::ORG, $node['@id'] ?? null, "Organization without @id on $url");
            $seen['Organization']++;
        }
        if ($type === 'SoftwareApplication' && ($node['name'] ?? '') === 'Stokito') {
            $this->assertSame(self::SOFTWARE, $node['@id'] ?? null, "SoftwareApplication without @id on $url");
            $seen['SoftwareApplication']++;
        }
        foreach ($node as $child) {
            if (is_array($child)) {
                $this->walk($child, $url, $seen);
            }
        }
    }
}
