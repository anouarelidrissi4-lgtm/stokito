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

    /** The trades the owner writes to, each with its own line in the message (2026-12-12). Key = what the type contains, without accents/case. */
    public const METIERS = [
        'parapharm' => 'Kay-3awnek t-t7ssb stock dyal kol produit, t-3ref ch7al b9a lik mnno, o t-sayer l-bi3 o l-credit dyal l-clients.',
        'cerami' => 'Kay-3awnek t-t7ssb stock dyal kol model (carreaux, sanitaire…), t-dir devis sari3 l l-client, o t-3ref ch7al b9a lik mn kol wa7d.',
        'fer' => 'Kay-3awnek t-bi3 b l-qitaa3, l-metr wla l-kilo, t-3ref ch7al b9a mn kol barre wla tôle f stock, o t-sayer l-credit dyal l-clients (chantiers).',
        'metal' => 'Kay-3awnek t-bi3 b l-qitaa3, l-metr wla l-kilo, t-3ref ch7al b9a mn kol barre wla tôle f stock, o t-sayer l-credit dyal l-clients (chantiers).',
        'bois' => 'Kay-3awnek t-t7ssb stock dyal l-khcheb (b l-metr wla l-qitaa3), t-dir devis l l-clients, o t-3ref ch7al 3nd kol wa7d mn credit.',
        'quincaillerie' => 'Kay-3awnek t-t7ssb stock dyal l-outils, l-vis o l-boulons (b l-qitaa3), t-dir devis w factures, o t-3ref ch7al 3nd kol client mn credit.',
        'droguerie' => 'Kay-3awnek t-t7ssb stock dyal kol produit (sbagha, colle, outils…), t-3ref ch7al b9a lik, o ch7al 3nd kol client mn credit.',
    ];

    private const METIER_DEFAULT = 'Kay-3awnek f stock, devis w factures, t-3ref ch7al credit 3nd kol client, w t-sayer l-khdma dyalek kamla ghir mn app wa7da.';

    /** the line about his own trade: « Fer / Métal » → iron wording, « Bois » → wood wording, unknown → general wording */
    public function ligneMetier(): string
    {
        $t = mb_strtolower(\Illuminate\Support\Str::ascii((string) $this->type));
        foreach (self::METIERS as $key => $line) {
            if (str_contains($t, $key)) {
                return $line;
            }
        }

        return self::METIER_DEFAULT;
    }

    public function message(): string
    {
        $found = $this->nom === 'Sans nom' ? 'L9it l-ma7al dyalek' : 'L9it '.$this->nom;

        return "Salam, ana Anouar mn Stokito. {$found} f Google Maps.
"
            ."Stokito: ".$this->ligneMetier()." W fih bzzaf dyal l-7wayej mohimin.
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
