<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Lengths on purchase lines, and the detail on loading slips (2026-12-03). The till tables are not touched.
return new class extends Migration
{
    private const LINES = ['commande_fournisseur_items', 'facture_achat_items'];

    public function up(): void
    {
        foreach (self::LINES as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->decimal('nombre', 10, 2)->nullable();
                $t->decimal('longueur', 10, 3)->nullable();
                $t->decimal('largeur', 10, 3)->nullable();
            });
        }
        Schema::table('bon_chargement_lignes', fn (Blueprint $t) => $t->string('detail')->nullable());
    }

    public function down(): void
    {
        foreach (self::LINES as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['nombre', 'longueur', 'largeur']));
        }
        Schema::table('bon_chargement_lignes', fn (Blueprint $t) => $t->dropColumn('detail'));
    }
};
