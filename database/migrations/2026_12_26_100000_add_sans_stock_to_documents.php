<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bon_livraisons', fn (Blueprint $t) => $t->boolean('sans_stock')->default(false));
        Schema::table('factures', fn (Blueprint $t) => $t->boolean('sans_stock')->default(false));
        Schema::table('societe', fn (Blueprint $t) => $t->boolean('demander_stock')->default(false));
    }

    public function down(): void
    {
        Schema::table('bon_livraisons', fn (Blueprint $t) => $t->dropColumn('sans_stock'));
        Schema::table('factures', fn (Blueprint $t) => $t->dropColumn('sans_stock'));
        Schema::table('societe', fn (Blueprint $t) => $t->dropColumn('demander_stock'));
    }
};
