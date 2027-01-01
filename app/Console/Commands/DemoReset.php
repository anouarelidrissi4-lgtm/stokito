<?php

namespace App\Console\Commands;

use App\Models\BonLivraison;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Client;
use App\Models\CommandeFournisseur;
use App\Models\Devis;
use App\Models\Facture;
use App\Models\Fournisseur;
use App\Models\Product;
use App\Models\Project;
use App\Models\ReglementClient;
use App\Models\Societe;
use App\Models\TresorerieCompte;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Rebuilds the public demo (/demo) from scratch: demo account + realistic data
 * for a building-materials trader. Default: France (EUR, SIRET, French invoice mentions) on /demo;
 * --country=MA rebuilds the separate Moroccan demo (MAD, ICE) served on /demo/maroc. Every company, phone
 * number (ARCEP fictional ranges for France) and identifier is invented. Only touches rows with is_demo = 1
 * of the "Demo" project. Scheduled every night (routes/console.php).
 */
class DemoReset extends Command
{
    protected $signature = 'demo:reset {--country=FR : FR (France, EUR) or MA (Maroc, MAD)}';

    protected $description = 'Reset the public demo account and its sample data';

    /** Tables holding tenant data, children first. */
    protected array $tables = [
        'employe_avances', 'employe_credits', 'employe_paies', 'employe_presences', 'employes',
        'caisse_attentes', 'bons_retour', 'commandes_clients', 'depenses', 'depenses_recurrentes', 'caisse_journal', 'caisse_clotures', 'caisse_tickets',
        'client_operations', 'reglements_clients', 'fournisseur_operations', 'reglements_fournisseurs', 'avoirs_clients', 'avoirs_fournisseurs',
        'cheques_effets_fournisseurs', 'cheque_modeles', 'mouvements_bancaires', 'bons_de_chargement',
        'factures', 'bon_livraisons', 'devis', 'commande_fournisseurs', 'factures_achat', 'transferts', 'stock_movements',
        'rappels', 'documents_externes', 'inventaire_brouillons', 'inventaires', 'product_stocks', 'products', 'categories', 'brands', 'clients',
        'fournisseurs', 'tresorerie_comptes', 'magasins', 'societe',
    ];

    protected array $children = [
        'caisse_ticket_lignes' => ['ticket_id', 'caisse_tickets'],
        'caisse_paiements' => ['ticket_id', 'caisse_tickets'],
        'devis_items' => ['devis_id', 'devis'],
        'bon_livraison_items' => ['bon_livraison_id', 'bon_livraisons'],
        'facture_items' => ['facture_id', 'factures'],
        'commande_fournisseur_items' => ['commande_fournisseur_id', 'commande_fournisseurs'],
        'facture_achat_items' => ['facture_achat_id', 'factures_achat'],
        'bon_chargement_items' => ['bon_de_chargement_id', 'bons_de_chargement'],
        'inventaire_items' => ['inventaire_id', 'inventaires'],
        'commande_client_items' => ['commande_client_id', 'commandes_clients'],
        'bon_retour_items' => ['bon_retour_id', 'bons_retour'],
        'transfert_items' => ['transfert_id', 'transferts'],
    ];

    public function handle(): int
    {
        $ma = strtoupper((string) $this->option('country')) === 'MA';
        $email = $ma ? 'demo-ma@stockpilot.cloud' : 'demo@stockpilot.cloud';

        $project = Project::firstOrCreate(['name' => $ma ? 'Demo Maroc' : 'Demo'], ['is_active' => true]);

        $user = User::where('email', $email)->first() ?? new User();
        $user->fill([
            'name' => 'Compte Démo', 'first_name' => null, 'last_name' => null, 'login' => $ma ? 'demo-ma' : 'demo',
            'email' => $email, 'role' => 'admin', 'status' => 'active',
        ]);
        if (! $user->exists) {
            $user->password = Hash::make(Str::random(40)); // nobody logs in with it: /demo logs in directly
        }
        $user->forceFill(['project_id' => $project->id, 'is_demo' => true, 'is_superadmin' => false])->save();
        $this->caissiers($project, $user, $ma);

        DB::transaction(function () use ($project, $user) {
            $this->wipe($project->id);
            Auth::setUser($user); // the ScopedToDemoMode hooks now tag every new row as demo + project
            $this->seed();
            $this->seedPersonnel();
        });

        $this->info('Demo reset OK for project #'.$project->id.' (user #'.$user->id.').');

        return self::SUCCESS;
    }

    /**
     * Two made-up colleagues and fixed 4-digit codes, so that a visitor can try « Changer de caissier » and the locked
     * till (2027-01-01). The codes are written on the screen (CodeCaisse::DEMO); nobody knows their passwords.
     */
    protected function caissiers(Project $project, User $admin, bool $ma): void
    {
        $this->code($admin);
        foreach ($ma ? ['Hamza', 'Salma'] : ['Julie', 'Thomas'] as $i => $nom) {
            $login = ($ma ? 'demo-ma' : 'demo').'-caisse'.($i + 1);
            $u = User::where('email', $login.'@stockpilot.cloud')->first() ?? new User();
            $u->fill(['name' => $nom, 'first_name' => $nom, 'last_name' => 'Démo', 'login' => $login,
                'email' => $login.'@stockpilot.cloud', 'role' => 'user', 'status' => 'active', 'permissions' => ['caisse']]);
            if (! $u->exists) {
                $u->password = Hash::make(Str::random(40));
            }
            $u->forceFill(['project_id' => $project->id, 'is_demo' => true, 'is_superadmin' => false, 'email_verified_at' => now()])->save();
            $this->code($u);
        }
    }

    private function code(User $u): void
    {
        \App\Support\CodeCaisse::definir($u, \App\Support\CodeCaisse::DEMO[$u->email] ?? null);
    }

    /** Module Personnel (2026-11-28): three workers, this month's attendance on working days, one advance (no expense: the demo result stays positive). */
    protected function seedPersonnel(): void
    {
        $today = now()->startOfDay();
        $karim = \App\Models\Employe::create(['nom' => 'Karim Benali', 'poste' => 'Soudeur', 'telephone' => '06 12 34 56 78', 'type_paie' => 'jour', 'taux' => 150,
            'date_entree' => $today->copy()->subYears(2)->toDateString(), 'actif' => true]);
        $youssef = \App\Models\Employe::create(['nom' => 'Youssef Amrani', 'poste' => 'Chauffeur livreur', 'telephone' => '06 98 76 54 32', 'type_paie' => 'mois', 'taux' => 3200,
            'date_entree' => $today->copy()->subYear()->toDateString(), 'actif' => true]);
        $said = \App\Models\Employe::create(['nom' => 'Saïd Ouali', 'poste' => 'Manutentionnaire', 'type_paie' => 'semaine', 'taux' => 700,
            'date_entree' => $today->copy()->subMonths(5)->toDateString(), 'actif' => true]);
        $n = 0;
        for ($d = $today->copy()->startOfMonth(); $d->lte($today); $d->addDay()) {
            if ($d->isSunday()) {
                continue;
            }
            $n++;
            foreach ([[$karim, $n === 3 ? 'A' : 'P'], [$youssef, 'P'], [$said, $n === 5 ? 'D' : 'P']] as [$e, $s]) {
                \App\Models\EmployePresence::create(['employe_id' => $e->id, 'date' => $d->toDateString(), 'statut' => $s]);
            }
        }
        \App\Models\EmployeAvance::create(['employe_id' => $karim->id, 'date' => $today->toDateString(), 'montant' => 200, 'mode_paiement' => 'especes', 'notes' => 'Avance demandée en fin de semaine']);
    }

    /**
     * The demo products have pictures (2026-12-09), so the till on /caisse shows them and a visitor sees that products can have photos.
     * The files live in the repository (database/demo-images, named after the reference) and are copied to the public disk at each reset.
     */
    protected function demoImage(string $ref): ?string
    {
        $src = database_path('demo-images/'.Str::slug($ref).'.webp');
        if (! is_file($src)) {
            return null;
        }
        $path = 'products/demo/'.basename($src);
        $disk = \Illuminate\Support\Facades\Storage::disk('public');
        if (! $disk->exists($path) || $disk->size($path) !== filesize($src)) {
            $disk->put($path, (string) file_get_contents($src));
        }

        return $path;
    }

    protected function wipe(int $projectId): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach ($this->children as $child => [$fk, $parent]) {
                $ids = DB::table($parent)->where('project_id', $projectId)->where('is_demo', true)->pluck('id');
                DB::table($child)->whereIn($fk, $ids)->delete();
            }
            foreach ($this->tables as $t) {
                DB::table($t)->where('project_id', $projectId)->where('is_demo', true)->delete();
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    protected function seed(): void
    {
        $fr = strtoupper((string) $this->option('country')) !== 'MA';
        $k = $fr ? 0.1 : 1.0; // money scale: the catalogue below is in dirhams; euros ≈ dirhams / 10
        $m = fn ($v) => round($v * $k, 2);

        $societe = Societe::current();
        $societe->fill($fr ? [
            'name' => 'Démo Matériaux SAS', 'country' => 'France', 'country_code' => 'FR', 'city' => 'Lyon',
            'address' => '12 rue de l’Industrie, 69007 Lyon', 'phone' => '01 99 00 12 34',
            'email' => 'contact@demo.stokito.com', 'ice' => '00000000000000',
            'identifiant_fiscal' => 'FR00000000000', 'registre_commerce' => 'Lyon 000 000 000', 'patente' => null, 'cnss' => null,
            'conditions_paiement' => 'Paiement à 30 jours fin de mois, par virement.',
            'currency' => 'EUR', 'tva_rate_default' => 20, 'facture_type' => 'avec_entete',
            'tva_franchise' => false, 'penalites_taux' => 'trois fois le taux d’intérêt légal', 'indemnite_40' => true,
            'escompte_neant' => true, 'tva_debits' => false, 'nature_operation_default' => 'biens', 'devis_validite_jours' => 30,
        ] : [
            'name' => 'Démo Matériaux SARL', 'country' => 'Maroc', 'country_code' => 'MA', 'city' => 'Casablanca',
            'address' => 'Zone industrielle, Casablanca', 'phone' => '05 22 00 00 00',
            'email' => 'contact@demo.stokito.com', 'ice' => '000000000000000',
            'identifiant_fiscal' => '00000000', 'registre_commerce' => 'RC 000000', 'patente' => '00000000', 'cnss' => '0000000', 'conditions_paiement' => 'Paiement à 30 jours fin de mois, par virement ou chèque.',
            'currency' => 'MAD', 'tva_rate_default' => 20, 'facture_type' => 'avec_entete',
            'tva_franchise' => false, 'penalites_taux' => null, 'indemnite_40' => false, 'escompte_neant' => false, 'tva_debits' => false, 'nature_operation_default' => null,
        ])->save();

        $cats = collect(['Fer et acier', 'Tôlerie', 'Quincaillerie', 'Peinture', 'Plomberie'])
            ->mapWithKeys(fn ($n) => [$n => Category::create(['name' => $n])]);
        // the keys used by the product rows map to neutral ranges (no real brand names in a public demo)
        $brandNames = $fr ? ['Sonasid' => 'Gamme Pro', 'Maghreb Steel' => 'Gamme Bâtiment', 'Colorado' => 'Gamme Déco', 'Générique' => 'Générique']
            : ['Sonasid' => 'Gamme Pro', 'Maghreb Steel' => 'Gamme Bâtiment', 'Colorado' => 'Gamme Déco', 'Générique' => 'Générique'];
        $brandRows = collect(array_unique(array_values($brandNames)))->mapWithKeys(fn ($n) => [$n => Brand::create(['name' => $n])]);
        $brands = collect($brandNames)->map(fn ($n) => $brandRows[$n]);
        $fours = collect($fr ? [
            ['Aciers du Rhône SARL', 'ZI Lyon Sud, 69200 Vénissieux'], ['Tôles et Profilés de l’Est', '8 avenue de l’Europe, 67300 Schiltigheim'],
            ['Quincaillerie Centrale Lyon', '45 cours Gambetta, 69003 Lyon'], ['Peintures du Midi', 'ZA des Pins, 13127 Vitrolles'],
        ] : [
            ['Aciers du Nord SARL', 'Tanger'], ['Atlas Tôles', 'Mohammedia'],
            ['Quincaillerie Centrale', 'Casablanca'], ['Peintures du Sud', 'Agadir'],
        ])->map(fn ($f, $i) => Fournisseur::create([
            'name' => $f[0], 'ice' => $fr ? sprintf('001000000000%02d', $i + 1) : sprintf('00100%010d', $i + 1),
            'phone' => ($fr ? '01 99 00 20 ' : '06 00 00 00 ').sprintf('%02d', $i + 10),
            'email' => null, 'address' => $f[1],
        ]));

        // [ref, name, unit, category, brand, fournisseur idx, achat HT, vente TTC, gros TTC, stock, seuil]
        $rows = [
            ['FER-RD-08', 'Fer rond à béton Ø8 (barre 12 m)', 'barre', 'Fer et acier', 'Sonasid', 0, 38, 55, 52, 420, 100],
            ['FER-RD-10', 'Fer rond à béton Ø10 (barre 12 m)', 'barre', 'Fer et acier', 'Sonasid', 0, 58, 82, 78, 310, 100],
            ['FER-RD-12', 'Fer rond à béton Ø12 (barre 12 m)', 'barre', 'Fer et acier', 'Sonasid', 0, 84, 118, 112, 64, 80],
            ['TUB-CAR-40', 'Tube carré 40×40×2 (6 m)', 'barre', 'Fer et acier', 'Maghreb Steel', 0, 120, 165, 158, 85, 30],
            ['TUB-CAR-60', 'Tube carré 60×60×2 (6 m)', 'barre', 'Fer et acier', 'Maghreb Steel', 0, 185, 250, 238, 12, 20],
            ['COR-40', 'Cornière 40×40×4 (6 m)', 'barre', 'Fer et acier', 'Générique', 0, 95, 132, 125, 140, 40],
            ['IPE-80', 'Poutrelle IPE 80 (6 m)', 'barre', 'Fer et acier', 'Générique', 0, 260, 355, 340, 26, 10],
            ['TOL-GAL-05', 'Tôle galvanisée 0,5 mm 2×1 m', 'feuille', 'Tôlerie', 'Maghreb Steel', 1, 110, 150, 142, 200, 50],
            ['TOL-NER-RG', 'Tôle nervurée prélaquée rouge', 'feuille', 'Tôlerie', 'Maghreb Steel', 1, 145, 198, 188, 75, 30],
            ['TOL-PERF', 'Tôle perforée 2000×1000 15/10', 'feuille', 'Tôlerie', 'Générique', 1, 320, 430, 410, 8, 10],
            ['PAN-SAND-40', 'Panneau sandwich 40 mm (m²)', 'm²', 'Tôlerie', 'Générique', 1, 140, 195, 185, 360, 100],
            ['VIS-AUTO-50', 'Vis autoperceuse 5,5×50 (boîte 100)', 'boîte', 'Quincaillerie', 'Générique', 2, 32, 48, 44, 90, 20],
            ['DISQ-115', 'Disque à tronçonner 115 mm', 'pièce', 'Quincaillerie', 'Générique', 2, 6, 10, 9, 500, 100],
            ['ELEC-25', 'Électrodes de soudure 2,5 mm (5 kg)', 'paquet', 'Quincaillerie', 'Générique', 2, 120, 165, 158, 18, 15],
            ['GRIL-ST-150', 'Grillage simple torsion galva 1,50 m (rouleau 25 m)', 'rouleau', 'Quincaillerie', 'Générique', 2, 260, 350, 335, 40, 10],
            ['PEIN-ANTI-4', 'Peinture antirouille grise 4 L', 'pot', 'Peinture', 'Colorado', 3, 95, 135, 128, 55, 15],
            ['PEIN-GLY-BL', 'Peinture glycéro blanche 4 L', 'pot', 'Peinture', 'Colorado', 3, 140, 195, 185, 4, 10],
            ['DILU-1', 'Diluant synthétique 1 L', 'bidon', 'Peinture', 'Colorado', 3, 18, 28, 25, 120, 30],
            ['TUBE-PPR-25', 'Tube PPR Ø25 (4 m)', 'barre', 'Plomberie', 'Générique', 2, 22, 34, 31, 150, 40],
            ['VANNE-1/2', 'Vanne laiton 1/2"', 'pièce', 'Plomberie', 'Générique', 2, 28, 42, 39, 0, 10],
        ];
        $products = collect($rows)->mapWithKeys(fn ($r) => [$r[0] => Product::create([
            'reference' => $r[0], 'barcode' => null, 'name' => $r[1], 'unit' => $r[2],
            'category_id' => $cats[$r[3]]->id, 'brand_id' => $brands[$r[4]]->id, 'fournisseur_id' => $fours[$r[5]]->id,
            'purchase_price' => $m($r[6]), 'sale_price' => $m($r[7]), 'wholesale_price' => $m($r[8]),
            'stock_qty' => $r[9], 'stock_alert_threshold' => $r[10], 'image_path' => $this->demoImage($r[0]),
        ])]);

        $clients = collect($fr ? [
            ['Bâti Plus SARL', '27 rue Paul Bert, 69003 Lyon', 80000], ['Rhône Construction SAS', '5 allée des Artisans, 69100 Villeurbanne', 50000],
            ['Ferronnerie des Monts', '14 rue de la Forge, 42000 Saint-Étienne', 20000], ['Atelier Soudure du Parc', 'ZA du Parc, 38300 Bourgoin-Jallieu', 15000],
            ['Clôtures du Dauphiné', '3 chemin des Prés, 38500 Voiron', 30000], ['Les Terrasses du Lac (promoteur)', '18 avenue d’Albigny, 74000 Annecy', 120000],
            ['Client comptoir', 'Lyon', null], ['Métallerie Saint-Jean', '9 rue des Tanneurs, 26000 Valence', 25000],
        ] : [
            ['Bâti Plus SARL', 'Casablanca', 80000], ['Entreprise Amal Construction', 'Rabat', 50000],
            ['Ferronnerie Al Wahda', 'Salé', 20000], ['Atelier Soudure Nour', 'Kénitra', 15000],
            ['Agri Clôtures', 'El Jadida', 30000], ['Promotion Riad Immobilier', 'Marrakech', 120000],
            ['Client comptoir', 'Casablanca', null], ['Menuiserie Métallique Saïss', 'Fès', 25000],
        ])->map(fn ($c, $i) => Client::create([
            'name' => $c[0], 'ice' => $c[2] ? ($fr ? sprintf('002000000000%02d', $i + 1) : sprintf('00200%010d', $i + 1)) : null,
            'phone' => ($fr ? '06 39 98 00 ' : '06 11 00 00 ').sprintf('%02d', $i + 10), 'email' => null, 'address' => $c[1],
            'credit_limit' => $c[2] ? $m($c[2]) : null,
        ]));

        TresorerieCompte::create(['name' => 'Caisse magasin', 'type' => 'caisse', 'initial_balance' => $m(15000), 'is_active' => true]);
        TresorerieCompte::create(['name' => 'Compte bancaire principal', 'type' => 'banque', 'bank_name' => 'Banque (démo)', 'initial_balance' => $m(250000), 'is_active' => true]);

        // running costs (module Dépenses, 2026-11-25): [days ago, category, label, TTC in MAD, VAT %, mode, account type]
        foreach ([
            [15, 'telecom', 'Internet et téléphones', 390, 20, 'prelevement', 'banque'],
            [9, 'transport', 'Gasoil camion de livraison', 300, 20, 'carte', 'banque'],
            [3, 'fournitures', 'Rouleaux de tickets', 140, 20, 'especes', 'caisse'],
        ] as [$ago, $cat, $label, $ttc, $rate, $mode, $type]) {
            $ttc = $m($ttc);
            $dep = \App\Models\Depense::create([
                'date' => now()->subDays($ago)->toDateString(), 'categorie' => $cat, 'libelle' => $label,
                'montant_ttc' => $ttc, 'montant_tva' => \App\Models\Depense::tvaFromTtc($ttc, $rate), 'mode_paiement' => $mode,
                'tresorerie_compte_id' => TresorerieCompte::where('type', $type)->value('id'),
            ]);
            $dep->syncTresorerie();
        }

        // recurring expense (2026-11-26): monthly Internet, next due date next month
        $next = \App\Models\DepenseRecurrente::premiereEcheance(now()->startOfMonth()->addMonthNoOverflow(), 5);
        \App\Models\DepenseRecurrente::create(['libelle' => 'Internet et téléphones', 'categorie' => 'telecom', 'montant_ttc' => $m(390),
            'montant_tva' => \App\Models\Depense::tvaFromTtc($m(390), 20), 'mode_paiement' => 'prelevement',
            'tresorerie_compte_id' => TresorerieCompte::where('type', 'banque')->value('id'), 'frequence' => 'mensuelle', 'jour' => 5,
            'date_debut' => $next, 'prochaine_date' => $next, 'actif' => true]);

        $ht = fn ($ttc) => round($ttc / 1.2, 2); // catalogue prices are TTC, document lines are HT

        // [client idx, days ago, status, [[ref, qty], ...]]
        $devis = [
            [0, 52, 'accepted', [['FER-RD-10', 120], ['FER-RD-12', 60], ['TUB-CAR-40', 20]]],
            [1, 40, 'accepted', [['PAN-SAND-40', 180], ['VIS-AUTO-50', 12]]],
            [5, 25, 'sent', [['IPE-80', 14], ['COR-40', 30], ['PEIN-ANTI-4', 10]]],
            [4, 12, 'accepted', [['GRIL-ST-150', 16], ['TUB-CAR-40', 24], ['ELEC-25', 2]]],
            [2, 6, 'draft', [['TOL-PERF', 6], ['DISQ-115', 50]]],
            [7, 2, 'sent', [['TOL-NER-RG', 40], ['VIS-AUTO-50', 6]]],
        ];
        $docs = [];
        foreach ($devis as $n => [$ci, $ago, $status, $lines]) {
            $total = collect($lines)->sum(fn ($l) => $ht($products[$l[0]]->sale_price) * $l[1]);
            $d = Devis::create([
                'client_id' => $clients[$ci]->id, 'numero' => sprintf('DEV-%05d', $n + 1), 'date' => now()->subDays($ago)->toDateString(),
                'valid_until' => now()->subDays($ago)->addDays(30)->toDateString(),
                'status' => $status, 'total_ht' => $total, 'tva_rate' => 20, 'total_ttc' => round($total * 1.2, 2),
                'remise_type' => 'percent', 'remise_value' => 0,
            ]);
            foreach ($lines as [$ref, $qty]) {
                $d->items()->create(['product_id' => $products[$ref]->id, 'quantity' => $qty, 'unit_price' => $ht($products[$ref]->sale_price), 'remise_type' => 'percent', 'remise_value' => 0, 'total' => $ht($products[$ref]->sale_price) * $qty]);
            }
            $docs[] = [$d, $ci, $ago, $lines, $total];
        }

        // BL + facture for the accepted quotes
        $bl = 0; $fac = 0;
        $compte = TresorerieCompte::where('type', 'banque')->first();
        $pay = function (Facture $f, float $amount, $date) use ($compte, $k) {
            if ($amount <= 0) {
                return;
            }
            ReglementClient::create([
                'client_id' => $f->client_id, 'facture_id' => $f->id, 'tresorerie_compte_id' => $compte?->id,
                'montant' => $amount, 'date' => $date, 'mode' => $amount > 20000 * $k ? 'virement' : 'cheque',
            ]);
        };

        // paid history (months -5 .. -2) so the 6-month chart has real bars
        $mixes = [
            [['FER-RD-10', 80], ['FER-RD-08', 120]], [['PAN-SAND-40', 90], ['VIS-AUTO-50', 6]], [['TOL-GAL-05', 60], ['COR-40', 25]],
            [['GRIL-ST-150', 12], ['TUB-CAR-40', 30]], [['IPE-80', 10], ['PEIN-ANTI-4', 8]], [['TUBE-PPR-25', 80], ['VANNE-1/2', 20]],
        ];
        foreach ([5 => 2, 4 => 3, 3 => 2, 2 => 3] as $monthsAgo => $count) {
            for ($k = 0; $k < $count; $k++) {
                $lines = $mixes[($monthsAgo + $k) % count($mixes)];
                $factor = 1 + (($monthsAgo * 3 + $k) % 4) * 0.35;
                $lines = array_map(fn ($l) => [$l[0], (int) ceil($l[1] * $factor)], $lines);
                $total = collect($lines)->sum(fn ($l) => $ht($products[$l[0]]->sale_price) * $l[1]);
                $date = now()->subMonthsNoOverflow($monthsAgo)->startOfMonth()->addDays(4 + $k * 8);
                $f = Facture::create([
                    'client_id' => $clients[($monthsAgo + $k) % 6]->id, 'bon_livraison_id' => null, 'numero' => sprintf('FAC-%05d', ++$fac),
                    'date' => $date->toDateString(), 'due_date' => $date->copy()->addDays(30)->toDateString(),
                    'total_ht' => $total, 'tva_rate' => 20, 'total_ttc' => round($total * 1.2, 2), 'montant_paye' => round($total * 1.2, 2),
                    'status' => 'payee', 'remise_type' => 'percent', 'remise_value' => 0, 'nature_operation' => $fr ? 'biens' : null,
                ]);
                foreach ($lines as [$ref, $qty]) {
                    $f->items()->create(['product_id' => $products[$ref]->id, 'quantity' => $qty, 'unit_price' => $ht($products[$ref]->sale_price), 'total' => $ht($products[$ref]->sale_price) * $qty]);
                }
                $pay($f, (float) $f->total_ttc, $date->copy()->addDays(20)->toDateString());
            }
        }

        foreach ($docs as [$d, $ci, $ago, $lines, $total]) {
            if ($d->status !== 'accepted') {
                continue;
            }
            $b = BonLivraison::create([
                'client_id' => $clients[$ci]->id, 'devis_id' => $d->id, 'numero' => sprintf('BL-%05d', ++$bl),
                'date' => now()->subDays($ago - 2)->toDateString(), 'show_prices' => true, 'status' => 'delivered',
                'total' => round($total * 1.2, 2), 'total_ht' => $total, 'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0,
            ]);
            foreach ($lines as [$ref, $qty]) {
                $b->items()->create(['product_id' => $products[$ref]->id, 'quantity' => $qty, 'unit_price' => $ht($products[$ref]->sale_price)]);
            }
            $ttc = round($total * 1.2, 2);
            $paid = [0 => $ttc, 1 => round($ttc * 0.4, 2), 3 => 0][$ci] ?? 0;
            $f = Facture::create([
                'client_id' => $clients[$ci]->id, 'bon_livraison_id' => $b->id, 'numero' => sprintf('FAC-%05d', ++$fac),
                'date' => now()->subDays($ago - 3)->toDateString(), 'due_date' => now()->subDays($ago - 33)->toDateString(),
                'total_ht' => $total, 'tva_rate' => 20, 'total_ttc' => $ttc, 'montant_paye' => $paid,
                'status' => $paid >= $ttc ? 'payee' : ($paid > 0 ? 'partiellement_payee' : 'envoyee'), 'nature_operation' => $fr ? 'biens' : null,
                'remise_type' => 'percent', 'remise_value' => 0,
            ]);
            foreach ($lines as [$ref, $qty]) {
                $f->items()->create(['product_id' => $products[$ref]->id, 'quantity' => $qty, 'unit_price' => $ht($products[$ref]->sale_price), 'total' => $ht($products[$ref]->sale_price) * $qty]);
            }
            $pay($f, (float) $paid, now()->subDays(min(max(0, $ago - 10), 3 + $ci))->toDateString());
        }

        // two supplier orders
        foreach ([[0, 35, 'received', [['FER-RD-08', 300], ['FER-RD-10', 200]]], [3, 4, 'ordered', [['PEIN-GLY-BL', 40], ['DILU-1', 60]]]] as $n => [$fi, $ago, $status, $lines]) {
            $total = collect($lines)->sum(fn ($l) => $products[$l[0]]->purchase_price * $l[1]);
            $c = CommandeFournisseur::create([
                'fournisseur_id' => $fours[$fi]->id, 'numero' => sprintf('CF-%05d', $n + 1), 'date' => now()->subDays($ago)->toDateString(),
                'status' => $status, 'total' => round($total * 1.2, 2), 'total_ht' => $total, 'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0,
            ]);
            foreach ($lines as [$ref, $qty]) {
                $c->items()->create(['product_id' => $products[$ref]->id, 'quantity' => $qty, 'unit_price' => $products[$ref]->purchase_price, 'total' => $products[$ref]->purchase_price * $qty]);
            }
        }

        // delivery notes and direct invoices take their goods out, as in a real account (2026-12-05: without these
        // movements a credit note had nothing to put back). The stock shown stays the catalogue's: it is "after" these sales.
        $demo = fn ($q) => $q->where('project_id', Auth::user()->project_id)->where('is_demo', true);
        $demo(Facture::query())->get()->each(fn (Facture $f) => \App\Support\StockSync::facture($f));
        $demo(BonLivraison::query())->get()->each(fn (BonLivraison $b) => \App\Support\StockSync::bonLivraison($b));
        foreach ($rows as $r) {
            Product::whereKey($products[$r[0]]->id)->update(['stock_qty' => $r[9]]);
        }

        // counter sales at the caisse over the last 3 days; the past days are closed by a Z (2026-11-25)
        $societe->update(['caisse_enabled' => true]);
        $base = now();
        $sales = [
            [2, '09:40', [['DISQ-115', 4], ['ELEC-25', 1]], 'especes'], [2, '15:10', [['PEIN-GLY-BL', 2]], 'carte'],
            [1, '10:05', [['DILU-1', 3], ['DISQ-115', 2]], 'especes'], [1, '17:30', [['COR-40', 2]], 'carte'],
            [0, '09:15', [['ELEC-25', 1], ['DILU-1', 1]], 'especes'],
        ];
        try {
            \Illuminate\Support\Carbon::setTestNow($base->copy()->subDays(3)->setTime(8, 0));
            \App\Support\Caisse::journal('ACTIVATION', 'Activation de la caisse (Stokito Caisse v'.\App\Support\Caisse::VERSION.')');
            foreach ($sales as [$ago, $time, $lines, $mode]) {
                \Illuminate\Support\Carbon::setTestNow($base->copy()->subDays($ago)->setTimeFromTimeString($time));
                $cart = collect($lines)->map(fn ($l) => \App\Support\Caisse::lineFor($products[$l[0]], $l[1]))->all();
                $total = \App\Support\Caisse::compute($cart)['total_ttc'];
                \App\Support\Caisse::encaisser($cart, [$mode => $mode === 'especes' ? ceil($total / 10) * 10 : $total]);
            }
            foreach ([2, 1] as $ago) {
                $day = $base->copy()->subDays($ago)->startOfDay();
                \Illuminate\Support\Carbon::setTestNow($day->copy()->setTime(20, 0));
                \App\Support\Caisse::cloturerJour($day->copy()->addDay(), $day->toDateString());
            }
        } finally {
            \Illuminate\Support\Carbon::setTestNow();
        }
    }
}
