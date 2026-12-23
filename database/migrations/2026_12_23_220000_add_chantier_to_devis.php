<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devis', function (Blueprint $t) {
            $t->unsignedBigInteger('chantier_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('devis', function (Blueprint $t) {
            $t->dropColumn('chantier_id');
        });
    }
};
