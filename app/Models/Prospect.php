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

    /** The trades the owner writes to, each with its own three lines in the message (2026-12-14). Key = what the type contains, without accents/case. */
    public const METIERS = [
        'parapharm' => ['T-3ref ch7al b9a mn kol produit f stock', 'T-sayer l-bi3 o l-factures b sur3a', 'T-3ref ch7al 3nd kol client mn credit'],
        'cerami' => ['T-3ref ch7al b9a mn kol model (carreaux, sanitaire…) f stock', 'T-dir devis sari3 l l-client', 'T-3ref ch7al 3nd kol client mn credit'],
        'fer' => ['T-bi3 b l-qitaa3, l-metr wla l-kilo', 'T-3ref ch7al b9a mn kol barre wla tôle f stock', 'T-sayer l-credit dyal l-clients (chantiers)'],
        'metal' => ['T-bi3 b l-qitaa3, l-metr wla l-kilo', 'T-3ref ch7al b9a mn kol barre wla tôle f stock', 'T-sayer l-credit dyal l-clients (chantiers)'],
        'panneau' => ['T-3ref ch7al b9a mn kol panneau (épaisseur, longueur) f stock', 'T-dir devis b l-m² o l-longueur l l-chantiers', 'T-3ref ch7al 3nd kol client mn credit'],
        'auto' => ['T-3ref ch7al b9a mn kol pièce f stock (b la référence)', 'T-dir devis o factures sari3 l l-garagistes o l-clients', 'T-3ref ch7al 3nd kol client mn credit'],
        'bois' => ['T-3ref ch7al b9a mn l-khcheb f stock (b l-metr wla l-qitaa3)', 'T-dir devis o factures l l-clients', 'T-3ref ch7al 3nd kol client mn credit'],
        'quincaillerie' => ['T-3ref ch7al b9a mn l-outils, l-vis o l-boulons f stock', 'T-dir devis o factures b sur3a', 'T-3ref ch7al 3nd kol client mn credit'],
        'droguerie' => ['T-3ref ch7al b9a mn kol produit (sbagha, colle, outils…) f stock', 'T-dir devis o factures b sur3a', 'T-3ref ch7al 3nd kol client mn credit'],
    ];

    private const METIER_DEFAULT = ['T-3ref ch7al b9a mn kol produit f stock', 'T-dir devis o factures b sur3a', 'T-3ref ch7al 3nd kol client mn credit'];

    /** the three lines about his own trade: « Fer / Métal » → iron wording, « Bois » → wood wording, unknown → general wording */
    public function lignesMetier(): array
    {
        $t = mb_strtolower(\Illuminate\Support\Str::ascii((string) $this->type));
        foreach (self::METIERS as $key => $lines) {
            if (str_contains($t, $key)) {
                return $lines;
            }
        }

        return self::METIER_DEFAULT;
    }

    /** WhatsApp text: short blocks separated by blank lines, name in bold, three bullets (2026-12-14) */
    public function message(): string
    {
        $found = $this->nom === 'Sans nom' ? 'L9it l-ma7al dyalek f Google Maps.' : 'L9it *'.$this->nom.'* f Google Maps.';
        $bullets = implode("\n", array_map(fn ($l) => '• '.$l, $this->lignesMetier()));

        return "Salam, ana Anouar mn Stokito.\n".$found."\n\n"
            ."Stokito hiya app dyal stock, devis o factures. Kat-3awnek:\n".$bullets."\n\n"
            ."Kan9tare7 3lik tjerreb 15 jours fabor, n9ad lik l-7sab dyalek.\n\n"
            ."Ila 7tajiti ay mosa3ada, mer7ba.\n"
            .'Ila ma mhtemch, golha liya w ma n3awdch nberztek, w sme7 liya.';
    }

    public function whatsappUrl(): string
    {
        return 'https://wa.me/'.$this->wa.'?text='.rawurlencode($this->message());
    }
}
