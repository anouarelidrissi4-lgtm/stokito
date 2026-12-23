<?php

namespace Tests\Feature;

use App\Support\Fmt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** A whole quantity is shown without « ,00 » (2026-12-23). */
class QtyIntegerFormatTest extends TestCase
{
    use RefreshDatabase;

    public function test_whole_quantities_lose_the_zero_decimals_and_others_keep_them(): void
    {
        $u = $this->companyUser('MA');
        $this->assertSame('52', Fmt::qty(52));
        $this->assertSame('52', Fmt::qty('52.00'));
        $this->assertSame('0', Fmt::qty(0));
        $this->assertSame('1,50', Fmt::qty(1.5));
        $this->assertSame('0,25', Fmt::qty(0.25));
        $this->assertSame('1'."\u{00A0}".'250', Fmt::qty(1250));
        $this->assertSame('2', Fmt::qty(1.999)); // rounds to 2,00 -> whole
    }

    public function test_a_company_set_to_three_decimals_keeps_real_fractions(): void
    {
        $u = $this->companyUser('MA');
        \App\Models\Societe::current()->forceFill(['qty_decimals' => 3])->save();
        $this->assertSame('2,500', Fmt::qty(2.5));
        $this->assertSame('3', Fmt::qty(3));
    }

    public function test_a_company_set_to_zero_decimals_is_unchanged(): void
    {
        $u = $this->companyUser('MA');
        \App\Models\Societe::current()->forceFill(['qty_decimals' => 0])->save();
        $this->assertSame('52', Fmt::qty(52));
        $this->assertSame('2', Fmt::qty(1.6));
    }
}
