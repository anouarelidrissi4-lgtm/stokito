<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Trash (2026-12-14): sales documents are no longer erased, they go to the trash and only an admin can bring them back.
return new class extends Migration
{
    private array $tables = ['devis', 'bon_livraisons', 'factures', 'commandes_clients', 'avoirs_clients', 'reglements_clients'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->softDeletes();
                $t->unsignedBigInteger('deleted_by')->nullable();
            });
        }
        // the goods a credit note had put back, kept while it is in the trash so that they can be put back again
        Schema::table('avoirs_clients', fn (Blueprint $t) => $t->json('retour_json')->nullable());
    }

    public function down(): void
    {
        Schema::table('avoirs_clients', fn (Blueprint $t) => $t->dropColumn('retour_json'));
        foreach ($this->tables as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['deleted_at', 'deleted_by']));
        }
    }
};
