<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Mention printed on French documents under the VAT franchise. Since 2026-09-01 the rule lives in the CIBS (art. L. 223-3,
 * wording from impots.gouv.fr); « art. 293 B du CGI » is tolerated until 2027-12-31.
 * A document created before Stokito switched keeps the wording it was issued with, so a reprint matches the client's copy.
 */
final class MentionFranchise
{
    public const DEPUIS = '2026-12-09 19:14:16';   // UTC, written at publication

    public const ACTUELLE = 'TVA non applicable, article L. 223-3 du Code des impositions sur les biens et services (CIBS)';

    public const ANCIENNE = 'TVA non applicable, art. 293 B du CGI';

    public static function pour(?\DateTimeInterface $creeLe = null): string
    {
        return $creeLe && $creeLe < Carbon::parse(self::DEPUIS) ? self::ANCIENNE : self::ACTUELLE;
    }
}
