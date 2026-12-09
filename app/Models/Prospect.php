<?php

namespace App\Models;

use App\Support\Relance;
use Illuminate\Database\Eloquent\Model;

/** A shop the owner writes to on WhatsApp (2026-12-08). Platform level: only the superadmin sees it. */
class Prospect extends Model
{
    public const STATUTS = [
        'a_contacter' => 'À contacter',
        'envoye' => 'Envoyé',
        'repondu' => 'A répondu',
        'interesse' => 'Intéressé',
        'inscrit' => 'Inscrit',
        'refus' => 'Pas intéressé',
    ];

    protected $fillable = ['nom', 'telephone', 'wa', 'email', 'ville', 'type', 'statut', 'note', 'contacted_at'];

    protected $casts = ['contacted_at' => 'datetime'];

    /** a Moroccan number (05, 06, 07, +212) or any number written with + */
    private const PHONE = '/(?<![\d+])(?:(?:\+212|00212|0)[\s.\-]*[5-7](?:[\s.\-]*\d){8}|\+\d(?:[\s.\-]*\d){7,14})(?!\d)/u';

    /** « Droguerie X 06 71 35 15 22 » (name before or after). Null unless the line holds exactly one number. */
    public static function readLine(string $line): ?array
    {
        $line = trim(preg_replace('/\p{Cf}/u', '', $line));
        $email = null;
        if (preg_match('/[\w.+\-]+@[\w\-]+(?:\.[\w\-]+)+/u', $line, $em)) {   // an email on the line is kept, not read as a name
            $email = mb_strtolower($em[0]);
            $line = trim(str_replace($em[0], ' ', $line));
        }
        if (preg_match_all(self::PHONE, $line, $m) !== 1) {
            return null;
        }
        $tel = trim($m[0][0]);
        $wa = Relance::phone($tel, 'MA');
        if (! $wa) {
            return null;
        }
        $nom = preg_replace('/^[\s\-–—,;:|·]+|[\s\-–—,;:|·]+$/u', '', str_replace($m[0][0], ' ', $line));
        $nom = preg_replace('/\s{2,}/u', ' ', $nom);

        return ['nom' => mb_substr($nom !== '' ? $nom : 'Sans nom', 0, 150), 'telephone' => $tel, 'wa' => $wa] + ($email ? ['email' => $email] : []);
    }

    public function message(): string
    {
        $found = $this->nom === 'Sans nom' ? 'L9it l-ma7al dyalek' : 'L9it '.$this->nom;

        return "Salam, ana Anouar mn Stokito. {$found} f Google Maps.
"
            ."Stokito kay-3awnek f stock, devis w factures, t-3ref ch7al credit 3nd kol client, w t-sayer l-khdma dyalek kamla ghir mn app wa7da. W fih bzzaf dyal l-7wayej mohimin.
"
            ."Kan9tare7 3lik tjerreb chher fabor, n9ad lik l-7sab dyalek.
"
            ."Ila 7tajiti ay mosa3ada, mer7ba.
"
            ."Site: https://stokito.com
"
            .'Ila ma mhtemch, golha liya w ma n3awdch nberztek, w sme7 liya.';
    }

    public function whatsappUrl(): string
    {
        return 'https://wa.me/'.$this->wa.'?text='.rawurlencode($this->message());
    }
}
