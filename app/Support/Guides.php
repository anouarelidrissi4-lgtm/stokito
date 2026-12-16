<?php

namespace App\Support;

/**
 * User guide PDFs per country (2026-12-16). Morocco keeps its three booklets (fr / ar / en, Moroccan content);
 * every other country gets the French guide written without anything about Morocco.
 */
class Guides
{
    public const FRANCE = '/docs/guide-stokito-fr-france.pdf';

    public static function morocco(): bool
    {
        return Plans::currency() === 'MAD';
    }

    /**
     * Which country the page is written for (2026-12-16): the signed-in company's country; otherwise ?pays=ma|fr
     * (kept in the session; /fr and /ma set it), the Moroccan pages, the Arabic interface, then the visitor's IP.
     */
    public static function visitorMorocco(): bool
    {
        if (auth()->check()) {
            return self::morocco();
        }
        $q = strtolower((string) request()->query('pays'));
        if (in_array($q, ['ma', 'fr'], true) && request()->hasSession()) {
            session(['pays' => $q]);
        }
        $p = request()->hasSession() ? session('pays') : null;
        if ($p === 'ma' || $p === 'fr') {
            return $p === 'ma';
        }
        if (request()->routeIs('maroc', 'seo.*maroc*') || app()->getLocale() === 'ar') {
            return true;
        }

        return Geo::isMorocco(request()->ip());
    }

    /** @return list<array{href:string,label:string,rtl:bool}> */
    public static function links(): array
    {
        if (! self::morocco()) {
            return [['href' => self::FRANCE, 'label' => 'Français (PDF)', 'rtl' => false]];
        }

        return [
            ['href' => '/docs/guide-stokito-fr.pdf', 'label' => 'Français (PDF)', 'rtl' => false],
            ['href' => '/docs/guide-stokito-ar.pdf', 'label' => 'العربية (PDF)', 'rtl' => true],
            ['href' => '/docs/guide-stokito-en.pdf', 'label' => 'English (PDF)', 'rtl' => false],
        ];
    }

    /** the one link of the side menu: the guide in the interface language (Morocco), the French one elsewhere */
    public static function menuHref(): string
    {
        if (! self::morocco()) {
            return self::FRANCE;
        }
        $l = app()->getLocale();

        return '/docs/guide-stokito-'.(in_array($l, ['ar', 'en'], true) ? $l : 'fr').'.pdf';
    }
}
