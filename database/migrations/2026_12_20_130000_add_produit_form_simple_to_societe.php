<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** « Formulaire simple » on the product page: only name, prices, stock and alert (2026-12-20). */
    public function up(): void
    {
        Schema::table('societe', function (Blueprint $t) {
            $t->boolean('produit_form_simple')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('societe', function (Blueprint $t) {
            $t->dropColumn('produit_form_simple');
        });
    }
};
