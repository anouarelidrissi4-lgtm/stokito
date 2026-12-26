<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module « Prévente & Livraison » (2026-12-26), switched on per company by the superadmin (projects.prevente).
 * Field staff are users with a terrain_role; the orders they take are the existing customer orders.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', fn (Blueprint $t) => $t->boolean('prevente')->default(false));
        Schema::table('users', function (Blueprint $t) {
            $t->string('terrain_role', 12)->nullable();              // prevendeur | livreur | vendeur
            $t->decimal('commission_pct', 5, 2)->nullable();         // prévendeur only
            $t->unsignedBigInteger('client_id')->nullable();         // vendeur: the customer account his BL are made to
        });
        Schema::table('commandes_clients', function (Blueprint $t) {
            $t->unsignedBigInteger('prevendeur_id')->nullable()->index();
            $t->unsignedBigInteger('livreur_id')->nullable()->index();
            $t->decimal('commission_pct', 5, 2)->nullable();         // the rate of the day of the order
            $t->timestamp('chargee_le')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('commandes_clients', function (Blueprint $t) {
            $t->dropIndex(['prevendeur_id']);
            $t->dropIndex(['livreur_id']);
        });
        Schema::table('commandes_clients', fn (Blueprint $t) => $t->dropColumn(['prevendeur_id', 'livreur_id', 'commission_pct', 'chargee_le']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['terrain_role', 'commission_pct', 'client_id']));
        Schema::table('projects', fn (Blueprint $t) => $t->dropColumn('prevente'));
    }
};
