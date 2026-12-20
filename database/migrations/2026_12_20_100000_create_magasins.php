<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Several stores (magasins) in one company (2026-12-20). products.stock_qty stays the TOTAL over all the stores;
 * the default store holds « total - the other stores », so only the other stores have rows in product_stocks and a
 * company with one store is exactly what it was.
 */
return new class extends Migration
{
    private const DOCS = ['bon_livraisons', 'factures', 'commande_fournisseurs', 'caisse_tickets', 'inventaires', 'avoirs_clients', 'bons_retour', 'factures_achat'];

    public function up(): void
    {
        Schema::create('magasins', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('project_id')->nullable()->index();
            $t->boolean('is_demo')->default(false);
            $t->string('name', 120);
            $t->string('address', 255)->nullable();
            $t->string('phone', 50)->nullable();
            $t->boolean('is_default')->default(false);
            $t->boolean('actif')->default(true);
            $t->timestamps();
        });

        Schema::create('product_stocks', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('project_id')->nullable()->index();
            $t->boolean('is_demo')->default(false);
            $t->unsignedBigInteger('product_id')->index();
            $t->unsignedBigInteger('magasin_id')->index();
            $t->decimal('quantity', 14, 3)->default(0);
            $t->timestamps();
            $t->unique(['product_id', 'magasin_id'], 'product_stocks_unique');
        });

        Schema::create('transferts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('project_id')->nullable()->index();
            $t->boolean('is_demo')->default(false);
            $t->string('numero', 40);
            $t->date('date');
            $t->unsignedBigInteger('from_magasin_id');
            $t->unsignedBigInteger('to_magasin_id');
            $t->string('notes', 500)->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamps();
        });

        Schema::create('transfert_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('transfert_id')->index();
            $t->unsignedBigInteger('product_id');
            $t->decimal('quantity', 14, 3);
            $t->timestamps();
        });

        Schema::table('stock_movements', fn (Blueprint $t) => $t->unsignedBigInteger('magasin_id')->nullable()->index());
        Schema::table('users', fn (Blueprint $t) => $t->unsignedBigInteger('magasin_id')->nullable());
        foreach (self::DOCS as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->unsignedBigInteger('magasin_id')->nullable());
        }
    }

    public function down(): void
    {
        foreach (self::DOCS as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('magasin_id'));
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('magasin_id'));
        Schema::table('stock_movements', fn (Blueprint $t) => $t->dropColumn('magasin_id'));
        Schema::dropIfExists('transfert_items');
        Schema::dropIfExists('transferts');
        Schema::dropIfExists('product_stocks');
        Schema::dropIfExists('magasins');
    }
};
