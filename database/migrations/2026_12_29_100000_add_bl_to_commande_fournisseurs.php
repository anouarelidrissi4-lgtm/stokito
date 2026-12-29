<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** BL-ACHAT (2026-12-29): a supplier delivery note is a purchase order flagged est_bl; bc_numero keeps the order it came from. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commande_fournisseurs', function (Blueprint $table) {
            $table->boolean('est_bl')->default(false);
            $table->string('bc_numero', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('commande_fournisseurs', function (Blueprint $table) {
            $table->dropColumn(['est_bl', 'bc_numero']);
        });
    }
};
