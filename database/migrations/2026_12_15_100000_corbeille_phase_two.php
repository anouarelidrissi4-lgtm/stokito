<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Trash, phase 2 (2026-12-15): customers, suppliers, products and the purchase documents go to the trash as well.
return new class extends Migration
{
    private array $tables = ['clients', 'fournisseurs', 'products', 'commande_fournisseurs', 'factures_achat', 'reglements_fournisseurs', 'avoirs_fournisseurs', 'cheques_effets_fournisseurs'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->softDeletes();
                $t->unsignedBigInteger('deleted_by')->nullable();
            });
        }
        // what an invoice was linked to when it was deleted (orders, payments, stock), to link it back
        Schema::table('factures_achat', fn (Blueprint $t) => $t->json('retour_json')->nullable());
    }

    public function down(): void
    {
        Schema::table('factures_achat', fn (Blueprint $t) => $t->dropColumn('retour_json'));
        foreach ($this->tables as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['deleted_at', 'deleted_by']));
        }
    }
};
