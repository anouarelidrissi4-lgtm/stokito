<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // a stamp for the letterhead facture only: delivery notes keep cachet_path
        Schema::table('societe', fn (Blueprint $t) => $t->string('facture_cachet_path')->nullable());
    }

    public function down(): void
    {
        Schema::table('societe', fn (Blueprint $t) => $t->dropColumn('facture_cachet_path'));
    }
};
