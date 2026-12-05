<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Deposit invoices (2026-12-04): a line may have no product (it then has a designation). Existing rows are unchanged. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('factures', 'type')) {
            Schema::table('factures', fn (Blueprint $t) => $t->string('type', 20)->default('standard')->after('numero'));
        }
        if (! Schema::hasColumn('facture_items', 'designation')) {
            Schema::table('facture_items', function (Blueprint $t) {
                $t->unsignedBigInteger('product_id')->nullable()->change();
                $t->string('designation')->nullable()->after('product_id');
                // a deposit invoice already taken off a final invoice cannot be deleted
                $t->foreignId('acompte_facture_id')->nullable()->after('designation')->constrained('factures')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('facture_items', function (Blueprint $t) {
            $t->dropConstrainedForeignId('acompte_facture_id');
            $t->dropColumn('designation');
        });
        Schema::table('factures', fn (Blueprint $t) => $t->dropColumn('type'));
    }
};
