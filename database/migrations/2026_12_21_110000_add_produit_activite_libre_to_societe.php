<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The company's own « Type d'activité », typed when none of the listed ones fits (2026-12-21). */
    public function up(): void
    {
        Schema::table('societe', function (Blueprint $t) {
            $t->string('produit_activite_libre', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('societe', function (Blueprint $t) {
            $t->dropColumn('produit_activite_libre');
        });
    }
};
