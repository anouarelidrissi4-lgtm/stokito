<?php

namespace Tests\Feature;

use App\Support\PdfText;
use Tests\TestCase;

/** Arabic names in the PDFs (2026-12-24). */
class PdfTextTest extends TestCase
{
    public function test_latin_text_is_only_escaped(): void
    {
        $this->assertSame('Ayo &lt;b&gt; 1kg', (string) PdfText::html('Ayo <b> 1kg'));
    }

    public function test_arabic_letters_are_joined_and_reversed(): void
    {
        // « زيت » = zay + ya + ta; printed left to right: ta (final), ya (initial), zay (isolated)
        $html = (string) PdfText::html('زيت');
        $this->assertStringContainsString('DejaVu Sans', $html);
        $text = strip_tags($html);
        $this->assertSame(1, preg_match('/^[\x{FE70}-\x{FEFF}]+$/u', $text));   // no plain Arabic letter left
        $this->assertSame([0xFE96, 0xFEF3, 0xFEAF], array_map('mb_ord', mb_str_split($text)));   // ta final, ya initial (zay does not join forward), zay isolated
    }

    public function test_lam_alef_makes_a_ligature(): void
    {
        $this->assertSame([0xFEFB], array_map('mb_ord', mb_str_split(PdfText::shape('لا'))));
        // after a joining letter (ba) the ligature takes its final form
        $this->assertSame([0xFE91, 0xFEFC], array_map('mb_ord', mb_str_split(PdfText::shape('بلا'))));
    }

    public function test_latin_and_digits_inside_arabic_keep_their_order(): void
    {
        $text = strip_tags((string) PdfText::html('زيت 5L'));
        $this->assertStringContainsString('5L', $text);
        $this->assertStringStartsWith(' 5L', $text);   // Arabic paragraph: the Latin piece is printed on the left of the Arabic word
    }

    public function test_mixed_line_starting_in_latin_keeps_latin_first(): void
    {
        $text = strip_tags((string) PdfText::html('Ayo زيت'));
        $this->assertStringStartsWith('Ayo ', $text);
    }

    public function test_empty_and_null(): void
    {
        $this->assertSame('', (string) PdfText::html(null));
    }
}
