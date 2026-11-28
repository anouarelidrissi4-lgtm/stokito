<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Factures d'achat (2026-11-28): the supplier's invoice, made from one or more received purchase orders (no stock change,
 * the order already brought the goods in) or typed directly (the goods enter the stock). An invoiced purchase order and
 * its payments move to the invoice, so the supplier balance never counts the same purchase twice.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('factures_achat', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->nullable()->index()->constrained('projects')->nullOnDelete();
            $t->boolean('is_demo')->default(false)->index();
            $t->string('numero', 30);                                   // FA-00001, per company
            $t->string('numero_fournisseur', 100)->nullable();          // the number printed on the supplier's invoice
            $t->foreignId('fournisseur_id')->constrained('fournisseurs')->restrictOnDelete();
            $t->date('date');
            $t->date('due_date')->nullable();
            $t->decimal('tva_rate', 5, 2)->default(20);
            $t->string('remise_type', 10)->default('percent');
            $t->decimal('remise_value', 12, 2)->default(0);
            $t->decimal('total_ht', 12, 2)->default(0);
            $t->decimal('total_ttc', 12, 2)->default(0);
            $t->decimal('montant_paye', 12, 2)->default(0);
            $t->string('status', 20)->default('non_payee');            // non_payee | partielle | payee
            $t->boolean('stock_entre')->default(false);                 // a direct invoice put its goods in stock
            $t->string('document_path')->nullable();                    // photo / PDF of the supplier's invoice
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['project_id', 'is_demo', 'date']);
        });

        Schema::create('facture_achat_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('facture_achat_id')->constrained('factures_achat')->cascadeOnDelete();
            $t->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $t->decimal('quantity', 12, 3);
            $t->decimal('unit_price', 12, 2);
            $t->decimal('total', 12, 2);
            $t->timestamps();
        });

        Schema::table('commande_fournisseurs', function (Blueprint $t) {
            $t->foreignId('facture_achat_id')->nullable()->after('fournisseur_id')->constrained('factures_achat')->nullOnDelete();
        });
        Schema::table('reglements_fournisseurs', function (Blueprint $t) {
            $t->foreignId('facture_achat_id')->nullable()->after('commande_fournisseur_id')->constrained('factures_achat')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('reglements_fournisseurs', fn (Blueprint $t) => $t->dropConstrainedForeignId('facture_achat_id'));
        Schema::table('commande_fournisseurs', fn (Blueprint $t) => $t->dropConstrainedForeignId('facture_achat_id'));
        Schema::dropIfExists('facture_achat_items');
        Schema::dropIfExists('factures_achat');
    }
};
