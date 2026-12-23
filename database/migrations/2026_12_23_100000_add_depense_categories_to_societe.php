<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Own expense categories per company (café, scotch…), key => label (2026-12-23). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('societe', function (Blueprint $t) {
            $t->json('depense_categories')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('societe', function (Blueprint $t) {
            $t->dropColumn('depense_categories');
        });
    }
};
