<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** a quote remembers the store it was made in (2026-12-20); it does not move stock */
    public function up(): void
    {
        Schema::table('devis', function (Blueprint $t) {
            $t->unsignedBigInteger('magasin_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('devis', function (Blueprint $t) {
            $t->dropColumn('magasin_id');
        });
    }
};
