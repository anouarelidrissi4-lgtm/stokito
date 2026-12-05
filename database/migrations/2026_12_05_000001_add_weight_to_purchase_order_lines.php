<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commande_fournisseur_items', function (Blueprint $t) {
            $t->decimal('poids', 12, 3)->nullable();
            $t->decimal('prix_achat_kg', 12, 3)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('commande_fournisseur_items', fn (Blueprint $t) => $t->dropColumn(['poids', 'prix_achat_kg']));
    }
};
