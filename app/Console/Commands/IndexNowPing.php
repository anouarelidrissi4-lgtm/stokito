<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Tells the IndexNow search engines (Bing, Yandex…) which public pages are new or changed (2026-11-29). Reads the two
 * sitemaps; without --all only the pages dated in the last 8 days are sent (it runs weekly).
 */
class IndexNowPing extends Command
{
    public const KEY = '6e81f7cf424e640a11c81b5831d3b3f8';

    protected $signature = 'seo:indexnow {--all : send every page of the sitemaps} {--dry : only list}';

    protected $description = 'Notify IndexNow of new or changed public pages';

    public function handle(): int
    {
        $base = rtrim((string) config('app.url'), '/');
        $urls = [];
        foreach (['/sitemap.xml', '/blog-sitemap.xml'] as $map) {
            $xml = @simplexml_load_string(Http::timeout(30)->get($base.$map)->body());
            foreach ($xml ? $xml->url : [] as $u) {
                $recent = (string) $u->lastmod !== '' && strtotime((string) $u->lastmod) >= now()->subDays(8)->startOfDay()->timestamp;
                if ($this->option('all') || $recent) {
                    $urls[(string) $u->loc] = true;
                }
            }
        }
        $urls = array_keys($urls);
        if (! $urls) {
            $this->line('nothing new');

            return self::SUCCESS;
        }
        if ($this->option('dry')) {
            $this->line(implode("\n", $urls));

            return self::SUCCESS;
        }
        $r = Http::timeout(30)->asJson()->post('https://api.indexnow.org/indexnow', [
            'host' => parse_url($base, PHP_URL_HOST),
            'key' => self::KEY,
            'keyLocation' => $base.'/'.self::KEY.'.txt',
            'urlList' => $urls,
        ]);
        $this->line('IndexNow: HTTP '.$r->status().' for '.count($urls).' page(s)');

        return $r->successful() ? self::SUCCESS : self::FAILURE;
    }
}
