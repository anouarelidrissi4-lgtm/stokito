<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** « Dépôts (emplacements) » (2026-12-22): list of depot names per company + the depot of each product (one single stock). */
    public function up(): void
    {
        Schema::table('societe', function (Blueprint $t) {
            $t->json('depots')->nullable();
        });
        Schema::table('products', function (Blueprint $t) {
            $t->string('depot', 100)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->dropColumn('depot');
        });
        Schema::table('societe', function (Blueprint $t) {
            $t->dropColumn('depots');
        });
    }
};
