<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Customer orders (nothing moves until delivered) and goods returned from a delivery note (2026-12-04). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commandes_clients', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('project_id')->nullable()->index();
            $t->boolean('is_demo')->default(false);
            $t->foreignId('client_id')->constrained('clients')->restrictOnDelete();
            $t->foreignId('bon_livraison_id')->nullable()->constrained('bon_livraisons')->nullOnDelete();
            $t->string('numero', 30);
            $t->date('date');
            $t->date('date_prevue')->nullable();
            $t->string('status', 12)->default('attente');   // attente | livree | annulee
            $t->text('notes')->nullable();
            $t->decimal('total_ht', 12, 2)->default(0);
            $t->decimal('total', 12, 2)->default(0);
            $t->timestamps();
        });
        Schema::create('commande_client_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('commande_client_id')->constrained('commandes_clients')->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->decimal('quantity', 10, 2);
            $t->decimal('unit_price', 12, 2);
            $t->decimal('tva_rate', 5, 2)->default(0);
            $t->decimal('total', 12, 2)->default(0);
        });
        Schema::create('bons_retour', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('project_id')->nullable()->index();
            $t->boolean('is_demo')->default(false);
            $t->foreignId('client_id')->constrained('clients')->restrictOnDelete();
            $t->foreignId('bon_livraison_id')->constrained('bon_livraisons')->restrictOnDelete();
            $t->string('numero', 30);
            $t->date('date');
            $t->string('motif', 255)->nullable();
            $t->decimal('total_ht', 12, 2)->default(0);
            $t->decimal('total', 12, 2)->default(0);
            $t->timestamps();
        });
        Schema::create('bon_retour_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('bon_retour_id')->constrained('bons_retour')->cascadeOnDelete();
            $t->unsignedBigInteger('bon_livraison_item_id')->nullable();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->decimal('quantity', 10, 2);
            $t->decimal('unit_price', 12, 2);
            $t->decimal('tva_rate', 5, 2)->default(0);
            $t->decimal('total', 12, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bon_retour_items');
        Schema::dropIfExists('bons_retour');
        Schema::dropIfExists('commande_client_items');
        Schema::dropIfExists('commandes_clients');
    }
};
