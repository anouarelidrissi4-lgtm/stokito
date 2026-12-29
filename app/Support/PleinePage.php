<?php

namespace App\Support;

use Illuminate\View\View;

/**
 * An A5 document fills its sheet (2026-12-29): it is laid out once to measure the room left under it, then the items
 * table is stretched by that much, so the totals and signatures sit at the bottom. A document that spills to a new
 * page with its signatures only is tightened first.
 */
class PleinePage
{
    /** bottom margin of the page in pdf._head (@page), in px */
    private const BAS = 96;

    /** padding and borders of the stretched row, and a little air, in px */
    private const MARGE = 18;

    public function compose(View $view): void
    {
        $data = $view->getData();
        // « à encadrés » documents have their own layout; a5Mesure is the measuring pass itself, a5Vide is already measured
        if (isset($data['a5Mesure']) || isset($data['a5Vide']) || ($data['societe'] ?? null)?->usesCadres($data['title'] ?? '')) {
            return;
        }
        $m = self::mesurer($view->name(), $data, false);
        $serre = false;
        if ($m && $m['pages'] > 1 && $m['lignes'] < $m['fin']) {
            $s = self::mesurer($view->name(), $data, true);
            if ($s && $s['pages'] < $m['pages']) {
                [$m, $serre] = [$s, true];
            }
        }
        $vide = $m && $m['lignes'] === $m['fin'] ? (int) floor($m['libre']) - self::MARGE : 0;
        $view->with(['a5Serre' => $serre, 'a5Vide' => max(0, $vide)]);
    }

    /** @return array{pages:int,lignes:int,fin:int,libre:float}|null page of the last line and of the end, free px under the end */
    private static function mesurer(string $vue, array $data, bool $serre): ?array
    {
        $pdf = app('dompdf.wrapper')->loadHTML(view($vue, ['a5Mesure' => true, 'a5Serre' => $serre] + $data)->render());
        $dompdf = $pdf->getDomPDF();
        $r = ['lignes' => 1, 'fin' => 0, 'y' => null];
        $dompdf->setCallbacks([['event' => 'end_frame', 'f' => function ($frame, $canvas) use (&$r) {
            $node = $frame->get_node();
            $id = $node instanceof \DOMElement ? $node->getAttribute('id') : '';
            if ($id === 'derniere-ligne') {
                $r['lignes'] = $canvas->get_page_number();
            }
            if ($id === 'fin-doc') {
                $r['fin'] = $canvas->get_page_number();
                $r['y'] = $frame->get_padding_box()[1];
            }
        }]]);
        $pdf->render();
        if ($r['y'] === null) {
            return null;
        }
        $canvas = $dompdf->getCanvas();
        $dpi = $dompdf->getOptions()->getDpi();

        return ['pages' => $canvas->get_page_count(), 'lignes' => $r['lignes'], 'fin' => $r['fin'],
            'libre' => ($canvas->get_height() - self::BAS * 72 / $dpi - $r['y']) * $dpi / 72];
    }
}
